<?php

namespace Tests\Feature;

use App\Models\PmsSuiteMap;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\TalksToSimulatedPms;
use Tests\TestCase;

/**
 * The first synchronisation links the suites of the PMS to the suites of GRMS (docs/pms-contract.md, section 8b).
 */
class PmsSuiteSyncTest extends TestCase
{
    use RefreshDatabase, MakesHotels, TalksToSimulatedPms;

    private $hotel;
    private $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([401, 402, 403] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        Tenant::runAs($this->hotel, function () {
          $id = DB::table('suites')->insertGetId([
            'SuiteNumber' => 450, 'Rooms' => '401-402', 'RoomsId' => $this->rooms[401]->id.'-'.$this->rooms[402]->id, 'Hotel' => $this->hotel->id,
            'Building' => $this->rooms[401]->Building, 'BuildingId' => $this->rooms[401]->building_id, 'Floor' => $this->rooms[401]->Floor, 'FloorId' => $this->rooms[401]->floor_id,
            'Status' => 0, 'created_at' => now(), 'updated_at' => now(),
          ]);
          DB::table('rooms')->whereIn('id', [$this->rooms[401]->id, $this->rooms[402]->id])->update(['SuiteId' => $id, 'SuiteNumber' => 450, 'SuiteStatus' => 1]);
        });
        $this->linkToSimulatedPms($this->hotel, []);
        $this->pms->rooms = [['code' => '0401', 'number' => 401], ['code' => '0402', 'number' => 402], ['code' => '0403', 'number' => 403]];
    }

    // the report of the first synchronisation (the same one the command prints)
    private function sync(): array
    {
        return Tenant::runAs($this->hotel, function () { return app(\App\Services\Pms\PmsSync::class)->run(false, 60, false); })['suites'];
    }

    private function links()
    {
        return Tenant::runAs($this->hotel, function () { return PmsSuiteMap::pluck('code')->all(); });
    }

    public function test_a_suite_with_the_same_number_and_the_same_rooms_is_linked_and_the_second_run_changes_nothing()
    {
        $this->pms->suites = [['id' => '12', 'number' => '450', 'rooms' => ['0401', '0402']]];
        $first = $this->sync();
        $this->assertSame(1, $first['linked']);
        $this->assertSame(['12'], $this->links());
        $second = $this->sync();
        $this->assertSame(0, $second['linked']);
        $this->assertSame(1, $second['already']);
    }

    public function test_a_suite_that_grms_does_not_have_or_whose_rooms_differ_is_reported_and_not_linked()
    {
        $this->pms->suites = [
          ['id' => '13', 'number' => '460', 'rooms' => ['0403']],             // no such suite in GRMS
          ['id' => '14', 'number' => '450', 'rooms' => ['0401', '0403']],     // the rooms are not those of GRMS
        ];
        $report = $this->sync();
        $this->assertSame(0, $report['linked']);
        $this->assertCount(2, $report['problems']);
        $this->assertStringContainsString('GRMS has no suite with this number', $report['problems'][0]);
        $this->assertStringContainsString('are not the rooms of the suite in GRMS', $report['problems'][1]);
        $this->assertSame([], $this->links());
    }
}

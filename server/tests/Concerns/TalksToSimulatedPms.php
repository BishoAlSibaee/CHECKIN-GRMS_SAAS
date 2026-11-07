<?php

namespace Tests\Concerns;

use App\Models\PmsCredential;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\PmsSimulator;

/**
 * A hotel linked to the simulated PMS (both directions, every flow live, rooms 0101... mapped) for the tests of the link.
 */
trait TalksToSimulatedPms
{
    use SendsPmsEvents;

    /** @var PmsSimulator */
    protected $pms;

    protected function linkToSimulatedPms($hotel, array $rooms): void
    {
        $this->linkToPms($hotel, $rooms);
        [$credential, $secret] = PmsCredential::issue($hotel, 'out');
        Artisan::call('pms:mode', ['hotel' => $hotel->slug, '--base-url' => 'https://pms.example.test/api/grms/v1']);
        $this->pms = (new PmsSimulator($credential->key_id, $secret))->plug();
    }
}

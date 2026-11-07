<?php

namespace Tests\Feature;

use App\Models\Projectsvariable;
use App\Rules\FirebasePrefix;
use Illuminate\Support\Facades\Validator;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

class HotelSettingsTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    public function test_a_new_hotel_gets_its_own_settings()
    {
        $alpha = $this->makeHotel('alpha', ['name' => 'Alpha Hotel']);
        $beta = $this->makeHotel('beta', ['name' => 'Beta Hotel']);
        $alpha->createDefaultSettings();
        $beta->createDefaultSettings();

        Tenant::runAs($alpha, function () {
          $this->assertSame('Alpha Hotel', Projectsvariable::first()->projectName);
          $this->assertSame(1, Projectsvariable::count());
        });
        Tenant::runAs($beta, function () {
          $this->assertSame('Beta Hotel', Projectsvariable::first()->projectName);
        });
    }

    public function test_the_project_password_is_returned_once_and_stored_hashed()
    {
        $hotel = $this->makeHotel('alpha');
        $password = $hotel->createDefaultSettings();

        $stored = Projectsvariable::forHotel($hotel->id)->first()->getAttributes()['projectPassword'];
        $this->assertNotSame($password, $stored);
        $this->assertTrue(password_verify($password, $stored));
    }

    public function test_the_checkout_time_the_application_reads_is_there()
    {
        $hotel = $this->makeHotel('alpha');
        $hotel->createDefaultSettings();

        Tenant::runAs($hotel, function () {
          $this->assertSame('14:00:00', Projectsvariable::first()->CheckoutTime);
        });
    }

    public function test_a_hotel_can_only_have_one_settings_row()
    {
        $hotel = $this->makeHotel('alpha');
        $hotel->createDefaultSettings();

        $this->expectException(\Illuminate\Database\QueryException::class);
        $hotel->createDefaultSettings();
    }

    public function test_the_hotel_commands_work()
    {
        $this->artisan('hotel:create', ['name' => 'Grand Riyadh', '--domain' => 'grand.example.com'])
             ->assertExitCode(0);
        $this->artisan('hotel:create', ['name' => 'Grand Riyadh'])->assertExitCode(1);

        $this->assertDatabaseHas('hotels', ['slug' => 'grand-riyadh', 'domain' => 'grand.example.com']);
        $this->assertDatabaseHas('projectsvariables', ['projectName' => 'Grand Riyadh']);

        $this->artisan('hotel:settings', ['hotel' => 'grand-riyadh'])->assertExitCode(0);
        $this->artisan('hotel:settings', ['hotel' => 'nobody'])->assertExitCode(1);
    }

    public function test_the_node_of_a_hotel_in_firebase_must_be_a_valid_and_free_name()
    {
        $this->makeHotel('taken', ['firebase_prefix' => 'Sheraton']);
        $valid = fn ($name, $ignore = null) => Validator::make(['p' => $name], ['p' => [new FirebasePrefix($ignore)]])->passes();

        foreach (['grand-riyadh', 'damascus_palace', 'h001', 'Marriott2', 'hotel1'] as $good) {
          $this->assertTrue($valid($good), $good);
        }
        // a name that starts like another one is fine: each hotel has one node and the rules compare it whole
        $this->makeHotel('one', ['firebase_prefix' => 'hotel1']);
        $this->assertTrue($valid('hotel10'));

        foreach (['a', '_check', '.info', '1hotel', 'has.dot', 'a/b', 'a b', 'x$y', 'x#y', 'x[1]', 'عربي', str_repeat('a', 61)] as $bad) {
          $this->assertFalse($valid($bad), $bad);
        }
        $this->assertFalse($valid('Sheraton'), 'a name already used');
        $this->assertFalse($valid('sheraton'), 'the same name in other letters');
        $this->assertTrue($valid('Sheraton', \App\Models\Hotel::where('firebase_prefix', 'Sheraton')->value('id')), 'a hotel may keep its own name');
    }
}

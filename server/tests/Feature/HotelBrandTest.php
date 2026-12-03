<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The login screen of the guest shows the name and the logo of the hotel before there is a token: getLogo is open and answers only these two.
 */
class HotelBrandTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    public function test_the_name_and_the_logo_of_the_hotel_are_given_without_a_token_and_only_of_the_hotel_named_in_the_request()
    {
        Cache::flush();
        $alpha = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $alpha->createDefaultSettings();
        $beta = $this->makeHotel('beta', ['name' => 'Beta Inn']);
        $beta->createDefaultSettings();
        \Illuminate\Support\Facades\DB::table('projectsvariables')->where('hotel', $alpha->id)->update(['Logo' => 'https://example.test/alpha.png']);

        $answer = $this->getJson('/api/reservations/getLogo', ['X-Hotel' => 'alpha'])->assertOk()->assertJsonPath('result', 'success');
        $answer->assertJsonPath('name', 'Alpha Palace')->assertJsonPath('logo', 'https://example.test/alpha.png');
        // nothing else about the hotel leaves with it
        $this->assertSame(['result', 'logo', 'name', 'error'], array_keys($answer->json()));

        $this->getJson('/api/reservations/getLogo', ['X-Hotel' => 'beta'])->assertOk()->assertJsonPath('name', 'Beta Inn');
    }
}

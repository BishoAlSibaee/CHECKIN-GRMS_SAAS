<?php

namespace Tests\Concerns;

use App\Models\Building;
use App\Models\Client;
use App\Models\Floor;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\Serviceemployee;
use App\Support\Tenant;

trait MakesHotels
{
    protected function makeHotel(string $slug, array $attributes = []): Hotel
    {
        return Hotel::create(array_merge([
          'name' => 'Hotel '.$slug,
          'slug' => $slug,
          'firebase_prefix' => 'fb-'.$slug,
          'active' => true,
        ], $attributes));
    }

    protected function makeBuilding(Hotel $hotel, int $number = 1, string $name = null): Building
    {
        return Tenant::runAs($hotel, function () use ($number, $name) {
          $building = new Building();
          $building->projectId = 1;
          $building->buildingNo = $number;
          $building->buildingName = $name ?: 'Building '.$number;
          $building->floorsNumber = 1;
          $building->save();
          return $building;
        });
    }

    protected function makeRoom(Hotel $hotel, int $roomNumber): Room
    {
        return Tenant::runAs($hotel, function () use ($hotel, $roomNumber) {
          $building = Building::first() ?: $this->makeBuilding($hotel);
          $floor = Floor::first();
          if ($floor == null) {
            $floor = new Floor();
            $floor->building_id = $building->id;
            $floor->floorNumber = 1;
            $floor->rooms = 0;
            $floor->save();
          }
          $room = new Room();
          $room->RoomNumber = $roomNumber;
          $room->Building = $building->buildingNo;
          $room->building_id = $building->id;
          $room->Floor = $floor->floorNumber;
          $room->floor_id = $floor->id;
          $room->message = '';
          $room->save();
          return $room;
        });
    }

    protected function makeClient(Hotel $hotel, string $mobile): Client
    {
        return Tenant::runAs($hotel, function () use ($mobile) {
          $client = new Client();
          $client->FirstName = 'Test';
          $client->LastName = 'Guest';
          $client->Mobile = $mobile;
          $client->IdType = 'ID';
          $client->IdNumber = '1';
          $client->save();
          return $client;
        });
    }

    // a staff member of the hotel, with a login token whose text is exactly $token
    protected function makeStaff(Hotel $hotel, string $token, int $jobNumber = 1001, string $department = 'Reception'): Serviceemployee
    {
        return Tenant::runAs($hotel, function () use ($hotel, $token, $jobNumber, $department) {
          $employee = new Serviceemployee();
          $employee->projectId = 1;
          $employee->name = 'Staff';
          $employee->jobNumber = $jobNumber;
          $employee->password = 'x';
          $employee->department = $department;
          $employee->mobile = 500000000;
          $employee->token = '0';
          $employee->control = 'all';
          $employee->logedin = 1;
          $employee->save();
          $employee->tokens()->create([
            'name' => 'test',
            'token' => hash('sha256', $token),
            'abilities' => ['staff', 'department:'.$department],
            'hotel_id' => $hotel->id,
            'expires_at' => null,
          ]);
          return $employee;
        });
    }
}

<?php

namespace App\Http\Controllers\Concerns;

trait HotelSettingsStore
{
    function setTemperature(int $temp) {
      return $this->setRoomsField('TempSetPoint', $temp);
    }

    function setTempIntervalInDBs($interval) {
      return $this->setRoomsField('SetPointInterval', $interval);
    }

    function setWelcomeMessageInDBs(String $message) {
      return $this->setRoomsField('WelcomeMessage', $message);
    }

    function setDoorInterval(int $interval) {
      return $this->setRoomsField('DoorWarning', $interval);
    }

    function setCheckinModeDurationInDBs(int $duration) {
      return $this->setRoomsField('CheckInModeTime', $duration);
    }

    function setCheckoutModeDurationInDBs(int $duration) {
      return $this->setRoomsField('CheckOutModeTime', $duration);
    }

    function setLogoInDBs(String $path) {
      return $this->setRoomsField('Logo', $path);
    }
}

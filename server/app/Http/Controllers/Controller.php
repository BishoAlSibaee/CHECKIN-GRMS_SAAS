<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use App\Support\Tenant;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Values that depend on the hotel of the request. The controllers read them as
     * $this->projectName and so on, they are not stored in properties.
     */
    public function __get($name)
    {
        $hotel = Tenant::hotel();
        switch ($name) {
          case 'firebaseUrl':
            return rtrim(config('services.firebase.database_url'),'/');
          case 'projectName':
            return $hotel ? $hotel->firebase_prefix : null;
          case 'URL':
            return $hotel ? $hotel->baseUrl().'/' : rtrim(config('app.url'),'/').'/';
          case 'projectUrl':
            return ($hotel ? $hotel->baseUrl() : rtrim(config('app.url'),'/')).'/Guest';
        }
        trigger_error('Undefined property: '.static::class.'::$'.$name, E_USER_NOTICE);
        return null;
    }
}

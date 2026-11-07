<?php

namespace App\Providers;

use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\PersonalAccessToken;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // login tokens: our model (end date, hotel), and the apps may send the token in the field
        // my_token / api_token as they always did, or as "Authorization: Bearer"
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        Sanctum::getAccessTokenFromRequestUsing(function ($request) {
          return $request->bearerToken() ?: ($request->input('my_token') ?: $request->input('api_token'));
        });
        // a token that ended, or belongs to another hotel, is refused
        Sanctum::authenticateAccessTokensUsing(function ($accessToken, bool $isValid) {
          if (!$isValid || $accessToken->isExpired()) {
            return false;
          }
          return !Tenant::check() || (int) $accessToken->hotel_id === (int) Tenant::id();
        });

        // like "unique" and "exists", but only looks at the rows of the current hotel
        // usage: tenant_unique:table,column[,ignoreId]  tenant_exists:table,column
        Validator::extend('tenant_unique', function ($attribute, $value, $parameters) {
          $query = $this->tenantQuery($parameters[0])->where($parameters[1], $value);
          if (isset($parameters[2])) {
            $query->where('id', '<>', $parameters[2]);
          }
          return !$query->exists();
        }, 'The :attribute has already been taken.');

        Validator::extend('tenant_exists', function ($attribute, $value, $parameters) {
          return $this->tenantQuery($parameters[0])->where($parameters[1], $value)->exists();
        }, 'The selected :attribute is invalid.');
    }

    private function tenantQuery($table)
    {
        $query = DB::table($table);
        $column = Tenant::columnFor($table);
        if ($column && Tenant::check()) {
          $query->where($column, Tenant::id());
        }
        return $query;
    }
}

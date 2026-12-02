<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            // what a PMS sends: signed with the credential of its hotel, no login token, no X-Hotel (the hotel is the one of the credential)
            Route::prefix('api/pms/v1')
                ->middleware(['throttle:pms', 'pms.signed'])
                ->namespace($this->namespace)
                ->group(base_path('routes/pms.php'));

            // the administration dashboard: the operators of the platform, no hotel in the request
            Route::prefix('api/admin')
                ->middleware(['throttle:admin'])
                ->namespace($this->namespace)
                ->group(base_path('routes/admin.php'));

            // the installers of the platform: their own login, no hotel in the request
            Route::prefix('api/installer')
                ->middleware(['throttle:installer'])
                ->namespace($this->namespace)
                ->group(base_path('routes/installer.php'));

            Route::prefix('api/maintenance')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/maintenance.php'));

            Route::prefix('api/roomsManagement')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/roomsManagement.php'));

            Route::prefix('api/reservations')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/reservations.php'));

            Route::prefix('api/users')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/users.php'));

            Route::prefix('api/facilitys')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/facilitys.php'));
                
            Route::prefix('api/elevator')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/elevator.php'));
                
            Route::prefix('guest')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/guest.php'));
                

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        // Every device of a hotel reaches the server from the same public address, so a limit per address would
        // stop a hotel when a few devices (or a few orders at once) are busy. A caller with a token is counted by
        // its token; one without by its address. A wrong token does not buy a new allowance: RequireToken counts the
        // refused requests per address (tokens.limits.failures_per_minute).
        // the dashboard of the operators: counted by address
        RateLimiter::for('admin', function (Request $request) {
            return Limit::perMinute((int) config('admin.per_address'))->by('admin:'.$request->ip());
        });

        RateLimiter::for('installer', function (Request $request) {
            return Limit::perMinute((int) config('installer.per_address'))->by('installer:'.$request->ip());
        });

        // a PMS is counted by its credential (a wrong key id by address)
        RateLimiter::for('pms', function (Request $request) {
            $key = (string) $request->header('X-Key-Id');
            return Limit::perMinute((int) config('tokens.limits.per_pms', 600))->by($key !== '' ? 'pms:'.$key : 'pms-address:'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            $token = $request->bearerToken() ?: ($request->input('my_token') ?: $request->input('api_token'));
            if (is_string($token) && trim($token) !== '') {
              return Limit::perMinute((int) config('tokens.limits.per_token'))->by('token:'.sha1(trim($token)));
            }
            return Limit::perMinute((int) config('tokens.limits.per_address'))->by('address:'.$request->ip());
        });
    }
}

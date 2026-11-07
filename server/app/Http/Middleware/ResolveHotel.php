<?php

namespace App\Http\Middleware;

use App\Models\Hotel;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

class ResolveHotel
{
    public function handle(Request $request, Closure $next)
    {
        $hotel = $this->find($request);
        if ($hotel == null) {
          return response()->json(['result' => 'failed','error' => 'hotel is not specified'], 400);
        }
        if (!$hotel->active) {
          return response()->json(['result' => 'failed','error' => 'hotel is not active'], 403);
        }
        Tenant::set($hotel);
        try {
          return $next($request);
        }
        finally {
          Tenant::clear();
        }
    }

    private function find(Request $request): ?Hotel
    {
        $host = strtolower($request->getHost());
        if ($host != '' && ($hotel = Hotel::findCached('domain', $host))) {
          return $hotel;
        }
        $slug = $request->header(config('tenancy.header'));
        if ($slug != null && $slug != '') {
          return Hotel::findCached('slug', $slug);
        }
        $default = config('tenancy.default_hotel');
        if ($default != null && $default != '') {
          return Hotel::findCached('id', $default);
        }
        return null;
    }
}

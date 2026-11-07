<?php

namespace App\Services;

use App\Models\Hotel;
use App\Rules\FirebasePrefix;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Adds a hotel: what the command hotel:create and the administration dashboard both do.
 */
class HotelProvisioner
{
    /**
     * @param array $input name (required), slug, domain, base_url, firebase_prefix, country, timezone
     * @return array ['errors' => string[]] or ['hotel' => Hotel, 'project_password' => string, 'enrollment_secret' => string] (the secrets are shown once)
     */
    public function create(array $input): array
    {
        $slug = !empty($input['slug']) ? $input['slug'] : Str::slug($input['name'] ?? '');
        $data = [
          'name' => $input['name'] ?? null,
          'slug' => $slug,
          'domain' => !empty($input['domain']) ? strtolower($input['domain']) : null,
          'base_url' => $input['base_url'] ?? null,
          'firebase_prefix' => !empty($input['firebase_prefix']) ? $input['firebase_prefix'] : $slug,
          'country' => strtoupper($input['country'] ?? 'SA'),
          'timezone' => $input['timezone'] ?? 'Asia/Riyadh',
          'active' => true,
        ];

        $validator = Validator::make($data, [
          'name' => 'required|max:100',
          'slug' => 'required|alpha_dash|max:60|unique:hotels,slug',
          'domain' => 'nullable|max:190|unique:hotels,domain',
          'base_url' => 'nullable|url|max:255',
          'firebase_prefix' => ['required', new FirebasePrefix],
          'country' => 'required|size:2',
          'timezone' => 'required|timezone',
        ]);
        if ($validator->fails()) {
          return ['errors' => $validator->errors()->all()];
        }

        $hotel = Hotel::create($data);
        $projectPassword = $hotel->createDefaultSettings();
        return ['hotel' => $hotel, 'project_password' => $projectPassword, 'enrollment_secret' => $hotel->newEnrollmentSecret()];
    }
}

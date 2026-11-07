<?php

namespace App\Services\Pms;

use App\Models\PmsCredential;
use App\Models\PmsSetting;
use App\Services\PmsSignature;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * GRMS asks the PMS for something (docs/pms-contract.md, sections 7 and 8b): a signed GET on https://<pms>/api/grms/v1/...
 */
class PmsClient
{
    /**
     * @throws RuntimeException when the link is not set up or the PMS does not answer with a 2xx
     */
    public function get(string $path, array $query = []): array
    {
        $setting = PmsSetting::current();
        if ($setting->protocol !== 'v1' || !$setting->pms_base_url) {
          throw new RuntimeException('the hotel is not linked to a PMS (protocol v1 and its address are needed)');
        }
        $credential = PmsCredential::where('hotel_id', $setting->hotel_id)->where('direction', 'out')->where('active', true)->first();
        if ($credential === null) {
          throw new RuntimeException('the hotel has no active credential for what GRMS sends to the PMS');
        }
        $response = Http::withHeaders(PmsSignature::headers($credential->key_id, (string) $credential->secret, ''))
          ->timeout(30)->get(rtrim($setting->pms_base_url, '/').'/'.ltrim($path, '/'), $query);
        if (!$response->successful()) {
          throw new RuntimeException('the PMS answered HTTP '.$response->status().' to '.$path);
        }
        return (array) $response->json();
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class UkrPoshtaService
{
    private const API_URL = 'https://www.ukrposhta.ua/address-classifier-ws';

    public function getRegions(?string $search = null): array
    {
        return $this->call('get_regions_by_region_ua', [
            'region_name' => $search ?? '',
        ]);
    }

    public function getCities(string $regionRef, ?string $search = null): array
    {
        return $this->call('get_city_by_region_id_and_district_id_and_city_ua', array_filter([
            'region_id' => $regionRef,
            'city_ua' => $search,
        ], fn ($value) => $value !== null));
    }

    public function getOffices(string $regionRef, ?string $cityRef = null): array
    {
        return $this->call('get_postoffices_by_city_id', array_filter([
            'region_id' => $regionRef,
            'city_id' => $cityRef,
        ], fn ($value) => $value !== null));
    }

    private function call(string $endpoint, array $query): array
    {
        $token = settings('ukr_poshta_api_bearer');

        if (!$token) {
            throw new RuntimeException('Ukrposhta API Bearer token is not configured in settings.');
        }

        $response = Http::acceptJson()
            ->withToken($token)
            ->timeout(30)
            ->get(self::API_URL . '/' . $endpoint, $query)
            ->throw();

        $entries = $response->json('Entries.Entry', []);

        if (!is_array($entries)) {
            return [];
        }

        // The API returns either a list or a single Entry object.
        return array_is_list($entries) ? $entries : [$entries];
    }
}

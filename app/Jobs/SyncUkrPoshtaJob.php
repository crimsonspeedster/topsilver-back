<?php

namespace App\Jobs;

use App\Models\UkrPoshtaCity;
use App\Models\UkrPoshtaOffice;
use App\Models\UkrPoshtaRegion;
use App\Models\UkrPoshtaSyncLog;
use App\Services\UkrPoshtaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SyncUkrPoshtaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    public function handle(UkrPoshtaService $service): void
    {
        $log = UkrPoshtaSyncLog::create(['started_at' => now()]);

        try {
            $now = now();
            $regionRefs = [];
            $cityRefs = [];
            $officeRefs = [];
            $processed = 0;

            $regions = $service->getRegions();
            if ($regions === []) {
                throw new \RuntimeException('Ukrposhta returned an empty regions directory.');
            }

            foreach ($regions as $region) {
                $ref = (string) ($region['REGION_ID'] ?? '');
                if ($ref === '') {
                    continue;
                }

                $regionRefs[] = $ref;
                UkrPoshtaRegion::updateOrCreate(
                    ['ref' => $ref],
                    [
                        'name_ua' => $region['REGION_UA'] ?? $region['REGION_EN'] ?? $ref,
                        'name_en' => $region['REGION_EN'] ?? null,
                        'koatuu' => $region['REGION_KOATUU'] ?? null,
                        'katottg' => $region['REGION_KATOTTG'] ?? null,
                        'is_active' => true,
                    ]
                );

                $cities = $service->getCities($ref);
                foreach (array_chunk($cities, 250) as $chunk) {
                    $rows = [];
                    foreach ($chunk as $city) {
                        $cityRef = (string) ($city['CITY_ID'] ?? '');
                        if ($cityRef === '') {
                            continue;
                        }

                        $cityRefs[] = $cityRef;
                        $rows[] = [
                            'ref' => $cityRef,
                            'region_ref' => $ref,
                            'district_ref' => isset($city['DISTRICT_ID']) ? (string) $city['DISTRICT_ID'] : null,
                            'name_ua' => $city['CITY_UA'] ?? $city['CITY_EN'] ?? $cityRef,
                            'name_en' => $city['CITY_EN'] ?? null,
                            'type_ua' => $city['CITYTYPE_UA'] ?? null,
                            'short_type_ua' => $city['SHORTCITYTYPE_UA'] ?? null,
                            'koatuu' => $city['CITY_KOATUU'] ?? null,
                            'katottg' => $city['CITY_KATOTTG'] ?? null,
                            'is_active' => !isset($city['NAME_UA']) || str_contains(mb_strtolower((string) $city['NAME_UA']), 'актив'),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($rows) {
                        UkrPoshtaCity::upsert($rows, ['ref'], [
                            'region_ref', 'district_ref', 'name_ua', 'name_en', 'type_ua',
                            'short_type_ua', 'koatuu', 'katottg', 'is_active', 'updated_at',
                        ]);
                    }
                    $processed += count($rows);
                }

                $offices = $service->getOffices($ref);
                foreach (array_chunk($offices, 250) as $chunk) {
                    $rows = [];
                    foreach ($chunk as $office) {
                        $officeRef = (string) ($office['ID'] ?? '');
                        $cityRef = (string) ($office['CITY_ID'] ?? '');
                        if ($officeRef === '' || $cityRef === '') {
                            continue;
                        }

                        $officeRefs[] = $officeRef;
                        $lockCode = isset($office['LOCK_CODE']) ? (int) $office['LOCK_CODE'] : null;
                        $rows[] = [
                            'ref' => $officeRef,
                            'region_ref' => $ref,
                            'city_ref' => $cityRef,
                            'postcode' => $office['POSTINDEX'] ?? null,
                            'techindex' => $office['TECHINDEX'] ?? null,
                            'name' => $office['PO_SHORT'] ?? $office['POSTINDEX'] ?? $officeRef,
                            'full_name' => $office['PO_LONG'] ?? null,
                            'type' => $office['TYPE_SHORT'] ?? $office['TYPE_LONG'] ?? null,
                            'address' => trim(implode(', ', array_filter([
                                $office['STREETTYPE_UA'] ?? null,
                                $office['STREET_UA'] ?? null,
                                $office['HOUSENUMBER'] ?? null,
                            ]))) ?: ($office['ADDRESS'] ?? null),
                            'phone' => $office['PHONE'] ?? null,
                            'longitude' => $office['LONGITUDE'] ?? null,
                            'latitude' => $office['LATTITUDE'] ?? null,
                            'lock_code' => $lockCode,
                            'payload' => json_encode($office, JSON_UNESCAPED_UNICODE),
                            'is_active' => $lockCode === null || $lockCode === 0,
                            'last_synced_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($rows) {
                        UkrPoshtaOffice::upsert($rows, ['ref'], [
                            'region_ref', 'city_ref', 'postcode', 'techindex', 'name',
                            'full_name', 'type', 'address', 'phone', 'longitude', 'latitude',
                            'lock_code', 'payload', 'is_active', 'last_synced_at', 'updated_at',
                        ]);
                    }
                    $processed += count($rows);
                }

                usleep(150000);
            }

            if ($regionRefs) {
                UkrPoshtaRegion::whereNotIn('ref', $regionRefs)->update(['is_active' => false]);
            }
            if ($cityRefs) {
                UkrPoshtaCity::whereNotIn('ref', $cityRefs)->update(['is_active' => false]);
            }
            if ($officeRefs) {
                UkrPoshtaOffice::whereNotIn('ref', $officeRefs)->update(['is_active' => false]);
            }

            $log->update([
                'success' => true,
                'finished_at' => now(),
                'items_processed' => $processed,
            ]);
        } catch (Throwable $exception) {
            $log->update([
                'success' => false,
                'finished_at' => now(),
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}

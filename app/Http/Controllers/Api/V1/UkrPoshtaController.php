<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaginationResource;
use App\Http\Resources\UkrPoshtaCityResource;
use App\Http\Resources\UkrPoshtaOfficeResource;
use App\Http\Resources\UkrPoshtaRegionResource;
use App\Models\UkrPoshtaCity;
use App\Models\UkrPoshtaOffice;
use App\Models\UkrPoshtaRegion;
use Illuminate\Http\Request;

class UkrPoshtaController extends Controller
{
    public function regions(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);

        $regions = UkrPoshtaRegion::query()
            ->active()
            ->when($validated['search'] ?? null, fn ($query, $search) => $query->search($search))
            ->orderBy('name_ua')
            ->get();

        return response()->json([
            'data' => UkrPoshtaRegionResource::collection($regions),
        ]);
    }

    public function citiesByRegion(string $regionId, Request $request)
    {
        abort_unless(ctype_digit($regionId), 404);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);

        $cities = UkrPoshtaCity::query()
            ->active()
            ->where('region_ref', $regionId)
            ->when($validated['search'] ?? null, fn ($query, $search) => $query->search($search))
            ->orderBy('name_ua')
            ->paginate(30);

        return response()->json([
            'data' => [
                'cities' => UkrPoshtaCityResource::collection($cities->items()),
                'pagination' => new PaginationResource($cities),
            ],
        ]);
    }

    public function officesByCity(string $regionId, string $cityId, Request $request)
    {
        abort_unless(ctype_digit($regionId) && ctype_digit($cityId), 404);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);

        $offices = UkrPoshtaOffice::query()
            ->active()
            ->where('region_ref', $regionId)
            ->where('city_ref', $cityId)
            ->when($validated['search'] ?? null, fn ($query, $search) => $query->search($search))
            ->orderBy('name')
            ->paginate(30);

        return response()->json([
            'data' => [
                'offices' => UkrPoshtaOfficeResource::collection($offices->items()),
                'pagination' => new PaginationResource($offices),
            ],
        ]);
    }
}

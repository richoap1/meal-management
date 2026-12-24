<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\StoreDistance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function findNearest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $stores = Store::all()
            ->map(function (Store $store) use ($data): Store {
                $store->distance = StoreDistance::kilometers(
                    (float) $data['latitude'],
                    (float) $data['longitude'],
                    (float) $store->latitude,
                    (float) $store->longitude,
                );

                return $store;
            })
            ->filter(fn (Store $store) => $store->distance <= StoreDistance::MAX_KM)
            ->sortBy('distance')
            ->values();

        return response()->json([
            'status' => 'success',
            'radius_km' => StoreDistance::MAX_KM,
            'data' => $stores,
        ]);
    }
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => Store::orderBy('name')->get(),
        ]);
    }

    public function show(Store $store): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'store' => $store,
            'products' => $store->products()
                ->where('is_available', true)
                ->orderBy('product_name')
                ->get(),
        ]);
    }
}

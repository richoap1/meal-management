<?php

namespace App\Services;

class StoreDistance
{
    public const MAX_KM = 40;

    public static function kilometers(float $latitude, float $longitude, float $storeLatitude, float $storeLongitude): float
    {
        $deltaLatitude = deg2rad($storeLatitude - $latitude);
        $deltaLongitude = deg2rad($storeLongitude - $longitude);
        $a = sin($deltaLatitude / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($storeLatitude)) * sin($deltaLongitude / 2) ** 2;

        return 6371 * 2 * asin(sqrt(max(0.0, min(1.0, $a))));
    }
}

<?php

namespace Database\Seeders;

use App\Models\City;
use App\Services\Delivery\OrioService;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Seed cities from the Orio cities API.
     *
     * Confirmed response shape (from API probe):
     * Direct array: [ { "id": "1", "city_name": "18 Hazari", "country_id": "1", ... } ]
     */
    public function run(): void
    {
        $service = new OrioService();
        $cities  = $service->cities(); // direct array of city objects

        foreach ($cities as $c) {
            $cityId   = data_get($c, 'id');
            $cityName = data_get($c, 'city_name');

            if (! $cityId || ! $cityName) {
                continue;
            }

            City::updateOrCreate(
                ['name' => $cityName],
                ['orio_city_id' => (int) $cityId]
            );
        }
    }
}

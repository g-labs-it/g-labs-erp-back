<?php

namespace Database\Seeders;

use App\Constants\CityConstant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    /**
     *
     * Summary: Sync the cities table with database/data/cities.json. Names already in the table
     * are left as they are, so it is safe to run again after the list is updated.
     *
     * The list is the English city names from madurapa/sri-lanka-provinces-districts-cities (MIT).
     *
     * @return void
     */
    public function run(): void
    {
        $names = json_decode(
            file_get_contents(database_path('data/cities.json')),
            true
        );
        $now = now();

        $rows = array_map(fn(string $name) => [
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ], $names);

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('cities')->insertOrIgnore($chunk);
        }

        // CityService caches the list, so the next request reads the synced names
        Cache::forget(CityConstant::CACHE_KEY);
    }
}

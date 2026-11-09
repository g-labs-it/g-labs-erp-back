<?php

namespace App\Services\City;

use App\Constants\CityConstant;
use App\Helpers\ApiExceptionHelper;
use App\Repositories\City\CityRepository;
use Exception;
use Illuminate\Support\Facades\Cache;

class CityService
{
    protected CityRepository $cityRepository;

    /**
     * @param CityRepository $cityRepository
     */
    public function __construct(CityRepository $cityRepository)
    {
        $this->cityRepository = $cityRepository;
    }

    /**
     *
     * Summary: Search cities by name. Names that start with the text come first, then names that
     * contain it. The full list is cached until CitySeeder syncs it again, as a plain array because
     * the cache store doesn't unserialize objects (cache.serializable_classes is false).
     *
     * @param string|null $search
     * @return array<int, string>
     * @throws Exception
     */
    public function index(string|null $search = null): array
    {
        try {
            $term = mb_strtolower(trim($search ?? ''));

            if ($term === '') {
                return [];
            }

            $cities = Cache::rememberForever(
                CityConstant::CACHE_KEY,
                fn() => $this->cityRepository->index()
            );

            $startsWith = [];
            $contains = [];

            foreach ($cities as $city) {
                $position = mb_strpos(mb_strtolower($city), $term);

                if ($position === 0) {
                    $startsWith[] = $city;
                } elseif ($position !== false) {
                    $contains[] = $city;
                }
            }

            return array_slice(
                array_merge($startsWith, $contains),
                0,
                CityConstant::SEARCH_LIMIT
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching cities-(service): '
            );

            throw $exception;
        }
    }
}

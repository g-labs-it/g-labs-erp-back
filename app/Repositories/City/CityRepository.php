<?php

namespace App\Repositories\City;

use App\Helpers\ApiExceptionHelper;
use App\Models\City;
use Exception;

class CityRepository
{
    /**
     *
     * Summary: Retrieve all cities
     *
     * @return array<int, string>
     * @throws Exception
     */
    public function index(): array
    {
        try {
            return City::orderBy('name')->pluck('name')->all();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching cities-(repository): '
            );

            throw $exception;
        }
    }
}

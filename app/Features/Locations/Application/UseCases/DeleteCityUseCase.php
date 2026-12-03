<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Locations\Domain\Repositories\CityRepositoryInterface;
use Illuminate\Validation\ValidationException;

class DeleteCityUseCase
{
    public function __construct(
        private readonly CityRepositoryInterface $cities,
    ) {}

    public function execute(int $cityId): bool
    {
        if ($this->cities->countDistricts($cityId) > 0 || $this->cities->countBranches($cityId) > 0) {
            throw ValidationException::withMessages([
                'city' => ['Cannot delete a city that still has districts or branches.'],
            ]);
        }

        return $this->cities->delete($cityId);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Brand\Repositories;

use App\Modules\Brand\Models\Brand;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BrandRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function findById(string $id): ?Brand;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Brand;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Brand $brand, array $attributes): Brand;

    public function delete(Brand $brand): void;
}

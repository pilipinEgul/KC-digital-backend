<?php

declare(strict_types=1);

namespace App\Modules\Brand\Repositories;

use App\Modules\Brand\Models\Brand;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentBrandRepository implements BrandRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Brand::query()
            ->when(
                isset($filters['search']),
                fn ($q) => $q->where('name', 'ilike', '%'.$filters['search'].'%'),
            )
            ->when(
                isset($filters['status']),
                fn ($q) => $q->where('status', $filters['status']),
            )
            ->when(
                isset($filters['owner_id']),
                fn ($q) => $q->where('owner_id', $filters['owner_id']),
            )
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findById(string $id): ?Brand
    {
        return Brand::query()->find($id);
    }

    public function create(array $attributes): Brand
    {
        return Brand::query()->create($attributes);
    }

    public function update(Brand $brand, array $attributes): Brand
    {
        $brand->fill($attributes)->save();

        return $brand->refresh();
    }

    public function delete(Brand $brand): void
    {
        $brand->delete();
    }
}

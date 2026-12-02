<?php

declare(strict_types=1);

namespace App\Modules\Brand\Services;

use App\Modules\Brand\Models\Brand;
use App\Modules\Brand\Repositories\BrandRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Application service for the Brand module.
 *
 * Holds business rules and orchestrates persistence through the repository.
 * Controllers stay thin; the repository stays free of domain logic.
 */
final class BrandService
{
    public function __construct(
        private readonly BrandRepositoryInterface $brands,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->brands->paginate($filters, $perPage);
    }

    public function get(string $id): ?Brand
    {
        return $this->brands->findById($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Brand
    {
        return DB::transaction(function () use ($data): Brand {
            $data['slug'] = $this->uniqueSlug($data['name']);
            $data['status'] ??= 'pending';

            return $this->brands->create($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Brand $brand, array $data): Brand
    {
        return DB::transaction(fn (): Brand => $this->brands->update($brand, $data));
    }

    public function delete(Brand $brand): void
    {
        $this->brands->delete($brand);
    }

    private function uniqueSlug(string $name): string
    {
        return Str::slug($name).'-'.Str::lower(Str::random(6));
    }
}

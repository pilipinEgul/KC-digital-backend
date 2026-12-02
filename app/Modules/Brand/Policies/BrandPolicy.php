<?php

declare(strict_types=1);

namespace App\Modules\Brand\Policies;

use App\Models\User;
use App\Modules\Brand\Models\Brand;

/**
 * Authorization for Brand resources.
 *
 * Admins (checked via spatie/laravel-permission) may manage every brand;
 * a brand owner may manage only their own.
 */
final class BrandPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'brand']);
    }

    public function view(User $user, Brand $brand): bool
    {
        return $this->owns($user, $brand) || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'brand']);
    }

    public function update(User $user, Brand $brand): bool
    {
        return $this->owns($user, $brand) || $user->hasRole('admin');
    }

    public function delete(User $user, Brand $brand): bool
    {
        return $this->owns($user, $brand) || $user->hasRole('admin');
    }

    private function owns(User $user, Brand $brand): bool
    {
        return $brand->owner_id === $user->id;
    }
}

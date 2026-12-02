<?php

declare(strict_types=1);

namespace App\Modules\Shared\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Marker trait for models using UUID (v4/v7) string primary keys.
 *
 * Wraps Laravel's HasUuids so every module opts in through a single KC-owned
 * seam — handy if we later switch to ordered UUIDv7 or ULIDs platform-wide.
 */
trait HasUuid
{
    use HasUuids;
}

<?php

declare(strict_types=1);

namespace App\Modules\Brand\Models;

use App\Models\User;
use App\Modules\Shared\Concerns\HasUuid;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A brand account within the KC platform.
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string $status
 */
final class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    use HasUuid;
    use SoftDeletes;

    protected $table = 'kc_i_brands';

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'website',
        'industry',
        'status',
    ];

    protected $casts = [
        'created_at' => 'immutable_datetime',
        'updated_at' => 'immutable_datetime',
        'deleted_at' => 'immutable_datetime',
    ];

    /** The user who owns this brand account. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    protected static function newFactory(): BrandFactory
    {
        return BrandFactory::new();
    }
}

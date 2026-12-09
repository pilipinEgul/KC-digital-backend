<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Models;

use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * Chart-of-accounts entry (kc_i_accounts) — a SETUP record. Referenced by
 * every transaction and ledger line.
 *
 * @property string $code
 * @property string $name
 * @property string $type           asset|liability|equity|revenue|expense
 * @property string $normal_balance debit|credit
 */
final class Account extends Model
{
    use HasUuid;

    protected $table = 'kc_i_accounts';

    protected $fillable = ['code', 'name', 'type', 'normal_balance', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}

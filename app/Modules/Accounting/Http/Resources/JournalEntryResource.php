<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Http\Resources;

use App\Modules\Accounting\Models\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin JournalEntry
 */
final class JournalEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ref' => $this->ref,
            'date' => $this->date?->format('M j, Y'),
            'memo' => $this->memo,
            'category' => $this->category,
            'lines' => $this->lines->map(fn ($line): array => [
                'account' => $line->account,
                'debit' => (float) $line->debit > 0 ? (float) $line->debit : null,
                'credit' => (float) $line->credit > 0 ? (float) $line->credit : null,
            ])->all(),
            'total_debit' => (float) $this->lines->sum('debit'),
            'total_credit' => (float) $this->lines->sum('credit'),
        ];
    }
}

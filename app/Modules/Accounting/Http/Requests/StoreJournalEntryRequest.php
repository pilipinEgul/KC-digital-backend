<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'memo' => ['required', 'string', 'min:2', 'max:255'],
            'category' => ['required', Rule::in(['Payroll', 'Revenue', 'Expense', 'Loss', 'Other'])],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account' => ['required', 'string', 'max:160'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /** Enforce the double-entry rule: each line is debit XOR credit, and totals balance. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var array<int, array{account?: string, debit?: mixed, credit?: mixed}> $lines */
            $lines = (array) $this->input('lines', []);

            $totalDebit = 0.0;
            $totalCredit = 0.0;

            foreach ($lines as $i => $line) {
                $debit = (float) ($line['debit'] ?? 0);
                $credit = (float) ($line['credit'] ?? 0);

                // Exactly one side must be positive.
                if (($debit > 0) === ($credit > 0)) {
                    $v->errors()->add("lines.{$i}", 'Each line must have either a debit or a credit amount.');
                }

                $totalDebit += $debit;
                $totalCredit += $credit;
            }

            if ($totalDebit <= 0) {
                $v->errors()->add('lines', 'The entry total must be greater than zero.');
            }

            if (round($totalDebit, 2) !== round($totalCredit, 2)) {
                $v->errors()->add('lines', 'Total debits must equal total credits.');
            }
        });
    }
}

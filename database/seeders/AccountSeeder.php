<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Accounting\Models\Account;
use Illuminate\Database\Seeder;

/**
 * kc_i_accounts — Chart of Accounts (SETUP). Idempotent, safe to run on any
 * environment (including production) without touching other data.
 */
final class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['1010', 'Cash in Bank', 'asset', 'debit'],
            ['1100', 'Accounts Receivable', 'asset', 'debit'],
            ['1500', 'Office & Studio Equipment', 'asset', 'debit'],
            ['2110', 'Withholding Tax Payable', 'liability', 'credit'],
            ['2120', 'SSS / PhilHealth / Pag-IBIG Payable', 'liability', 'credit'],
            ['3000', 'Owner Equity', 'equity', 'credit'],
            ['4010', 'Service Revenue', 'revenue', 'credit'],
            ['4050', 'Ecosystem Venture Revenue', 'revenue', 'credit'],
            ['5120', 'Creator Payout Expense', 'expense', 'debit'],
            ['6100', 'Salaries & Wages Expense', 'expense', 'debit'],
            ['6400', 'Bad Debts Expense', 'expense', 'debit'],
        ];

        foreach ($accounts as [$code, $name, $type, $normal]) {
            Account::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'normal_balance' => $normal, 'is_active' => true],
            );
        }
    }
}

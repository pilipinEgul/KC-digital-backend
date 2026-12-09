<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * kc_t_transactions — money transactions & purchases (TRANSACTIONS).
 *
 * Every event where money is involved (sale, purchase, payment, payout,
 * payroll, refund). When a transaction is posted, the LedgerService writes a
 * balanced entry into kc_l_journal_* for reporting, and `journal_entry_id`
 * links back to it — the `t → l` half of the i → t → l flow.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kc_t_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('txn_no')->unique();            // TXN-2026-000123
            $table->string('kind', 16);                    // sale|purchase|payment|payout|payroll|refund|other
            $table->string('direction', 8);                // inflow|outflow
            $table->string('party_type', 24)->nullable();  // brand|customer|creator|employee|partner|vendor
            $table->uuid('party_id')->nullable();
            $table->string('party_name')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('PHP');
            $table->string('status', 12)->default('pending'); // pending|posted|void
            $table->date('occurred_on');
            $table->text('memo')->nullable();
            // Link to the ledger posting this transaction generated (kc_l_journal_entries).
            $table->uuid('journal_entry_id')->nullable()->index();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['kind', 'occurred_on']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kc_t_transactions');
    }
};

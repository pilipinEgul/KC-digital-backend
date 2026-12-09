<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rename the existing double-entry journal into the kc_l_ (LEDGER) tier and
 * link it to the new accounts + transactions. The ledger is what the reports
 * read from. Data is preserved (table rename, not recreate).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('journal_entries', 'kc_l_journal_entries');
        Schema::rename('journal_lines', 'kc_l_journal_lines');

        Schema::table('kc_l_journal_entries', function (Blueprint $table): void {
            // 'manual' when posted by hand, 'transaction' when auto-posted from kc_t_.
            $table->string('source', 16)->default('manual')->after('category');
            $table->uuid('transaction_id')->nullable()->after('source')->index();
        });

        Schema::table('kc_l_journal_lines', function (Blueprint $table): void {
            // Loose reference to kc_i_accounts.code (keeps the free-text name too).
            $table->string('account_code', 16)->nullable()->after('account');
        });
    }

    public function down(): void
    {
        Schema::table('kc_l_journal_lines', fn (Blueprint $t) => $t->dropColumn('account_code'));
        Schema::table('kc_l_journal_entries', fn (Blueprint $t) => $t->dropColumn(['source', 'transaction_id']));
        Schema::rename('kc_l_journal_lines', 'journal_lines');
        Schema::rename('kc_l_journal_entries', 'journal_entries');
    }
};

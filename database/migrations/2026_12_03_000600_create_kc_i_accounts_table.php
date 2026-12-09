<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * kc_i_accounts — Chart of Accounts (SETUP).
 *
 * The master list of accounts. This is the `i` (setup) that is "involved
 * when a transaction begins": every kc_t_ transaction and every kc_l_ ledger
 * line references an account code defined here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kc_i_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 16)->unique();          // e.g. 1010
            $table->string('name');                        // e.g. Cash in Bank
            $table->string('type', 16);                    // asset|liability|equity|revenue|expense
            $table->string('normal_balance', 6);           // debit|credit
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kc_i_accounts');
    }
};

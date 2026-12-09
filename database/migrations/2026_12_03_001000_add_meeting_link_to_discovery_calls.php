<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking management: the KC team confirms a discovery call and attaches the
 * web-conferencing link. (Table is kc_i_discovery_calls after the kc_i rename.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kc_i_discovery_calls', function (Blueprint $table): void {
            $table->string('meeting_link')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('kc_i_discovery_calls', fn (Blueprint $t) => $t->dropColumn('meeting_link'));
    }
};

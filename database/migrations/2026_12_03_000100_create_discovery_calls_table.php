<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Discovery-call bookings submitted from the public site / brand portal.
     * One row per requested slot; the KC team confirms and attaches the
     * conferencing link (status: pending → confirmed → completed/cancelled).
     */
    public function up(): void
    {
        Schema::create('discovery_calls', function (Blueprint $table): void {
            $table->id();
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('company')->nullable();
            $table->timestampTz('scheduled_for')->index();
            $table->string('timezone', 64)->default('Asia/Manila');
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->string('source', 48)->default('brand-portal');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discovery_calls');
    }
};

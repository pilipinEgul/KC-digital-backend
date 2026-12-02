<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Google-Forms-style extra questions: admins attach custom fields to a
     * vacancy ([{label, type: text|textarea, required}]), applicants' answers
     * are stored alongside the application ([{label, value}]).
     */
    public function up(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->jsonb('custom_fields')->nullable();
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->jsonb('answers')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->dropColumn('custom_fields');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->dropColumn('answers');
        });
    }
};

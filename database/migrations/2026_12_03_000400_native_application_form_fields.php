<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Applications are collected natively — the external-form escape hatch
     * (apply_url → Google Forms) is removed, and job_applications gains the
     * full KC hiring-form fields.
     */
    public function up(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->dropColumn('apply_url');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->string('location')->nullable()->after('phone');
            $table->string('facebook_url')->nullable()->after('portfolio_url');
            $table->string('experience', 64)->nullable()->after('resume_url');
            $table->string('expected_salary', 64)->nullable()->after('experience');
            $table->date('available_from')->nullable()->after('expected_salary');
        });
    }

    public function down(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->string('apply_url')->nullable();
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->dropColumn(['location', 'facebook_url', 'experience', 'expected_salary', 'available_from']);
        });
    }
};

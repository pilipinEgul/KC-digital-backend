<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hiring: admin-created vacancies, each reachable via a generated slug
     * link (/careers/{slug}). Applications attach to a vacancy; `apply_url`
     * optionally redirects applicants to an external form (e.g. Google Forms)
     * instead of the native application form.
     */
    public function up(): void
    {
        Schema::create('job_vacancies', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('department')->nullable();
            $table->string('location')->default('Surallah HQ / Remote');
            $table->string('employment_type', 48)->default('Full-time');
            $table->text('description');
            $table->text('requirements')->nullable(); // newline-separated list
            $table->string('apply_url')->nullable();  // external form override
            $table->string('status', 16)->default('open')->index();
            $table->timestampsTz();
        });

        Schema::create('job_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_vacancy_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 48)->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('resume_url')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 24)->default('new')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_vacancies');
    }
};

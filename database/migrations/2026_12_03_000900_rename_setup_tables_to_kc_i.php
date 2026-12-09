<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Bring the existing business master/setup tables into the kc_i_ (SETUP) tier.
 * These hold the reference data "involved when a transaction begins".
 * Framework/vendor tables (users, sanctum, spatie, queue, cache) and security
 * infra (api_clients, login_histories) intentionally keep their names.
 *
 * Data is preserved — these are renames, and foreign keys survive in Postgres.
 */
return new class extends Migration
{
    /** old => new */
    private array $map = [
        'brands' => 'kc_i_brands',
        'discovery_calls' => 'kc_i_discovery_calls',
        'job_vacancies' => 'kc_i_vacancies',
        'job_applications' => 'kc_i_applications',
    ];

    public function up(): void
    {
        foreach ($this->map as $from => $to) {
            Schema::rename($from, $to);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->map, true) as $from => $to) {
            Schema::rename($to, $from);
        }
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Users are keyed by UUID, but the published spatie/permission migration
     * created bigint morph columns — every assignRole() failed with 22P02.
     * Both tables are empty of assignments in all environments, so a direct
     * type change is safe. (PostgreSQL-specific, matching local + VPS.)
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE model_has_roles ALTER COLUMN model_id TYPE uuid USING (model_id::text)::uuid');
        DB::statement('ALTER TABLE model_has_permissions ALTER COLUMN model_id TYPE uuid USING (model_id::text)::uuid');
        // Sanctum tokens point at UUID users too.
        DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN tokenable_id TYPE uuid USING (tokenable_id::text)::uuid');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE model_has_roles ALTER COLUMN model_id TYPE bigint USING 0');
        DB::statement('ALTER TABLE model_has_permissions ALTER COLUMN model_id TYPE bigint USING 0');
        DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN tokenable_id TYPE bigint USING 0');
    }
};

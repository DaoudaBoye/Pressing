<?php

declare(strict_types=1);

use App\Core\Tenancy\Database\TenantSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        // Visibilité d'une ligne : contexte tenant de la session PostgreSQL,
        // ou contournement explicite (console SaaS, connexion, tâches système).
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION app_tenant_visible(row_tenant_id bigint) RETURNS boolean
            LANGUAGE sql STABLE AS $$
                SELECT current_setting('app.rls_bypass', true) = 'on'
                    OR row_tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
            $$
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION forbid_mutation() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'La table % est en ajout seul : utilisez une écriture d''annulation', TG_TABLE_NAME;
            END;
            $$
        SQL);

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status', 20)->index();
            $table->timestampTz('trial_ends_at')->nullable();
            $table->timestampTz('suspended_at')->nullable();
            $table->string('suspension_reason')->nullable();
            $table->char('country_code', 2)->default('SN');
            $table->char('currency', 3)->default('XOF');
            $table->string('timezone')->default('Africa/Dakar');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('tax_id')->nullable()->comment('NINEA');
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE tenants ADD CONSTRAINT tenants_status_check CHECK (status IN ('trialing','active','past_due','read_only','suspended','closed'))");

        Schema::create('platform_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 20);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE platform_users ADD CONSTRAINT platform_users_role_check CHECK (role IN ('super_admin','support','finance'))");

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->restrictOnDelete();
            $table->string('actor_type', 20)->comment('user, platform_user, system');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action', 80);
            $table->string('subject_type', 80)->nullable();
            $table->string('subject_id')->nullable();
            $table->jsonb('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['tenant_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
        TenantSchema::appendOnly('audit_logs');
        DB::statement('ALTER TABLE audit_logs ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE audit_logs FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON audit_logs
            USING (app_tenant_visible(tenant_id))
            WITH CHECK (tenant_id IS NULL OR app_tenant_visible(tenant_id))
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('platform_users');
        Schema::dropIfExists('tenants');
        DB::statement('DROP FUNCTION IF EXISTS forbid_mutation()');
        DB::statement('DROP FUNCTION IF EXISTS app_tenant_visible(bigint)');
    }
};

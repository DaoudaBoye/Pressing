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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable()->comment('Format E.164');
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestampTz('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestampsTz();

            TenantSchema::referenceable($table);
        });
        // Identifiants de connexion uniques sur toute la plateforme.
        DB::statement('CREATE UNIQUE INDEX users_email_unique ON users (lower(email)) WHERE email IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX users_phone_unique ON users (phone) WHERE phone IS NOT NULL');
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_identifier_check CHECK (email IS NOT NULL OR phone IS NOT NULL)');
        TenantSchema::enableRowLevelSecurity('users');

        Schema::create('agency_user', function (Blueprint $table) {
            TenantSchema::tenantColumn($table);
            $table->unsignedBigInteger('agency_id');
            $table->unsignedBigInteger('user_id');
            $table->primary(['agency_id', 'user_id']);
            $table->index(['tenant_id', 'user_id']);

            TenantSchema::foreignTenantKey($table, 'agency_id', 'agencies', cascade: true);
            TenantSchema::foreignTenantKey($table, 'user_id', 'users', cascade: true);
        });
        TenantSchema::enableRowLevelSecurity('agency_user');

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestampTz('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('agency_user');
        Schema::dropIfExists('users');
    }
};

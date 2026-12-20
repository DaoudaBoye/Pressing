<?php

declare(strict_types=1);

use App\Core\Tenancy\Database\TenantSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->string('code', 10)->comment('Préfixe des numéros de commande');
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            TenantSchema::referenceable($table);
            $table->unique(['tenant_id', 'code']);
        });
        TenantSchema::enableRowLevelSecurity('agencies');
    }

    public function down(): void
    {
        Schema::dropIfExists('agencies');
    }
};

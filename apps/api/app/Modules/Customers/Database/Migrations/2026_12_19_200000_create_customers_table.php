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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->string('full_name');
            $table->string('phone')->comment('E.164, clé de recherche au comptoir');
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('type', 20)->default('individual');
            $table->boolean('sms_opt_in')->default(true);
            $table->boolean('whatsapp_opt_in')->default(false);
            $table->text('notes')->nullable();
            $table->timestampTz('archived_at')->nullable();
            $table->timestampsTz();

            TenantSchema::referenceable($table);
            $table->unique(['tenant_id', 'phone']);
        });

        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_type_check CHECK (type IN ('individual', 'business'))");
        // Recherche au comptoir : nom ou fragment de numéro, tolérante aux fautes de frappe.
        DB::statement("CREATE INDEX customers_search ON customers USING gin ((full_name || ' ' || phone) gin_trgm_ops)");
        TenantSchema::enableRowLevelSecurity('customers');
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};

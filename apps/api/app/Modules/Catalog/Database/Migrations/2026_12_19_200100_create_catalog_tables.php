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
        Schema::create('article_types', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            TenantSchema::referenceable($table);
        });
        DB::statement('CREATE UNIQUE INDEX article_types_name_unique ON article_types (tenant_id, lower(name))');
        TenantSchema::enableRowLevelSecurity('article_types');

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->unsignedInteger('default_turnaround_hours')->default(48)->comment('Délai de retrait proposé à la réception');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            TenantSchema::referenceable($table);
        });
        DB::statement('CREATE UNIQUE INDEX services_name_unique ON services (tenant_id, lower(name))');
        TenantSchema::enableRowLevelSecurity('services');

        Schema::create('service_options', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('pricing', 10)->comment('fixed : montant XOF ajouté ; percent : % du prix de l\'article');
            $table->unsignedBigInteger('amount');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            TenantSchema::referenceable($table);
        });
        DB::statement("ALTER TABLE service_options ADD CONSTRAINT service_options_pricing_check CHECK (pricing IN ('fixed', 'percent'))");
        DB::statement('CREATE UNIQUE INDEX service_options_name_unique ON service_options (tenant_id, lower(name))');
        TenantSchema::enableRowLevelSecurity('service_options');

        // Grille tarifaire en ajout seul : chaque changement de prix est une nouvelle ligne,
        // l'historique complet reste consultable. Prix courant = dernière ligne.
        Schema::create('price_list_items', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->unsignedBigInteger('article_type_id');
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('agency_id')->nullable()->comment('NULL = tarif par défaut de l\'entreprise');
            $table->unsignedBigInteger('price')->nullable()->comment('XOF. NULL : non proposé (défaut) ou retour au défaut (agence)');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            TenantSchema::foreignTenantKey($table, 'article_type_id', 'article_types');
            TenantSchema::foreignTenantKey($table, 'service_id', 'services');
            TenantSchema::foreignTenantKey($table, 'agency_id', 'agencies');
            TenantSchema::foreignTenantKey($table, 'created_by', 'users');
            $table->index(['tenant_id', 'article_type_id', 'service_id', 'agency_id', 'id'], 'price_list_items_lookup');
        });
        TenantSchema::enableRowLevelSecurity('price_list_items');
        TenantSchema::appendOnly('price_list_items');
    }

    public function down(): void
    {
        Schema::dropIfExists('price_list_items');
        Schema::dropIfExists('service_options');
        Schema::dropIfExists('services');
        Schema::dropIfExists('article_types');
    }
};

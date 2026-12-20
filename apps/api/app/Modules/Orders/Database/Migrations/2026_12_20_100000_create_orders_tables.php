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
        // Compteur de numéros de commande par agence (PLT-00001, PLT-00002…).
        Schema::create('order_sequences', function (Blueprint $table) {
            TenantSchema::tenantColumn($table);
            $table->unsignedBigInteger('agency_id');
            $table->unsignedBigInteger('last_number')->default(0);

            $table->primary(['tenant_id', 'agency_id']);
            TenantSchema::foreignTenantKey($table, 'agency_id', 'agencies');
        });
        TenantSchema::enableRowLevelSecurity('order_sequences');

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->string('number', 30);
            $table->unsignedBigInteger('agency_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('status', 20)->default('received');
            $table->unsignedBigInteger('subtotal')->comment('XOF, somme des lignes');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->string('discount_reason')->nullable();
            $table->unsignedBigInteger('total')->comment('XOF, subtotal - discount_amount');
            $table->timestampTz('promised_at')->comment('Date de retrait annoncée au client');
            $table->text('notes')->nullable();
            $table->string('tracking_token', 64)->unique()->comment('Jeton aléatoire du QR code de suivi client');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestampsTz();

            TenantSchema::referenceable($table);
            $table->unique(['tenant_id', 'number']);
            TenantSchema::foreignTenantKey($table, 'agency_id', 'agencies');
            TenantSchema::foreignTenantKey($table, 'customer_id', 'customers');
            TenantSchema::foreignTenantKey($table, 'created_by', 'users');
            TenantSchema::foreignTenantKey($table, 'cancelled_by', 'users');
            $table->index(['tenant_id', 'agency_id', 'id']);
            $table->index(['tenant_id', 'customer_id', 'id']);
            $table->index(['tenant_id', 'status', 'promised_at']);
        });
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('received', 'in_progress', 'ready', 'delivered', 'cancelled'))");
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_check CHECK (discount_amount <= subtotal AND total = subtotal - discount_amount)');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_cancel_check CHECK ((status = 'cancelled') = (cancelled_at IS NOT NULL))");
        TenantSchema::enableRowLevelSecurity('orders');

        // Lignes et options : figées à la réception (prix et libellés copiés), jamais modifiées.
        Schema::create('order_lines', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->unsignedBigInteger('order_id');
            $table->unsignedSmallInteger('position');
            $table->unsignedBigInteger('article_type_id');
            $table->unsignedBigInteger('service_id');
            $table->string('article_name');
            $table->string('service_name');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('unit_price')->comment('XOF, prix de la grille au moment de la réception');
            $table->unsignedBigInteger('options_amount')->default(0)->comment('XOF, suppléments par pièce');
            $table->unsignedBigInteger('line_total');
            $table->string('notes', 500)->nullable()->comment('Couleur, marque, taches, défauts constatés');
            $table->timestampTz('created_at')->useCurrent();

            TenantSchema::referenceable($table);
            TenantSchema::foreignTenantKey($table, 'order_id', 'orders');
            TenantSchema::foreignTenantKey($table, 'article_type_id', 'article_types');
            TenantSchema::foreignTenantKey($table, 'service_id', 'services');
            $table->index(['tenant_id', 'order_id']);
        });
        DB::statement('ALTER TABLE order_lines ADD CONSTRAINT order_lines_total_check CHECK (quantity > 0 AND line_total = (unit_price + options_amount) * quantity)');
        TenantSchema::enableRowLevelSecurity('order_lines');
        TenantSchema::appendOnly('order_lines');

        Schema::create('order_line_options', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->unsignedBigInteger('order_line_id');
            $table->unsignedBigInteger('service_option_id');
            $table->string('name');
            $table->string('pricing', 10);
            $table->unsignedBigInteger('rate')->comment('Montant XOF ou pourcentage, tel que configuré');
            $table->unsignedBigInteger('unit_surcharge')->comment('XOF par pièce');
            $table->timestampTz('created_at')->useCurrent();

            TenantSchema::foreignTenantKey($table, 'order_line_id', 'order_lines');
            TenantSchema::foreignTenantKey($table, 'service_option_id', 'service_options');
            $table->index(['tenant_id', 'order_line_id']);
        });
        TenantSchema::enableRowLevelSecurity('order_line_options');
        TenantSchema::appendOnly('order_line_options');

        // Une pièce = une étiquette : chaque vêtement est suivi individuellement.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            TenantSchema::tenantColumn($table);
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_line_id');
            $table->string('code', 40)->comment('Numéro d\'étiquette : numéro de commande + rang');
            $table->string('status', 20)->default('received');
            $table->timestampsTz();

            TenantSchema::referenceable($table);
            $table->unique(['tenant_id', 'code']);
            TenantSchema::foreignTenantKey($table, 'order_id', 'orders');
            TenantSchema::foreignTenantKey($table, 'order_line_id', 'order_lines');
            $table->index(['tenant_id', 'order_id']);
        });
        DB::statement("ALTER TABLE order_items ADD CONSTRAINT order_items_status_check CHECK (status IN ('received', 'in_progress', 'ready', 'delivered', 'cancelled'))");
        TenantSchema::enableRowLevelSecurity('order_items');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_line_options');
        Schema::dropIfExists('order_lines');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('order_sequences');
    }
};

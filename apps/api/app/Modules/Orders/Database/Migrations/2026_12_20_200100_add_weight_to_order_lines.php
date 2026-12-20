<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Linge au kilo : une ligne « kg » porte le poids pesé au comptoir et une seule étiquette (le sac).
 * Montant = prix au kilo × poids, arrondi au franc supérieur, plus les options.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Ajouter une colonne ne réécrit aucune ligne : le trigger d'ajout seul n'est pas concerné.
        Schema::table('order_lines', function (Blueprint $table) {
            $table->string('pricing_unit', 10)->default('piece');
            $table->unsignedInteger('weight_grams')->nullable()->comment('Poids pesé (lignes au kilo)');
        });

        DB::statement('ALTER TABLE order_lines DROP CONSTRAINT order_lines_total_check');
        DB::statement(<<<'SQL'
            ALTER TABLE order_lines ADD CONSTRAINT order_lines_total_check CHECK (
                quantity > 0 AND (
                    (pricing_unit = 'piece' AND weight_grams IS NULL
                        AND line_total = (unit_price + options_amount) * quantity)
                    OR (pricing_unit = 'kg' AND quantity = 1 AND weight_grams > 0
                        AND line_total = (unit_price * weight_grams + 999) / 1000 + options_amount)
                )
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE order_lines DROP CONSTRAINT order_lines_total_check');
        DB::statement('ALTER TABLE order_lines ADD CONSTRAINT order_lines_total_check CHECK (quantity > 0 AND line_total = (unit_price + options_amount) * quantity)');
        Schema::table('order_lines', function (Blueprint $table) {
            $table->dropColumn(['pricing_unit', 'weight_grams']);
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_types', function (Blueprint $table) {
            $table->string('pricing_unit', 10)->default('piece')->comment('piece : prix par pièce ; kg : prix au kilo');
        });
        DB::statement("ALTER TABLE article_types ADD CONSTRAINT article_types_pricing_unit_check CHECK (pricing_unit IN ('piece', 'kg'))");
    }

    public function down(): void
    {
        Schema::table('article_types', function (Blueprint $table) {
            $table->dropColumn('pricing_unit');
        });
    }
};

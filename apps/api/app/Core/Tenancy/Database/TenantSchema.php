<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

/**
 * Helpers de migration pour les tables métier multi-tenant.
 *
 * Chaque table métier :
 * - porte un tenant_id obligatoire et une contrainte UNIQUE (tenant_id, id),
 *   cible des clés étrangères composites des autres tables ;
 * - est protégée par une politique Row Level Security PostgreSQL (FORCE, y compris
 *   pour le propriétaire de la table).
 */
final class TenantSchema
{
    public static function tenantColumn(Blueprint $table): void
    {
        $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
    }

    /** UNIQUE (tenant_id, id), à appeler pour toute table référencée par une autre. */
    public static function referenceable(Blueprint $table): void
    {
        $table->unique(['tenant_id', 'id']);
    }

    /** Clé étrangère composite : la ligne référencée appartient forcément au même tenant. */
    public static function foreignTenantKey(Blueprint $table, string $column, string $on, bool $cascade = false): void
    {
        $foreign = $table->foreign(['tenant_id', $column])->references(['tenant_id', 'id'])->on($on);
        $cascade ? $foreign->cascadeOnDelete() : $foreign->restrictOnDelete();
    }

    public static function enableRowLevelSecurity(string $table): void
    {
        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        DB::statement(<<<SQL
            CREATE POLICY tenant_isolation ON {$table}
            USING (app_tenant_visible(tenant_id))
            WITH CHECK (app_tenant_visible(tenant_id))
        SQL);
    }

    /** Interdit UPDATE et DELETE : la table devient un journal en ajout seul. */
    public static function appendOnly(string $table): void
    {
        DB::statement(<<<SQL
            CREATE TRIGGER {$table}_append_only
            BEFORE UPDATE OR DELETE ON {$table}
            FOR EACH ROW EXECUTE FUNCTION forbid_mutation()
        SQL);
    }
}

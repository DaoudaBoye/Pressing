<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use Illuminate\Database\ConnectionInterface;
use LogicException;

/**
 * Tenant courant de la requête ou du job, déterminé uniquement côté serveur.
 *
 * Le contexte est aussi posé dans la session PostgreSQL (app.tenant_id) pour que la
 * Row Level Security filtre les lignes même si une requête oublie le scope Eloquent.
 */
final class TenantContext
{
    private ?Tenant $tenant = null;

    private int $bypassDepth = 0;

    public function __construct(private readonly ConnectionInterface $db) {}

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->syncDatabase();
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->bypassDepth = 0;
        $this->syncDatabase();
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function require(): Tenant
    {
        return $this->tenant ?? throw new LogicException('Aucun tenant dans le contexte courant.');
    }

    public function isBypassing(): bool
    {
        return $this->bypassDepth > 0;
    }

    /**
     * Exécute une opération qui doit voir toutes les entreprises : console SaaS,
     * recherche de l'utilisateur à la connexion, tâches système. Toujours explicite.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function bypass(callable $callback): mixed
    {
        $this->bypassDepth++;
        $this->syncDatabase();

        try {
            return $callback();
        } finally {
            $this->bypassDepth--;
            $this->syncDatabase();
        }
    }

    /**
     * Exécute une opération dans le contexte d'une entreprise donnée, puis restaure le contexte précédent.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAs(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $previousBypass = $this->bypassDepth;
        $this->tenant = $tenant;
        $this->bypassDepth = 0;
        $this->syncDatabase();

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
            $this->bypassDepth = $previousBypass;
            $this->syncDatabase();
        }
    }

    private function syncDatabase(): void
    {
        $this->db->select(
            "select set_config('app.tenant_id', ?, false), set_config('app.rls_bypass', ?, false)",
            [(string) ($this->tenant?->id ?? ''), $this->bypassDepth > 0 ? 'on' : 'off'],
        );
    }
}

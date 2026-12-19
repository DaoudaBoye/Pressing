"use client";

import { Building, Plus, Search } from "lucide-react";
import { useState } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog } from "@/components/ui/dialog";
import { Input, Select } from "@/components/ui/input";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";
import { CompanyStatusBadge } from "@/features/company/status";
import { formatDate } from "@/lib/format";
import { useDebouncedValue } from "@/lib/use-debounced-value";
import { useTenants, type Tenant, type TenantFilters } from "./api";
import { CreateTenantDialogContent } from "./create-tenant-dialog";
import { usePlatformSession } from "./platform-gate";
import { TenantSheetContent } from "./tenant-sheet";

const statusOptions: { value: TenantFilters["status"]; label: string }[] = [
  { value: "", label: "Tous les statuts" },
  { value: "trialing", label: "Essai gratuit" },
  { value: "active", label: "Actif" },
  { value: "past_due", label: "Paiement en retard" },
  { value: "read_only", label: "Lecture seule" },
  { value: "suspended", label: "Suspendu" },
  { value: "closed", label: "Fermé" },
];

export function TenantList() {
  const admin = usePlatformSession();
  const [filters, setFilters] = useState<TenantFilters>({ search: "", status: "" });
  const search = useDebouncedValue(filters.search);
  const tenants = useTenants({ ...filters, search });
  const [creating, setCreating] = useState(false);
  const [selectedId, setSelectedId] = useState<string | null>(null);

  const rows = tenants.data?.pages.flatMap((page) => page.data) ?? [];
  // La fiche suit les données du cache : elle reflète la dernière version après une action.
  const selected: Tenant | undefined = rows.find((tenant) => tenant.id === selectedId);

  return (
    <>
      <PageHeader
        title="Entreprises clientes"
        description="Pressings abonnés, essais et suspensions."
        actions={
          admin.can_manage_tenants && (
            <Button onClick={() => setCreating(true)}>
              <Plus aria-hidden /> Ouvrir une entreprise
            </Button>
          )
        }
      />
      <Card>
        <div className="border-border flex flex-wrap items-center gap-2 border-b px-5 py-3">
          <div className="relative min-w-48 flex-1">
            <Search
              className="text-ink-faint pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
              aria-hidden
            />
            <Input
              type="search"
              aria-label="Rechercher une entreprise"
              placeholder="Nom, e-mail ou téléphone"
              className="pl-9"
              value={filters.search}
              onChange={(event) => setFilters((current) => ({ ...current, search: event.target.value }))}
            />
          </div>
          <Select
            aria-label="Statut"
            className="w-auto"
            value={filters.status}
            onChange={(event) =>
              setFilters((current) => ({ ...current, status: event.target.value as TenantFilters["status"] }))
            }
          >
            {statusOptions.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </Select>
        </div>

        {tenants.isPending ? (
          <TableSkeleton />
        ) : tenants.error ? (
          <ErrorState error={tenants.error} onRetry={() => tenants.refetch()} />
        ) : rows.length === 0 ? (
          <EmptyState
            icon={Building}
            title={filters.search || filters.status ? "Aucune entreprise trouvée" : "Aucune entreprise cliente"}
            description={
              filters.search || filters.status
                ? "Modifiez les filtres."
                : "Ouvrez la première entreprise pour démarrer."
            }
          />
        ) : (
          <>
            <Table>
              <thead>
                <tr>
                  <Th>Entreprise</Th>
                  <Th>Statut</Th>
                  <Th className="text-right">Agences</Th>
                  <Th className="text-right">Employés</Th>
                  <Th>Fin d&apos;essai</Th>
                  <Th>Ouverte le</Th>
                </tr>
              </thead>
              <tbody>
                {rows.map((tenant) => (
                  <Tr key={tenant.id} className="cursor-pointer" onClick={() => setSelectedId(tenant.id)}>
                    <Td>
                      <button
                        type="button"
                        className="text-left font-medium hover:underline"
                        onClick={() => setSelectedId(tenant.id)}
                      >
                        {tenant.name}
                      </button>
                      <p className="text-ink-muted text-xs">
                        {[tenant.email, tenant.phone].filter(Boolean).join(" · ")}
                      </p>
                    </Td>
                    <Td>
                      <CompanyStatusBadge status={tenant.status} label={tenant.status_label} />
                    </Td>
                    <Td className="text-right tabular-nums">{tenant.agencies_count}</Td>
                    <Td className="text-right tabular-nums">{tenant.users_count}</Td>
                    <Td className="text-ink-muted text-xs">
                      {tenant.trial_ends_at ? formatDate(tenant.trial_ends_at) : "—"}
                    </Td>
                    <Td className="text-ink-muted text-xs">{formatDate(tenant.created_at)}</Td>
                  </Tr>
                ))}
              </tbody>
            </Table>
            {tenants.hasNextPage && (
              <div className="border-border flex justify-center border-t p-3">
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={() => tenants.fetchNextPage()}
                  disabled={tenants.isFetchingNextPage}
                >
                  {tenants.isFetchingNextPage ? "Chargement…" : "Afficher plus"}
                </Button>
              </div>
            )}
          </>
        )}
      </Card>

      <Dialog open={creating} onOpenChange={setCreating}>
        {creating && <CreateTenantDialogContent onDone={() => setCreating(false)} />}
      </Dialog>
      <Dialog open={!!selected} onOpenChange={(open) => !open && setSelectedId(null)}>
        {selected && <TenantSheetContent key={selected.id} tenant={selected} onClose={() => setSelectedId(null)} />}
      </Dialog>
    </>
  );
}

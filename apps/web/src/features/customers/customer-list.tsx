"use client";

import { Plus, Search, UsersRound } from "lucide-react";
import { useState } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog } from "@/components/ui/dialog";
import { Input, Select } from "@/components/ui/input";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";
import { useSession } from "@/features/auth/session";
import { formatDate, formatPhone } from "@/lib/format";
import { useDebouncedValue } from "@/lib/use-debounced-value";
import { useCustomers, type Customer } from "./api";
import { CustomerDialogContent } from "./customer-dialog";

export function CustomerList() {
  const { can, readOnly } = useSession();
  const canManage = can("customers.manage") && !readOnly;
  const [search, setSearch] = useState("");
  const [archived, setArchived] = useState(false);
  const debounced = useDebouncedValue(search);
  const customers = useCustomers(debounced, archived);
  const [editing, setEditing] = useState<Customer | "new" | null>(null);
  const rows = customers.data?.pages.flatMap((page) => page.data) ?? [];

  return (
    <>
      <PageHeader
        title="Clients"
        description="Retrouvez un client par son nom ou quelques chiffres de son numéro."
        actions={
          canManage && (
            <Button onClick={() => setEditing("new")}>
              <Plus aria-hidden /> Nouveau client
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
              autoFocus
              aria-label="Rechercher un client"
              placeholder="Nom ou numéro (ex. Diop, 77 12…)"
              className="pl-9"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
          </div>
          <Select
            aria-label="Clients affichés"
            className="w-auto"
            value={archived ? "archived" : "active"}
            onChange={(event) => setArchived(event.target.value === "archived")}
          >
            <option value="active">Clients actifs</option>
            <option value="archived">Clients archivés</option>
          </Select>
        </div>

        {customers.isPending ? (
          <TableSkeleton />
        ) : customers.error ? (
          <ErrorState error={customers.error} onRetry={() => customers.refetch()} />
        ) : rows.length === 0 ? (
          <EmptyState
            icon={UsersRound}
            title={search ? "Aucun client trouvé" : archived ? "Aucun client archivé" : "Aucun client pour l'instant"}
            description={
              search ? "Vérifiez l'orthographe ou cherchez par numéro." : "Les clients sont aussi créés à la réception."
            }
            action={
              canManage &&
              !archived && (
                <Button variant="secondary" size="sm" onClick={() => setEditing("new")}>
                  <Plus aria-hidden /> Ajouter un client
                </Button>
              )
            }
          />
        ) : (
          <>
            <Table>
              <thead>
                <tr>
                  <Th>Client</Th>
                  <Th>Téléphone</Th>
                  <Th>Type</Th>
                  <Th>Notifications</Th>
                  <Th>Client depuis</Th>
                </tr>
              </thead>
              <tbody>
                {rows.map((customer) => (
                  <Tr key={customer.id} className="cursor-pointer" onClick={() => setEditing(customer)}>
                    <Td>
                      <button
                        type="button"
                        className="text-left font-medium hover:underline"
                        onClick={() => setEditing(customer)}
                      >
                        {customer.full_name}
                      </button>
                      {customer.notes && <p className="text-ink-muted max-w-xs truncate text-xs">{customer.notes}</p>}
                    </Td>
                    <Td className="font-mono text-xs whitespace-nowrap">{formatPhone(customer.phone)}</Td>
                    <Td>
                      <Badge>{customer.type_label}</Badge>
                    </Td>
                    <Td className="text-ink-muted text-xs">
                      {[customer.sms_opt_in && "SMS", customer.whatsapp_opt_in && "WhatsApp"]
                        .filter(Boolean)
                        .join(", ") || "Aucune"}
                    </Td>
                    <Td className="text-ink-muted text-xs">
                      {customer.created_at ? formatDate(customer.created_at) : "—"}
                    </Td>
                  </Tr>
                ))}
              </tbody>
            </Table>
            {customers.hasNextPage && (
              <div className="border-border flex justify-center border-t p-3">
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={() => customers.fetchNextPage()}
                  disabled={customers.isFetchingNextPage}
                >
                  {customers.isFetchingNextPage ? "Chargement…" : "Afficher plus"}
                </Button>
              </div>
            )}
          </>
        )}
      </Card>

      <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
        {editing !== null && (
          <CustomerDialogContent
            key={editing === "new" ? "new" : editing.id}
            customer={editing === "new" ? undefined : editing}
            onDone={() => setEditing(null)}
          />
        )}
      </Dialog>
    </>
  );
}

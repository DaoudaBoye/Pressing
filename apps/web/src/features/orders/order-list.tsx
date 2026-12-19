"use client";

import { Plus, Receipt, Search } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Input, Select } from "@/components/ui/input";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";
import { useSession } from "@/features/auth/session";
import { formatDateTime, formatPhone, formatXOF } from "@/lib/format";
import { useDebouncedValue } from "@/lib/use-debounced-value";
import { useOrders, type OrderStatus } from "./api";
import { OrderStatusBadge, STATUS_LABELS } from "./order-status-badge";

export function OrderList() {
  const router = useRouter();
  const { can, readOnly, agencies } = useSession();
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState<OrderStatus | "">("");
  const orders = useOrders({ search: useDebouncedValue(search.trim()), status });
  const rows = orders.data?.pages.flatMap((page) => page.data) ?? [];
  const canCreate = can("orders.create") && !readOnly;

  return (
    <>
      <PageHeader
        title="Commandes"
        description="Retrouvez une commande par son numéro, le nom ou le numéro du client."
        actions={
          canCreate && (
            <Button asChild>
              <Link href="/reception">
                <Plus aria-hidden /> Nouvelle commande
              </Link>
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
              aria-label="Rechercher une commande"
              placeholder="N° de commande, nom ou téléphone"
              className="pl-9"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
          </div>
          <Select
            aria-label="Statut"
            className="w-auto"
            value={status}
            onChange={(event) => setStatus(event.target.value as OrderStatus | "")}
          >
            <option value="">Tous les statuts</option>
            {Object.entries(STATUS_LABELS).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </Select>
        </div>

        {orders.isPending ? (
          <TableSkeleton />
        ) : orders.error ? (
          <ErrorState error={orders.error} onRetry={() => orders.refetch()} />
        ) : rows.length === 0 ? (
          <EmptyState
            icon={Receipt}
            title={search || status ? "Aucune commande trouvée" : "Aucune commande pour l'instant"}
            description={
              search || status
                ? "Essayez un autre numéro ou un autre statut."
                : "Les commandes sont créées à la réception."
            }
            action={
              canCreate &&
              !search &&
              !status && (
                <Button variant="secondary" size="sm" asChild>
                  <Link href="/reception">
                    <Plus aria-hidden /> Prendre une commande
                  </Link>
                </Button>
              )
            }
          />
        ) : (
          <>
            <Table>
              <thead>
                <tr>
                  <Th>N°</Th>
                  <Th>Client</Th>
                  {agencies.length > 1 && <Th>Agence</Th>}
                  <Th className="text-right">Pièces</Th>
                  <Th className="text-right">Total</Th>
                  <Th>Retrait prévu</Th>
                  <Th>Statut</Th>
                </tr>
              </thead>
              <tbody>
                {rows.map((order) => (
                  <Tr key={order.id} className="cursor-pointer" onClick={() => router.push(`/orders/${order.id}`)}>
                    <Td className="font-mono text-xs font-semibold whitespace-nowrap">
                      <Link href={`/orders/${order.id}`} className="hover:underline">
                        {order.number}
                      </Link>
                    </Td>
                    <Td>
                      <p className="font-medium">{order.customer.full_name}</p>
                      <p className="text-ink-muted font-mono text-xs">{formatPhone(order.customer.phone)}</p>
                    </Td>
                    {agencies.length > 1 && <Td className="text-ink-muted text-xs">{order.agency.name}</Td>}
                    <Td className="text-right tabular-nums">{order.pieces}</Td>
                    <Td className="text-right font-medium whitespace-nowrap tabular-nums">{formatXOF(order.total)}</Td>
                    <Td className="text-ink-muted text-xs whitespace-nowrap">{formatDateTime(order.promised_at)}</Td>
                    <Td>
                      <OrderStatusBadge status={order.status} />
                    </Td>
                  </Tr>
                ))}
              </tbody>
            </Table>
            {orders.hasNextPage && (
              <div className="border-border flex justify-center border-t p-3">
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={() => orders.fetchNextPage()}
                  disabled={orders.isFetchingNextPage}
                >
                  {orders.isFetchingNextPage ? "Chargement…" : "Afficher plus"}
                </Button>
              </div>
            )}
          </>
        )}
      </Card>
    </>
  );
}

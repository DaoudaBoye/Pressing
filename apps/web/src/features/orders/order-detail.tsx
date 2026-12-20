"use client";

import { ArrowLeft, Ban, Printer } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Dialog } from "@/components/ui/dialog";
import { ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th } from "@/components/ui/table";
import { useSession } from "@/features/auth/session";
import { formatDateTime, formatPhone, formatXOF } from "@/lib/format";
import { useOrder } from "./api";
import { isByWeight, lineQuantity } from "./line-format";
import { CancelOrderDialogContent } from "./cancel-order-dialog";
import { OrderStatusBadge } from "./order-status-badge";

export function OrderDetail({ id }: { id: string }) {
  const order = useOrder(id);
  const { readOnly } = useSession();
  const [cancelling, setCancelling] = useState(false);

  if (order.isPending) return <TableSkeleton rows={6} />;
  if (order.error) return <ErrorState error={order.error} onRetry={() => order.refetch()} />;
  const o = order.data;

  return (
    <>
      <Link href="/orders" className="text-ink-muted hover:text-ink mb-3 inline-flex items-center gap-1 text-sm">
        <ArrowLeft className="size-4" aria-hidden /> Commandes
      </Link>
      <PageHeader
        title={`Commande ${o.number}`}
        description={`Déposée le ${formatDateTime(o.created_at)} à ${o.agency.name}${o.created_by ? `, par ${o.created_by}` : ""}.`}
        actions={
          <>
            {o.can.cancel && !readOnly && (
              <Button variant="secondary" onClick={() => setCancelling(true)}>
                <Ban aria-hidden /> Annuler
              </Button>
            )}
            {o.status !== "cancelled" && (
              <Button asChild>
                <Link href={`/orders/${o.id}/ticket`} target="_blank">
                  <Printer aria-hidden /> Ticket et étiquettes
                </Link>
              </Button>
            )}
          </>
        }
      />

      {o.status === "cancelled" && (
        <div
          role="status"
          className="border-danger/30 bg-danger-soft text-danger mb-6 rounded-lg border px-4 py-3 text-sm"
        >
          Annulée le {o.cancelled_at && formatDateTime(o.cancelled_at)}
          {o.cancelled_by && ` par ${o.cancelled_by}`} : {o.cancel_reason}
        </div>
      )}

      <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <Card>
          <CardHeader>
            <CardTitle>
              {o.pieces} pièce{o.pieces > 1 ? "s" : ""}
            </CardTitle>
            <OrderStatusBadge status={o.status} />
          </CardHeader>
          <Table>
            <thead>
              <tr>
                <Th>Article</Th>
                <Th>Étiquettes</Th>
                <Th className="text-right">Prix unitaire</Th>
                <Th className="text-right">Montant</Th>
              </tr>
            </thead>
            <tbody>
              {o.lines.map((line, index) => (
                <tr key={index} className="border-border border-b last:border-b-0">
                  <Td>
                    <p className="font-medium">
                      {lineQuantity(line)} {line.article_name}
                    </p>
                    <p className="text-ink-muted text-xs">
                      {line.service_name}
                      {line.options
                        .map((option) => ` · ${option.name} (+${formatXOF(option.unit_surcharge)})`)
                        .join("")}
                    </p>
                    {line.notes && <p className="text-ink-muted mt-0.5 text-xs italic">{line.notes}</p>}
                  </Td>
                  <Td>
                    <ul className="flex flex-wrap gap-1">
                      {line.items.map((item) => (
                        <li key={item.id} className="bg-subtle rounded px-1.5 py-0.5 font-mono text-[11px]">
                          {item.code}
                        </li>
                      ))}
                    </ul>
                  </Td>
                  <Td className="text-right whitespace-nowrap tabular-nums">
                    {isByWeight(line)
                      ? `${formatXOF(line.unit_price)}/kg`
                      : formatXOF(line.unit_price + line.options_amount)}
                  </Td>
                  <Td className="text-right font-medium whitespace-nowrap tabular-nums">
                    {formatXOF(line.line_total)}
                  </Td>
                </tr>
              ))}
            </tbody>
          </Table>
        </Card>

        <div className="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Client</CardTitle>
            </CardHeader>
            <CardContent className="space-y-1 text-sm">
              <p className="font-medium">{o.customer.full_name}</p>
              <p className="text-ink-muted font-mono text-xs">{formatPhone(o.customer.phone)}</p>
              {o.customer.notes && <p className="text-ink-muted text-xs">{o.customer.notes}</p>}
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>Montant</CardTitle>
            </CardHeader>
            <CardContent>
              <dl className="space-y-1.5 text-sm">
                <div className="flex justify-between">
                  <dt className="text-ink-muted">Sous-total</dt>
                  <dd className="tabular-nums">{formatXOF(o.subtotal)}</dd>
                </div>
                {o.discount_amount > 0 && (
                  <div className="flex justify-between gap-2">
                    <dt className="text-ink-muted">Remise{o.discount_reason && ` (${o.discount_reason})`}</dt>
                    <dd className="tabular-nums">−{formatXOF(o.discount_amount)}</dd>
                  </div>
                )}
                <div className="border-border flex justify-between border-t pt-2 text-base font-semibold">
                  <dt>Total</dt>
                  <dd className="tabular-nums">{formatXOF(o.total)}</dd>
                </div>
              </dl>
              <p className="text-ink-faint mt-3 text-xs">Les encaissements arrivent avec le module Caisse.</p>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>Retrait prévu</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
              <p className="font-medium">{formatDateTime(o.promised_at)}</p>
              {o.notes && <p className="text-ink-muted text-xs">{o.notes}</p>}
              <a
                href={o.tracking_path}
                target="_blank"
                rel="noreferrer"
                className="text-accent inline-block text-xs font-medium hover:underline"
              >
                Page de suivi du client
              </a>
            </CardContent>
          </Card>
        </div>
      </div>

      <Dialog open={cancelling} onOpenChange={setCancelling}>
        {cancelling && <CancelOrderDialogContent order={o} onDone={() => setCancelling(false)} />}
      </Dialog>
    </>
  );
}

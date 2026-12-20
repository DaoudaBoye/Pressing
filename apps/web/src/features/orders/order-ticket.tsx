"use client";

import { Printer } from "lucide-react";
import { useState } from "react";
import { QrCode } from "@/components/ui/qr-code";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/field";
import { ErrorState, TableSkeleton } from "@/components/ui/states";
import { useSession } from "@/features/auth/session";
import { formatDate, formatDateTime, formatPhone, formatXOF } from "@/lib/format";
import { cn } from "@/lib/utils";
import { useOrder, type Order } from "./api";
import { lineQuantity } from "./line-format";

/**
 * Impression au format ticket de caisse (80 mm) : le ticket du client, avec le QR code
 * de suivi, puis une étiquette par pièce, avec le QR code de son numéro.
 */
export function OrderTicket({ id }: { id: string }) {
  const order = useOrder(id);
  const [ticket, setTicket] = useState(true);
  const [tags, setTags] = useState(true);

  if (order.isPending) return <TableSkeleton rows={6} />;
  if (order.error) return <ErrorState error={order.error} onRetry={() => order.refetch()} />;

  return (
    <div className="bg-canvas min-h-screen print:bg-white">
      <style>{"@media print { @page { size: 80mm auto; margin: 3mm; } }"}</style>
      <div className="border-border bg-surface sticky top-0 z-10 flex flex-wrap items-center gap-4 border-b px-6 py-3 print:hidden">
        <p className="font-semibold">Impression · {order.data.number}</p>
        <Checkbox id="print-ticket" label="Ticket client" checked={ticket} onChange={() => setTicket(!ticket)} />
        <Checkbox id="print-tags" label="Étiquettes des pièces" checked={tags} onChange={() => setTags(!tags)} />
        <Button className="ml-auto" disabled={!ticket && !tags} onClick={() => window.print()}>
          <Printer aria-hidden /> Imprimer
        </Button>
      </div>
      <div className="mx-auto flex w-[76mm] flex-col gap-6 py-6 print:w-full print:gap-0 print:py-0">
        <CustomerTicket order={order.data} className={cn(!ticket && "hidden")} />
        {order.data.lines.flatMap((line) =>
          line.items.map((item) => (
            <PieceTag
              key={item.id}
              order={order.data}
              code={item.code}
              label={`${line.article_name} · ${line.service_name}`}
              className={cn(!tags && "hidden")}
            />
          )),
        )}
      </div>
    </div>
  );
}

const paper = "bg-white text-black shadow-sm print:shadow-none font-sans";

function CustomerTicket({ order, className }: { order: Order; className?: string }) {
  const { company } = useSession();
  const trackingUrl =
    typeof window === "undefined" ? order.tracking_path : `${window.location.origin}${order.tracking_path}`;

  return (
    <section aria-label="Ticket client" className={cn(paper, "space-y-3 p-4 text-[12px] leading-snug", className)}>
      <header className="text-center">
        <p className="text-[15px] font-bold">{company.name}</p>
        <p>{order.agency.name}</p>
        {order.agency.address && <p>{order.agency.address}</p>}
        {order.agency.phone && <p>Tél. {formatPhone(order.agency.phone)}</p>}
      </header>
      <div className="border-y border-dashed border-black py-2 text-center">
        <p className="text-[11px] tracking-widest uppercase">Ticket de dépôt</p>
        <p className="font-mono text-[22px] font-bold">{order.number}</p>
      </div>
      <dl className="grid grid-cols-[auto_1fr] gap-x-3">
        <dt>Client</dt>
        <dd className="text-right font-semibold">{order.customer.full_name}</dd>
        <dt>Téléphone</dt>
        <dd className="text-right">{formatPhone(order.customer.phone)}</dd>
        <dt>Déposé le</dt>
        <dd className="text-right">{formatDateTime(order.created_at)}</dd>
        <dt className="font-semibold">Retrait prévu</dt>
        <dd className="text-right font-semibold">{formatDateTime(order.promised_at)}</dd>
      </dl>
      <table className="w-full border-t border-dashed border-black">
        <tbody>
          {order.lines.map((line, index) => (
            <tr key={index} className="align-top">
              <td className="py-1 pr-2">
                {lineQuantity(line)} {line.article_name}
                <span className="block text-[11px]">
                  {line.service_name}
                  {line.options.map((option) => ` + ${option.name}`).join("")}
                </span>
              </td>
              <td className="py-1 text-right whitespace-nowrap">{formatXOF(line.line_total)}</td>
            </tr>
          ))}
        </tbody>
      </table>
      <dl className="border-t border-dashed border-black pt-2">
        {order.discount_amount > 0 && (
          <>
            <div className="flex justify-between">
              <dt>Sous-total</dt>
              <dd>{formatXOF(order.subtotal)}</dd>
            </div>
            <div className="flex justify-between">
              <dt>Remise</dt>
              <dd>−{formatXOF(order.discount_amount)}</dd>
            </div>
          </>
        )}
        <div className="flex justify-between text-[15px] font-bold">
          <dt>
            Total ({order.pieces} pièce{order.pieces > 1 ? "s" : ""})
          </dt>
          <dd>{formatXOF(order.total)}</dd>
        </div>
      </dl>
      <div className="flex items-center gap-3 border-t border-dashed border-black pt-3">
        <QrCode value={trackingUrl} label="QR code de suivi de la commande" className="size-24 shrink-0" />
        <p className="text-[11px]">
          Scannez ce code pour suivre votre commande. Présentez ce ticket au retrait de vos vêtements.
        </p>
      </div>
    </section>
  );
}

function PieceTag({
  order,
  code,
  label,
  className,
}: {
  order: Order;
  code: string;
  label: string;
  className?: string;
}) {
  return (
    <section
      aria-label={`Étiquette ${code}`}
      className={cn(
        paper,
        "flex break-inside-avoid items-center gap-3 p-3 text-[11px] print:break-before-page",
        className,
      )}
    >
      <QrCode value={code} label={`QR code de la pièce ${code}`} className="size-20 shrink-0" />
      <div className="min-w-0 space-y-0.5">
        <p className="font-mono text-[16px] font-bold">{code}</p>
        <p className="truncate font-semibold">{label}</p>
        <p className="truncate">{order.customer.full_name}</p>
        <p>Retrait : {formatDate(order.promised_at)}</p>
      </div>
    </section>
  );
}

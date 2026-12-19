"use client";

import { useParams } from "next/navigation";
import { Suspense } from "react";
import { TableSkeleton } from "@/components/ui/states";
import { OrderDetail } from "./order-detail";
import { OrderTicket } from "./order-ticket";
import { TrackingView } from "./tracking-view";

/**
 * Pages à segment dynamique : l'identifiant est lu dans le navigateur, sous Suspense
 * (l'enveloppe de la page reste prérendue).
 */
function WithParams<K extends string>({ render }: { render: (params: Record<K, string>) => React.ReactNode }) {
  return <Suspense fallback={<TableSkeleton rows={4} />}>{<ParamsReader render={render} />}</Suspense>;
}

function ParamsReader<K extends string>({ render }: { render: (params: Record<K, string>) => React.ReactNode }) {
  return <>{render(useParams<Record<K, string>>())}</>;
}

export function OrderDetailRoute() {
  return <WithParams<"id"> render={({ id }) => <OrderDetail key={id} id={id} />} />;
}

export function OrderTicketRoute() {
  return <WithParams<"id"> render={({ id }) => <OrderTicket id={id} />} />;
}

export function TrackingRoute() {
  return <WithParams<"token"> render={({ token }) => <TrackingView token={token} />} />;
}

"use client";

import { keepPreviousData, useInfiniteQuery, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import { toQuery, type CursorPage, type Schema } from "@/lib/api/types";
import type { paths } from "@/lib/api/schema";

export type Order = Schema<"OrderResource">;
export type OrderSummary = Schema<"OrderSummaryResource">;
export type OrderStatus = Schema<"OrderStatus">;
export type Tracking = Schema<"TrackingResource">;
export type QuoteInput = Schema<"QuoteOrderRequest">;
export type CreateOrderInput = Schema<"CreateOrderRequest">;
export type Quote = paths["/orders/quote"]["post"]["responses"]["200"]["content"]["application/json"]["data"];

export const ordersKey = ["orders"] as const;

export function useOrders(filters: { search: string; status: OrderStatus | "" }) {
  return useInfiniteQuery({
    queryKey: [...ordersKey, "list", filters],
    queryFn: ({ pageParam }) =>
      apiFetch<CursorPage<OrderSummary>>(
        `/orders${toQuery({ search: filters.search, status: filters.status, cursor: pageParam })}`,
      ),
    initialPageParam: null as string | null,
    getNextPageParam: (page) => page.meta.next_cursor,
  });
}

export function useOrder(id: string) {
  return useQuery({
    queryKey: [...ordersKey, "detail", id],
    queryFn: async () => (await apiFetch<{ data: Order }>(`/orders/${id}`)).data,
  });
}

/** Prix calculé par l'API (seule source de vérité), recalculé à chaque changement du panier. */
export function useQuote(input: QuoteInput | null) {
  return useQuery({
    queryKey: [...ordersKey, "quote", input],
    queryFn: async () =>
      (await apiFetch<{ data: Quote }>("/orders/quote", { method: "POST", body: JSON.stringify(input) })).data,
    enabled: input !== null,
    placeholderData: keepPreviousData,
    retry: false,
  });
}

export function useCreateOrder() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async (input: CreateOrderInput) =>
      (await apiFetch<{ data: Order }>("/orders", { method: "POST", body: JSON.stringify(input) })).data,
    onSuccess: (order) => {
      client.setQueryData([...ordersKey, "detail", order.id], order);
      return client.invalidateQueries({ queryKey: [...ordersKey, "list"] });
    },
  });
}

export function useCancelOrder(id: string) {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async (reason: string) =>
      (
        await apiFetch<{ data: Order }>(`/orders/${id}/cancel`, {
          method: "POST",
          body: JSON.stringify({ reason }),
        })
      ).data,
    onSuccess: (order) => {
      client.setQueryData([...ordersKey, "detail", order.id], order);
      return client.invalidateQueries({ queryKey: [...ordersKey, "list"] });
    },
  });
}

/** Suivi public (sans connexion), depuis le QR code du ticket. */
export function useTracking(token: string) {
  return useQuery({
    queryKey: ["tracking", token],
    queryFn: async () => (await apiFetch<{ data: Tracking }>(`/track/${token}`)).data,
    retry: false,
    refetchInterval: 60_000,
  });
}

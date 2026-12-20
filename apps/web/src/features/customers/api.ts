"use client";

import { useInfiniteQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import { toQuery, type CursorPage, type Schema } from "@/lib/api/types";

export type Customer = Schema<"CustomerResource">;
export type CustomerType = Schema<"CustomerType">;
export type SaveCustomerInput = Schema<"SaveCustomerRequest">;

export const customersKey = ["customers"] as const;

export function useCustomers(search: string, archived: boolean) {
  return useInfiniteQuery({
    queryKey: [...customersKey, { search, archived }],
    queryFn: ({ pageParam }) =>
      apiFetch<CursorPage<Customer>>(
        `/customers${toQuery({ search, archived: archived ? 1 : null, cursor: pageParam })}`,
      ),
    initialPageParam: null as string | null,
    getNextPageParam: (page) => page.meta.next_cursor,
  });
}

export function useSaveCustomer() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: SaveCustomerInput }) =>
      (
        await apiFetch<{ data: Customer }>(id ? `/customers/${id}` : "/customers", {
          method: id ? "PATCH" : "POST",
          body: JSON.stringify(input),
        })
      ).data,
    onSuccess: () => client.invalidateQueries({ queryKey: customersKey }),
  });
}

export function useSetCustomerArchived() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, archived }: { id: string; archived: boolean }) =>
      (await apiFetch<{ data: Customer }>(`/customers/${id}/${archived ? "archive" : "restore"}`, { method: "POST" }))
        .data,
    onSuccess: () => client.invalidateQueries({ queryKey: customersKey }),
  });
}

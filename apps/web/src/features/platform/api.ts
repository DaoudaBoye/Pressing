"use client";

import { useInfiniteQuery, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import { toQuery, type CursorPage, type Schema } from "@/lib/api/types";

export type PlatformUser = Schema<"PlatformUserResource">;
export type Tenant = Schema<"TenantResource">;
export type CreateTenantInput = Schema<"CreateTenantRequest">;
export type UpdateTenantInput = Schema<"UpdateTenantRequest">;
export type TenantFilters = { search: string; status: "" | Tenant["status"] };

export const platformMeKey = ["platform", "me"] as const;
const tenantsKey = ["platform", "tenants"] as const;

export function usePlatformMe() {
  return useQuery({ queryKey: platformMeKey, queryFn: () => apiFetch<PlatformUser>("/platform/auth/me") });
}

export function usePlatformLogin() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (input: Schema<"LoginRequest">) =>
      apiFetch<void>("/platform/auth/login", { method: "POST", body: JSON.stringify(input) }),
    onSuccess: () => client.invalidateQueries({ queryKey: platformMeKey }),
  });
}

export function usePlatformLogout() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: () => apiFetch<void>("/platform/auth/logout", { method: "POST" }),
    onSettled: () => client.clear(),
  });
}

export function useTenants(filters: TenantFilters) {
  return useInfiniteQuery({
    queryKey: [...tenantsKey, filters],
    queryFn: ({ pageParam }) =>
      apiFetch<CursorPage<Tenant>>(`/platform/tenants${toQuery({ ...filters, cursor: pageParam })}`),
    initialPageParam: null as string | null,
    getNextPageParam: (page) => page.meta.next_cursor,
  });
}

function useTenantMutation<TInput>(request: (input: TInput) => Promise<{ data: Tenant }>) {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async (input: TInput) => (await request(input)).data,
    onSuccess: () => client.invalidateQueries({ queryKey: tenantsKey }),
  });
}

export const useCreateTenant = () =>
  useTenantMutation((input: CreateTenantInput) =>
    apiFetch("/platform/tenants", { method: "POST", body: JSON.stringify(input) }),
  );

export const useUpdateTenant = () =>
  useTenantMutation(({ id, input }: { id: string; input: UpdateTenantInput }) =>
    apiFetch(`/platform/tenants/${id}`, { method: "PATCH", body: JSON.stringify(input) }),
  );

export const useSuspendTenant = () =>
  useTenantMutation(({ id, reason }: { id: string; reason: string }) =>
    apiFetch(`/platform/tenants/${id}/suspend`, { method: "POST", body: JSON.stringify({ reason }) }),
  );

export const useReactivateTenant = () =>
  useTenantMutation((id: string) => apiFetch(`/platform/tenants/${id}/reactivate`, { method: "POST" }));

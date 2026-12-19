"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { meKey } from "@/features/auth/api";
import { apiFetch } from "@/lib/api/client";
import type { Collection, Schema } from "@/lib/api/types";

export type Role = Schema<"RoleResource">;
export type PermissionInfo = Schema<"PermissionResource">;
export type SaveRoleInput = Schema<"SaveRoleRequest">;

export const rolesKey = ["roles"] as const;

export function useRoles(enabled = true) {
  return useQuery({
    queryKey: rolesKey,
    queryFn: async () => (await apiFetch<Collection<Role>>("/roles")).data,
    enabled,
  });
}

export function usePermissionCatalog() {
  return useQuery({
    queryKey: ["permissions"],
    queryFn: async () => (await apiFetch<Collection<PermissionInfo>>("/permissions")).data,
    staleTime: Infinity,
  });
}

export function useSaveRole() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: SaveRoleInput }) =>
      (
        await apiFetch<{ data: Role }>(id ? `/roles/${id}` : "/roles", {
          method: id ? "PATCH" : "POST",
          body: JSON.stringify(input),
        })
      ).data,
    onSuccess: () => {
      client.invalidateQueries({ queryKey: rolesKey });
      client.invalidateQueries({ queryKey: meKey });
    },
  });
}

export function useDeleteRole() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => apiFetch<void>(`/roles/${id}`, { method: "DELETE" }),
    onSuccess: () => client.invalidateQueries({ queryKey: rolesKey }),
  });
}

/** Regroupe le catalogue par groupe d'affichage, dans l'ordre reçu de l'API. */
export function groupPermissions(catalog: PermissionInfo[]): [string, PermissionInfo[]][] {
  const groups = new Map<string, PermissionInfo[]>();
  for (const permission of catalog) {
    groups.set(permission.group, [...(groups.get(permission.group) ?? []), permission]);
  }
  return [...groups.entries()];
}

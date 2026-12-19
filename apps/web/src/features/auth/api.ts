"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import type { Schema } from "@/lib/api/types";

export type Me = Schema<"MeResource">;
export type LoginInput = Schema<"LoginRequest">;
export type ChangePasswordInput = Schema<"ChangePasswordRequest">;

export const meKey = ["auth", "me"] as const;

export function useMe() {
  return useQuery({ queryKey: meKey, queryFn: () => apiFetch<Me>("/auth/me"), staleTime: 60_000 });
}

export function useLogin() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: (input: LoginInput) => apiFetch<void>("/auth/login", { method: "POST", body: JSON.stringify(input) }),
    onSuccess: () => client.invalidateQueries({ queryKey: meKey }),
  });
}

export function useLogout() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: () => apiFetch<void>("/auth/logout", { method: "POST" }),
    // Après déconnexion, aucune donnée de l'entreprise ne doit rester en cache.
    onSettled: () => client.clear(),
  });
}

export function useChangePassword() {
  return useMutation({
    mutationFn: (input: ChangePasswordInput) =>
      apiFetch<void>("/auth/password", { method: "PUT", body: JSON.stringify(input) }),
  });
}

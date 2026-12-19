"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { meKey } from "@/features/auth/api";
import { apiFetch } from "@/lib/api/client";
import type { Collection, Schema } from "@/lib/api/types";

export type Agency = Schema<"AgencyResource">;
export type SaveAgencyInput = Schema<"SaveAgencyRequest">;

export const agenciesKey = ["agencies"] as const;

/** Agences visibles par l'employé (toutes, ou seulement les siennes). */
export function useAgencies() {
  return useQuery({
    queryKey: agenciesKey,
    queryFn: async () => (await apiFetch<Collection<Agency>>("/agencies")).data,
  });
}

export function useSaveAgency() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: SaveAgencyInput }) =>
      (
        await apiFetch<{ data: Agency }>(id ? `/agencies/${id}` : "/agencies", {
          method: id ? "PATCH" : "POST",
          body: JSON.stringify(input),
        })
      ).data,
    onSuccess: () => {
      client.invalidateQueries({ queryKey: agenciesKey });
      client.invalidateQueries({ queryKey: meKey });
    },
  });
}

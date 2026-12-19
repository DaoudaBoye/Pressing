"use client";

import { useQuery } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import type { components } from "@/lib/api/schema";

/** Type généré depuis la spec OpenAPI de l'API. */
export type Health = components["schemas"]["HealthResource"];

/** Interroge /api/v1/health toutes les 30 secondes. */
export function useHealth() {
  return useQuery({
    queryKey: ["system", "health"],
    queryFn: () => apiFetch<Health>("/health", { acceptStatuses: [503] }),
    refetchInterval: 30_000,
  });
}

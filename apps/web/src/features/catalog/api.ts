"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import { toQuery, type Collection, type Schema } from "@/lib/api/types";

export type ArticleType = Schema<"ArticleTypeResource">;
export type Service = Schema<"ServiceResource">;
export type ServiceOption = Schema<"ServiceOptionResource">;
export type PriceEntry = Schema<"PriceEntryResource">;
export type PriceHistory = Schema<"PriceHistoryResource">;
export type SetPricesInput = Schema<"SetPricesRequest">;

const catalogKey = ["catalog"] as const;

type Entity = "article-types" | "services" | "service-options";

function useCatalogList<T>(path: Entity) {
  return useQuery({
    queryKey: [...catalogKey, path],
    queryFn: async () => (await apiFetch<Collection<T>>(`/${path}`)).data,
  });
}

export const useArticleTypes = () => useCatalogList<ArticleType>("article-types");
export const useServices = () => useCatalogList<Service>("services");
export const useServiceOptions = () => useCatalogList<ServiceOption>("service-options");

/** Création / modification d'un élément du catalogue (jamais de suppression : on désactive). */
export function useSaveCatalogEntry<TInput>(path: Entity) {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: TInput }) =>
      (
        await apiFetch<{ data: unknown }>(id ? `/${path}/${id}` : `/${path}`, {
          method: id ? "PATCH" : "POST",
          body: JSON.stringify(input),
        })
      ).data,
    onSuccess: () => client.invalidateQueries({ queryKey: catalogKey }),
  });
}

export function useImportStarterCatalog() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: () => apiFetch<void>("/catalog/starter", { method: "POST" }),
    onSuccess: () => client.invalidateQueries({ queryKey: catalogKey }),
  });
}

export function usePriceList(agencyId: string | null) {
  return useQuery({
    queryKey: [...catalogKey, "price-list", agencyId],
    queryFn: async () => (await apiFetch<Collection<PriceEntry>>(`/price-list${toQuery({ agency: agencyId })}`)).data,
  });
}

export function useSetPrices() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async (input: SetPricesInput) =>
      (await apiFetch<Collection<PriceEntry>>("/price-list", { method: "PUT", body: JSON.stringify(input) })).data,
    onSuccess: () => client.invalidateQueries({ queryKey: [...catalogKey, "price-list"] }),
  });
}

export function usePriceHistory(articleTypeId: string, serviceId: string) {
  return useQuery({
    queryKey: [...catalogKey, "price-history", articleTypeId, serviceId],
    queryFn: async () =>
      (
        await apiFetch<Collection<PriceHistory>>(
          `/article-types/${articleTypeId}/price-history${toQuery({ service: serviceId })}`,
        )
      ).data,
  });
}

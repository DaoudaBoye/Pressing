"use client";

import { useMemo } from "react";
import {
  useArticleTypes,
  usePriceList,
  useServiceOptions,
  useServices,
  type ArticleType,
  type Service,
  type ServiceOption,
} from "@/features/catalog/api";

export type PricedService = { service: Service; price: number };
export type ReceptionArticle = { article: ArticleType; services: PricedService[] };

/**
 * Catalogue proposable dans une agence : articles et prestations actifs ayant un prix.
 * Les prix servent à l'affichage ; le montant de la commande est toujours calculé par l'API.
 */
export function useReceptionCatalog(agencyId: string | null) {
  const articles = useArticleTypes();
  const services = useServices();
  const options = useServiceOptions();
  const prices = usePriceList(agencyId);

  const data = useMemo(() => {
    if (!articles.data || !services.data || !options.data || !prices.data) return null;
    const price = new Map(prices.data.map((entry) => [`${entry.article_type_id}:${entry.service_id}`, entry.price]));
    const activeServices = services.data.filter((service) => service.is_active);

    const offered: ReceptionArticle[] = articles.data
      .filter((article) => article.is_active)
      .map((article) => ({
        article,
        services: activeServices.flatMap((service) => {
          const amount = price.get(`${article.id}:${service.id}`);
          return amount == null ? [] : [{ service, price: amount }];
        }),
      }))
      .filter((entry) => entry.services.length > 0);

    return {
      articles: offered,
      byId: new Map(offered.map((entry) => [entry.article.id, entry])),
      options: options.data.filter((option): option is ServiceOption => option.is_active),
    };
  }, [articles.data, services.data, options.data, prices.data]);

  const queries = [articles, services, options, prices];
  return {
    data,
    isPending: queries.some((query) => query.isPending),
    error: queries.find((query) => query.error)?.error ?? null,
    refetch: () => queries.forEach((query) => query.refetch()),
  };
}

"use client";

import { TabNav } from "@/components/layout/tab-nav";

export const catalogTabs = [
  { label: "Tarifs", href: "/catalog/prices" },
  { label: "Articles", href: "/catalog/articles" },
  { label: "Prestations", href: "/catalog/services" },
  { label: "Options", href: "/catalog/options" },
];

export function CatalogNav() {
  return <TabNav label="Catalogue" tabs={catalogTabs} />;
}

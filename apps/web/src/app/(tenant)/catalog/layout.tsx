import type { ReactNode } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { RequirePermission } from "@/features/auth/require-permission";
import { CatalogNav } from "@/features/catalog/catalog-nav";

export default function CatalogLayout({ children }: Readonly<{ children: ReactNode }>) {
  return (
    <>
      <PageHeader
        title="Catalogue et tarifs"
        description="Articles, prestations et prix appliqués à la réception, par entreprise ou par agence."
      />
      <CatalogNav />
      <RequirePermission anyOf={["catalog.view", "catalog.manage"]}>{children}</RequirePermission>
    </>
  );
}

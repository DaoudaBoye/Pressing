"use client";

import { Clock, Shirt, Zap } from "lucide-react";
import { useState } from "react";
import { Dialog } from "@/components/ui/dialog";
import { useSession } from "@/features/auth/session";
import { formatXOF } from "@/lib/format";
import {
  useArticleTypes,
  useServiceOptions,
  useServices,
  type ArticleType,
  type Service,
  type ServiceOption,
} from "./api";
import { ArticleDialogContent, OptionDialogContent, ServiceDialogContent } from "./catalog-dialogs";
import { CatalogEntryTable } from "./catalog-entry-table";
import { StarterCatalogButton } from "./starter-catalog-button";

function useCanManageCatalog() {
  const { can, readOnly } = useSession();
  return can("catalog.manage") && !readOnly;
}

export function formatTurnaround(hours: number): string {
  if (hours % 24 === 0) return `${hours / 24} jour${hours > 24 ? "s" : ""}`;
  return `${hours} h`;
}

export function ArticleList() {
  const canManage = useCanManageCatalog();
  const articles = useArticleTypes();
  const [editing, setEditing] = useState<ArticleType | "new" | null>(null);
  const categories = [...new Set((articles.data ?? []).map((a) => a.category).filter((c): c is string => !!c))];

  return (
    <>
      <CatalogEntryTable
        query={articles}
        icon={Shirt}
        emptyTitle="Aucun article"
        emptyDescription="Ajoutez les types de vêtements et de linge que vous traitez."
        addLabel="Nouvel article"
        canManage={canManage}
        onAdd={() => setEditing("new")}
        onEdit={setEditing}
        extraEmptyAction={canManage && <StarterCatalogButton />}
        columns={[
          { header: "Catégorie", cell: (a) => a.category ?? "—", className: "text-ink-muted" },
          { header: "Facturation", cell: (a) => a.pricing_unit_label, className: "text-ink-muted" },
        ]}
      />
      <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
        {editing !== null && (
          <ArticleDialogContent
            key={editing === "new" ? "new" : editing.id}
            article={editing === "new" ? undefined : editing}
            categories={categories}
            onDone={() => setEditing(null)}
          />
        )}
      </Dialog>
    </>
  );
}

export function ServiceList() {
  const canManage = useCanManageCatalog();
  const services = useServices();
  const [editing, setEditing] = useState<Service | "new" | null>(null);

  return (
    <>
      <CatalogEntryTable
        query={services}
        icon={Clock}
        emptyTitle="Aucune prestation"
        emptyDescription="Lavage et repassage, nettoyage à sec, repassage seul…"
        addLabel="Nouvelle prestation"
        canManage={canManage}
        onAdd={() => setEditing("new")}
        onEdit={setEditing}
        extraEmptyAction={canManage && <StarterCatalogButton />}
        columns={[
          {
            header: "Délai proposé",
            cell: (s) => formatTurnaround(s.default_turnaround_hours),
            className: "text-ink-muted",
          },
        ]}
      />
      <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
        {editing !== null && (
          <ServiceDialogContent
            key={editing === "new" ? "new" : editing.id}
            service={editing === "new" ? undefined : editing}
            onDone={() => setEditing(null)}
          />
        )}
      </Dialog>
    </>
  );
}

export function OptionList() {
  const canManage = useCanManageCatalog();
  const options = useServiceOptions();
  const [editing, setEditing] = useState<ServiceOption | "new" | null>(null);

  return (
    <>
      <CatalogEntryTable
        query={options}
        icon={Zap}
        emptyTitle="Aucune option"
        emptyDescription="Ex. Express (+50 %), Détachage (+1 000 FCFA)."
        addLabel="Nouvelle option"
        canManage={canManage}
        onAdd={() => setEditing("new")}
        onEdit={setEditing}
        columns={[
          {
            header: "Supplément",
            cell: (o) => (o.pricing === "percent" ? `+${o.amount} %` : `+${formatXOF(o.amount)}`),
            className: "tabular-nums",
          },
        ]}
      />
      <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
        {editing !== null && (
          <OptionDialogContent
            key={editing === "new" ? "new" : editing.id}
            option={editing === "new" ? undefined : editing}
            onDone={() => setEditing(null)}
          />
        )}
      </Dialog>
    </>
  );
}

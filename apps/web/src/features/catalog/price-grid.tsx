"use client";

import { History, Tags } from "lucide-react";
import { Fragment, useMemo, useState } from "react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog } from "@/components/ui/dialog";
import { Select } from "@/components/ui/input";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { useAgencies } from "@/features/agencies/api";
import { useSession } from "@/features/auth/session";
import { applyServerErrors } from "@/lib/forms";
import { cn } from "@/lib/utils";
import { useArticleTypes, usePriceList, useServices, useSetPrices, type ArticleType, type PriceEntry } from "./api";
import { PriceHistoryDialogContent } from "./price-history-dialog";
import { StarterCatalogButton } from "./starter-catalog-button";

const key = (articleId: string, serviceId: string) => `${articleId}:${serviceId}`;
const digits = (value: string) => value.replace(/\D/g, "");
const group = new Intl.NumberFormat("fr-SN", { maximumFractionDigits: 0 });

export function PriceGrid() {
  const { can, readOnly } = useSession();
  const canManage = can("catalog.manage") && !readOnly;
  const agencies = useAgencies();
  const [agencyId, setAgencyId] = useState<string | null>(null);

  return (
    <div className="space-y-4">
      {agencies.data && agencies.data.length > 0 && (
        <div className="flex flex-wrap items-center gap-3">
          <Select
            aria-label="Tarifs affichés"
            className="w-auto"
            value={agencyId ?? ""}
            onChange={(event) => setAgencyId(event.target.value || null)}
          >
            <option value="">Tarifs de l&apos;entreprise</option>
            {agencies.data.map((agency) => (
              <option key={agency.id} value={agency.id}>
                Tarifs propres à {agency.name}
              </option>
            ))}
          </Select>
          <p className="text-ink-muted text-sm">
            {agencyId
              ? "Laissez une case vide pour appliquer le tarif de l'entreprise (affiché en gris)."
              : "Laissez une case vide si la prestation n'est pas proposée pour cet article."}
          </p>
        </div>
      )}
      <PriceMatrix key={agencyId ?? "company"} agencyId={agencyId} canManage={canManage} />
    </div>
  );
}

function PriceMatrix({ agencyId, canManage }: { agencyId: string | null; canManage: boolean }) {
  const articles = useArticleTypes();
  const services = useServices();
  const prices = usePriceList(agencyId);
  const setPrices = useSetPrices();
  const [drafts, setDrafts] = useState<Record<string, string>>({});
  const [historyFor, setHistoryFor] = useState<ArticleType | null>(null);

  const byKey = useMemo(
    () => new Map((prices.data ?? []).map((entry) => [key(entry.article_type_id, entry.service_id), entry])),
    [prices.data],
  );
  const activeArticles = (articles.data ?? []).filter((a) => a.is_active);
  const activeServices = (services.data ?? []).filter((s) => s.is_active);

  /** Valeur enregistrée pour le niveau affiché (entreprise ou agence). */
  const saved = (entry: PriceEntry | undefined) => (agencyId ? entry?.agency_price : entry?.default_price) ?? null;

  const changes = Object.entries(drafts).flatMap(([cell, value]) => {
    const [articleId, serviceId] = cell.split(":");
    const price = value === "" ? null : Number(value);
    return price === saved(byKey.get(cell)) ? [] : [{ article_type_id: articleId, service_id: serviceId, price }];
  });

  const save = async () => {
    try {
      await setPrices.mutateAsync({ agency_id: agencyId, prices: changes });
      setDrafts({});
      toast.success(`${changes.length} prix enregistré${changes.length > 1 ? "s" : ""}.`);
    } catch (error) {
      applyServerErrors(error, () => {}, []);
    }
  };

  if (articles.isPending || services.isPending || prices.isPending) return <TableSkeleton rows={6} />;
  const error = articles.error ?? services.error ?? prices.error;
  if (error)
    return <ErrorState error={error} onRetry={() => [articles, services, prices].forEach((q) => q.refetch())} />;

  if (activeArticles.length === 0 || activeServices.length === 0) {
    return (
      <Card>
        <EmptyState
          icon={Tags}
          title="Catalogue incomplet"
          description="Ajoutez au moins un article et une prestation, dans leurs onglets, pour saisir vos prix."
          action={
            canManage && (articles.data?.length ?? 0) + (services.data?.length ?? 0) === 0 && <StarterCatalogButton />
          }
        />
      </Card>
    );
  }

  const categories = [...new Set(activeArticles.map((a) => a.category ?? "Sans catégorie"))];

  return (
    <Card className="overflow-hidden">
      <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-border border-b">
              <th className="bg-surface text-ink-muted sticky left-0 z-10 px-4 py-2.5 text-left text-xs font-medium">
                Article
              </th>
              {activeServices.map((service) => (
                <th key={service.id} className="text-ink-muted min-w-36 px-3 py-2.5 text-right text-xs font-medium">
                  {service.name}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {categories.map((category) => (
              <Fragment key={category}>
                <tr className="bg-canvas">
                  <td
                    colSpan={activeServices.length + 1}
                    className="text-ink-muted px-4 py-1.5 text-[11px] font-medium tracking-wide uppercase"
                  >
                    {category}
                  </td>
                </tr>
                {activeArticles
                  .filter((a) => (a.category ?? "Sans catégorie") === category)
                  .map((article) => (
                    <tr key={article.id} className="border-border border-b last:border-b-0">
                      <th
                        scope="row"
                        className="bg-surface sticky left-0 z-10 px-4 py-1.5 text-left font-medium whitespace-nowrap"
                      >
                        <span className="flex items-center gap-1.5">
                          {article.name}
                          {article.pricing_unit === "kg" && (
                            <span className="bg-accent-soft text-accent rounded-full px-1.5 py-0.5 text-[10px] font-semibold">
                              au kilo
                            </span>
                          )}
                          <button
                            type="button"
                            className="text-ink-faint hover:text-ink rounded p-0.5"
                            aria-label={`Historique des prix : ${article.name}`}
                            onClick={() => setHistoryFor(article)}
                          >
                            <History className="size-3.5" aria-hidden />
                          </button>
                        </span>
                      </th>
                      {activeServices.map((service) => {
                        const cell = key(article.id, service.id);
                        const entry = byKey.get(cell);
                        const stored = saved(entry);
                        const draft = drafts[cell];
                        const value = draft ?? (stored === null ? "" : String(stored));
                        const dirty = draft !== undefined && (draft === "" ? null : Number(draft)) !== stored;
                        const inherited = agencyId ? entry?.default_price : null;
                        return (
                          <td key={service.id} className="px-2 py-1">
                            <label className="sr-only" htmlFor={`price-${cell}`}>
                              {`Prix ${article.name}, ${service.name}`}
                            </label>
                            <div className="relative">
                              <input
                                id={`price-${cell}`}
                                inputMode="numeric"
                                disabled={!canManage}
                                value={value === "" ? "" : group.format(Number(value))}
                                placeholder={
                                  agencyId ? (inherited != null ? group.format(inherited) : "Non proposé") : "—"
                                }
                                onChange={(event) => setDrafts((d) => ({ ...d, [cell]: digits(event.target.value) }))}
                                className={cn(
                                  "rounded-control placeholder:text-ink-faint h-8 w-full border pr-16 pl-2 text-right tabular-nums outline-none",
                                  "focus-visible:border-accent focus-visible:ring-accent/20 focus-visible:ring-3 disabled:opacity-100",
                                  dirty
                                    ? "border-accent bg-accent-soft"
                                    : canManage
                                      ? "border-border bg-surface hover:border-border-strong"
                                      : "border-transparent bg-transparent",
                                )}
                              />
                              <span className="text-ink-faint pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 text-[11px]">
                                {article.pricing_unit === "kg" ? "FCFA/kg" : "FCFA"}
                              </span>
                            </div>
                          </td>
                        );
                      })}
                    </tr>
                  ))}
              </Fragment>
            ))}
          </tbody>
        </table>
      </div>

      {canManage && (
        <div className="border-border bg-canvas sticky bottom-0 flex items-center justify-between gap-4 border-t px-5 py-3">
          <p className="text-ink-muted text-sm" aria-live="polite">
            {changes.length === 0
              ? "Chaque changement de prix est conservé dans l'historique."
              : `${changes.length} prix modifié${changes.length > 1 ? "s" : ""}, non enregistré${changes.length > 1 ? "s" : ""}.`}
          </p>
          <div className="flex gap-2">
            {changes.length > 0 && (
              <Button variant="secondary" onClick={() => setDrafts({})}>
                Annuler
              </Button>
            )}
            <Button onClick={save} disabled={changes.length === 0 || setPrices.isPending}>
              {setPrices.isPending ? "Enregistrement…" : "Enregistrer les prix"}
            </Button>
          </div>
        </div>
      )}

      <Dialog open={historyFor !== null} onOpenChange={(open) => !open && setHistoryFor(null)}>
        {historyFor && <PriceHistoryDialogContent article={historyFor} services={activeServices} />}
      </Dialog>
    </Card>
  );
}

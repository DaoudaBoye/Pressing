"use client";

import { PackageOpen } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useMemo, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/page-header";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Field } from "@/components/ui/field";
import { Input, Select, Textarea } from "@/components/ui/input";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { useSession } from "@/features/auth/session";
import type { Customer } from "@/features/customers/api";
import { ApiError } from "@/lib/api/client";
import { notifyError } from "@/lib/forms";
import { formatDateTime, formatXOF } from "@/lib/format";
import { useDebouncedValue } from "@/lib/use-debounced-value";
import { useCreateOrder, useQuote, type QuoteInput } from "../api";
import { ArticlePicker } from "./article-picker";
import { CustomerPicker } from "./customer-picker";
import { OrderLineRow, parseWeight, type DraftLine } from "./order-line-row";
import { useReceptionCatalog, type ReceptionArticle } from "./use-reception-catalog";

/** ISO (UTC) → valeur d'un champ datetime-local (heure locale du poste). */
const toLocalInput = (iso: string) => {
  const date = new Date(iso);
  return new Date(date.getTime() - date.getTimezoneOffset() * 60_000).toISOString().slice(0, 16);
};

let lineSeq = 0;

export function ReceptionForm() {
  const router = useRouter();
  const { agencies, can } = useSession();
  const [agencyId, setAgencyId] = useState<string | null>(agencies[0]?.id ?? null);
  const [customer, setCustomer] = useState<Customer | null>(null);
  const [lines, setLines] = useState<DraftLine[]>([]);
  const [discount, setDiscount] = useState("");
  const [discountReason, setDiscountReason] = useState("");
  const [promisedAt, setPromisedAt] = useState("");
  const [notes, setNotes] = useState("");
  const [submitErrors, setSubmitErrors] = useState<Record<string, string[]>>({});
  const catalog = useReceptionCatalog(agencyId);
  const create = useCreateOrder();
  const canDiscount = can("orders.discount");

  const discountAmount = Number(discount.replace(/\D/g, "") || 0);
  const isByWeight = (line: DraftLine) => catalog.data?.byId.get(line.article_type_id)?.article.pricing_unit === "kg";
  // Le linge au kilo doit être pesé avant de pouvoir chiffrer la commande.
  const missingWeight = lines.some((line) => isByWeight(line) && parseWeight(line.weight) === null);
  const quoteInput = useMemo<QuoteInput | null>(
    () =>
      agencyId && lines.length > 0 && !missingWeight
        ? {
            agency_id: agencyId,
            lines: lines.map(({ article_type_id, service_id, quantity, option_ids, weight }) => ({
              article_type_id,
              service_id,
              quantity,
              weight_grams: parseWeight(weight),
              option_ids,
            })),
            discount_amount: discountAmount || null,
          }
        : null,
    [agencyId, lines, discountAmount, missingWeight],
  );
  const quote = useQuote(useDebouncedValue(quoteInput, 250));
  const quoteErrors = quote.error instanceof ApiError ? (quote.error.problem.errors ?? {}) : {};
  const errors = { ...quoteErrors, ...submitErrors };
  const stale = quote.isFetching || quote.isPlaceholderData;

  const updateLines = (next: DraftLine[]) => {
    setLines(next);
    setSubmitErrors({});
  };

  const pick = (entry: ReceptionArticle) => {
    const service = entry.services[0].service.id;
    // À la pièce, un nouveau clic augmente la quantité ; au kilo, chaque clic ajoute un sac à peser.
    const same =
      entry.article.pricing_unit !== "kg" &&
      lines.find((line) => line.article_type_id === entry.article.id && line.service_id === service && !line.notes);
    updateLines(
      same
        ? lines.map((line) => (line === same ? { ...line, quantity: Math.min(line.quantity + 1, 99) } : line))
        : [
            ...lines,
            {
              key: `l${++lineSeq}`,
              article_type_id: entry.article.id,
              service_id: service,
              quantity: 1,
              weight: "",
              option_ids: [],
              notes: "",
            },
          ],
    );
  };

  const changeAgency = (id: string) => {
    setAgencyId(id);
    updateLines([]);
  };

  const submit = async () => {
    if (!agencyId || !customer || lines.length === 0) return;
    try {
      const order = await create.mutateAsync({
        agency_id: agencyId,
        customer_id: customer.id,
        lines: lines.map((line) => ({
          article_type_id: line.article_type_id,
          service_id: line.service_id,
          quantity: line.quantity,
          weight_grams: parseWeight(line.weight),
          option_ids: line.option_ids,
          notes: line.notes.trim() || null,
        })),
        discount_amount: discountAmount || null,
        discount_reason: discountAmount ? discountReason.trim() || null : null,
        promised_at: promisedAt ? new Date(promisedAt).toISOString() : null,
        notes: notes.trim() || null,
      });
      toast.success(`Commande ${order.number} enregistrée.`);
      router.push(`/orders/${order.id}`);
    } catch (error) {
      if (error instanceof ApiError && error.problem.errors) {
        setSubmitErrors(error.problem.errors);
        toast.error("Vérifiez la commande : certains éléments sont refusés.");
      } else {
        notifyError(error);
      }
    }
  };

  const pieces = lines.reduce((sum, line) => sum + (isByWeight(line) ? 1 : line.quantity), 0);
  const ready =
    !!agencyId && !!customer && lines.length > 0 && !missingWeight && !quote.error && !!quote.data && !stale;

  return (
    <>
      <PageHeader
        title="Réception"
        description="Enregistrez le dépôt : client, pièces, prestations. Les prix viennent de la grille de l'agence."
        actions={
          agencies.length > 1 && (
            <Select
              aria-label="Agence de dépôt"
              className="w-auto"
              value={agencyId ?? ""}
              onChange={(event) => changeAgency(event.target.value)}
            >
              {agencies.map((agency) => (
                <option key={agency.id} value={agency.id}>
                  {agency.name}
                </option>
              ))}
            </Select>
          )
        }
      />

      {!agencyId ? (
        <Card>
          <EmptyState
            icon={PackageOpen}
            title="Aucune agence"
            description="Vous n'êtes rattaché à aucune agence active : demandez à un responsable de vous en attribuer une."
          />
        </Card>
      ) : (
        <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
          <div className="space-y-6">
            <CustomerPicker
              customer={customer}
              onChange={(next) => {
                setCustomer(next);
                setSubmitErrors({});
              }}
              error={errors.customer_id?.[0]}
            />

            <Card>
              <CardHeader>
                <CardTitle>2. Pièces déposées</CardTitle>
                {pieces > 0 && (
                  <span className="text-ink-muted text-xs">
                    {pieces} étiquette{pieces > 1 ? "s" : ""}
                  </span>
                )}
              </CardHeader>
              {catalog.isPending ? (
                <TableSkeleton rows={3} />
              ) : catalog.error ? (
                <ErrorState error={catalog.error} onRetry={catalog.refetch} />
              ) : !catalog.data || catalog.data.articles.length === 0 ? (
                <EmptyState
                  icon={PackageOpen}
                  title="Aucun article avec un prix"
                  description="Renseignez la grille tarifaire (Catalogue et tarifs) pour pouvoir prendre des commandes."
                  action={
                    <Button asChild variant="secondary">
                      <Link href="/catalog/prices">Ouvrir la grille tarifaire</Link>
                    </Button>
                  }
                />
              ) : (
                <>
                  {lines.length > 0 && (
                    <ul className="divide-border border-border divide-y border-b" aria-label="Pièces de la commande">
                      {lines.map((line, index) => {
                        const entry = catalog.data!.byId.get(line.article_type_id);
                        if (!entry) return null;
                        const lineErrors = Object.entries(errors)
                          .filter(([field]) => field.startsWith(`lines.${index}.`))
                          .flatMap(([, messages]) => messages);
                        return (
                          <OrderLineRow
                            key={line.key}
                            line={line}
                            entry={entry}
                            options={catalog.data!.options}
                            total={stale || missingWeight ? undefined : quote.data?.lines[index]?.line_total}
                            errors={lineErrors}
                            onChange={(next) => updateLines(lines.map((l) => (l.key === line.key ? next : l)))}
                            onRemove={() => updateLines(lines.filter((l) => l.key !== line.key))}
                          />
                        );
                      })}
                    </ul>
                  )}
                  <CardContent>
                    {errors.lines && <p className="text-danger mb-2 text-xs">{errors.lines[0]}</p>}
                    <ArticlePicker articles={catalog.data.articles} onPick={pick} />
                  </CardContent>
                </>
              )}
            </Card>
          </div>

          <Card className="lg:sticky lg:top-6">
            <CardHeader>
              <CardTitle>3. Récapitulatif</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <dl className="space-y-1.5 text-sm">
                <div className="flex justify-between">
                  <dt className="text-ink-muted">Sous-total</dt>
                  <dd className="tabular-nums">{quote.data && !stale ? formatXOF(quote.data.subtotal) : "—"}</dd>
                </div>
                {discountAmount > 0 && (
                  <div className="flex justify-between">
                    <dt className="text-ink-muted">Remise</dt>
                    <dd className="tabular-nums">−{formatXOF(discountAmount)}</dd>
                  </div>
                )}
                <div className="border-border flex justify-between border-t pt-2 text-base font-semibold">
                  <dt>Total</dt>
                  <dd className="tabular-nums" aria-label="Total de la commande">
                    {lines.length === 0
                      ? formatXOF(0)
                      : missingWeight
                        ? "Pesée à saisir"
                        : quote.data && !stale
                          ? formatXOF(quote.data.total)
                          : "Calcul…"}
                  </dd>
                </div>
              </dl>

              {canDiscount && (
                <div className="grid grid-cols-[7rem_1fr] gap-2">
                  <Field label="Remise (FCFA)" htmlFor="order-discount" error={errors.discount_amount?.[0]}>
                    <Input
                      id="order-discount"
                      inputMode="numeric"
                      value={discount}
                      onChange={(event) => setDiscount(event.target.value.replace(/\D/g, ""))}
                    />
                  </Field>
                  <Field label="Motif" htmlFor="order-discount-reason" error={errors.discount_reason?.[0]}>
                    <Input
                      id="order-discount-reason"
                      disabled={!discountAmount}
                      placeholder="Ex. client fidèle"
                      value={discountReason}
                      onChange={(event) => setDiscountReason(event.target.value)}
                    />
                  </Field>
                </div>
              )}

              <Field
                label="Retrait prévu"
                htmlFor="order-promised"
                error={errors.promised_at?.[0]}
                hint={
                  !promisedAt && quote.data
                    ? `Proposé : ${formatDateTime(quote.data.promised_at)}`
                    : "Selon le délai des prestations choisies."
                }
              >
                <Input
                  id="order-promised"
                  type="datetime-local"
                  value={promisedAt || (quote.data ? toLocalInput(quote.data.promised_at) : "")}
                  onChange={(event) => setPromisedAt(event.target.value)}
                />
              </Field>

              <Field label="Remarques sur la commande" htmlFor="order-notes" error={errors.notes?.[0]}>
                <Textarea
                  id="order-notes"
                  rows={2}
                  maxLength={2000}
                  value={notes}
                  onChange={(event) => setNotes(event.target.value)}
                />
              </Field>

              <Button size="lg" className="w-full" disabled={!ready || create.isPending} onClick={submit}>
                {create.isPending ? "Enregistrement…" : "Enregistrer la commande"}
              </Button>
              {!customer && <p className="text-ink-muted text-center text-xs">Choisissez d&apos;abord le client.</p>}
            </CardContent>
          </Card>
        </div>
      )}
    </>
  );
}

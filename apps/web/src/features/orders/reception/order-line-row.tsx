"use client";

import { Minus, Plus, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input, Select } from "@/components/ui/input";
import type { ServiceOption } from "@/features/catalog/api";
import { formatXOF } from "@/lib/format";
import { cn } from "@/lib/utils";
import type { ReceptionArticle } from "./use-reception-catalog";

export type DraftLine = {
  key: string;
  article_type_id: string;
  service_id: string;
  quantity: number;
  /** Poids saisi en kilos (« 3,5 »), pour un article au kilo. */
  weight: string;
  option_ids: string[];
  notes: string;
};

type Props = {
  line: DraftLine;
  entry: ReceptionArticle;
  options: ServiceOption[];
  /** Montant de la ligne calculé par l'API (absent pendant le calcul). */
  total?: number;
  errors: string[];
  onChange: (line: DraftLine) => void;
  onRemove: () => void;
};

/** « 3,5 » → 3500 grammes ; null si vide ou invalide. */
export function parseWeight(value: string): number | null {
  const kilos = Number(value.replace(",", ".").trim());
  return value.trim() && Number.isFinite(kilos) && kilos > 0 ? Math.round(kilos * 1000) : null;
}

export function OrderLineRow({ line, entry, options, total, errors, onChange, onRemove }: Props) {
  const name = entry.article.name;
  const byWeight = entry.article.pricing_unit === "kg";
  const toggle = (id: string) =>
    onChange({
      ...line,
      option_ids: line.option_ids.includes(id) ? line.option_ids.filter((o) => o !== id) : [...line.option_ids, id],
    });

  return (
    <li className="space-y-2 px-5 py-3" aria-label={`Ligne ${name}`}>
      <div className="flex flex-wrap items-center gap-3">
        <p className="min-w-20 flex-1 truncate font-medium">{name}</p>
        <Select
          aria-label={`Prestation pour ${name}`}
          className="w-72 max-w-full"
          value={line.service_id}
          onChange={(event) => onChange({ ...line, service_id: event.target.value })}
        >
          {entry.services.map(({ service, price }) => (
            <option key={service.id} value={service.id}>
              {service.name} · {formatXOF(price)}
              {byWeight ? "/kg" : ""}
            </option>
          ))}
        </Select>
        {byWeight ? (
          <div className="relative w-28">
            <Input
              aria-label={`Poids ${name} (kg)`}
              inputMode="decimal"
              placeholder="Poids"
              className="pr-9 text-right"
              value={line.weight}
              onChange={(event) => onChange({ ...line, weight: event.target.value.replace(/[^\d.,]/g, "") })}
            />
            <span className="text-ink-faint pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-xs">
              kg
            </span>
          </div>
        ) : (
          <div
            className="border-border rounded-control flex items-center border"
            role="group"
            aria-label={`Quantité ${name}`}
          >
            <Button
              variant="ghost"
              size="icon"
              className="size-8"
              aria-label={`Retirer une pièce : ${name}`}
              disabled={line.quantity <= 1}
              onClick={() => onChange({ ...line, quantity: line.quantity - 1 })}
            >
              <Minus aria-hidden />
            </Button>
            <span className="w-8 text-center text-sm font-semibold tabular-nums" aria-live="polite">
              {line.quantity}
            </span>
            <Button
              variant="ghost"
              size="icon"
              className="size-8"
              aria-label={`Ajouter une pièce : ${name}`}
              disabled={line.quantity >= 99}
              onClick={() => onChange({ ...line, quantity: line.quantity + 1 })}
            >
              <Plus aria-hidden />
            </Button>
          </div>
        )}
        <p className="w-28 text-right text-sm font-semibold tabular-nums">
          {total === undefined ? "…" : formatXOF(total)}
        </p>
        <Button
          variant="ghost"
          size="icon"
          className="size-8"
          aria-label={`Supprimer la ligne ${name}`}
          onClick={onRemove}
        >
          <Trash2 aria-hidden />
        </Button>
      </div>
      <div className="flex flex-wrap items-center gap-2">
        {options.map((option) => {
          const active = line.option_ids.includes(option.id);
          return (
            <button
              key={option.id}
              type="button"
              aria-pressed={active}
              className={cn(
                "rounded-full border px-2.5 py-1 text-xs transition-colors",
                active ? "border-accent bg-accent text-white" : "border-border text-ink-muted hover:bg-subtle",
              )}
              onClick={() => toggle(option.id)}
            >
              {option.name} {option.pricing === "percent" ? `+${option.amount} %` : `+${formatXOF(option.amount)}`}
            </button>
          );
        })}
        <Input
          aria-label={`Remarques ${name}`}
          placeholder="Couleur, marque, taches, défauts…"
          className="h-8 min-w-48 flex-1 text-xs"
          maxLength={500}
          value={line.notes}
          onChange={(event) => onChange({ ...line, notes: event.target.value })}
        />
      </div>
      {errors.map((error) => (
        <p key={error} className="text-danger text-xs" role="alert">
          {error}
        </p>
      ))}
    </li>
  );
}

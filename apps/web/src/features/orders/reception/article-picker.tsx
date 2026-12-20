"use client";

import { Search } from "lucide-react";
import { useMemo, useState } from "react";
import { Input } from "@/components/ui/input";
import { formatXOF } from "@/lib/format";
import type { ReceptionArticle } from "./use-reception-catalog";

/** Boutons d'articles groupés par catégorie : un clic ajoute une pièce. */
export function ArticlePicker({
  articles,
  onPick,
}: {
  articles: ReceptionArticle[];
  onPick: (entry: ReceptionArticle) => void;
}) {
  const [filter, setFilter] = useState("");

  const groups = useMemo(() => {
    const term = filter.trim().toLocaleLowerCase("fr");
    const visible = term
      ? articles.filter((entry) => entry.article.name.toLocaleLowerCase("fr").includes(term))
      : articles;
    const map = new Map<string, ReceptionArticle[]>();
    for (const entry of visible) {
      const category = entry.article.category ?? "Autres";
      map.set(category, [...(map.get(category) ?? []), entry]);
    }
    return [...map.entries()];
  }, [articles, filter]);

  return (
    <div className="space-y-3">
      <div className="relative">
        <Search
          className="text-ink-faint pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
          aria-hidden
        />
        <Input
          type="search"
          aria-label="Filtrer les articles"
          placeholder="Filtrer les articles"
          className="pl-9"
          value={filter}
          onChange={(event) => setFilter(event.target.value)}
        />
      </div>
      {groups.length === 0 && <p className="text-ink-muted text-sm">Aucun article ne correspond.</p>}
      {groups.map(([category, entries]) => (
        <div key={category}>
          <p className="text-ink-faint mb-1.5 text-[11px] font-medium tracking-wide uppercase">{category}</p>
          <div className="flex flex-wrap gap-2">
            {entries.map((entry) => (
              <button
                key={entry.article.id}
                type="button"
                className="border-border bg-surface hover:border-accent hover:bg-accent-soft rounded-control border px-3 py-2 text-left text-sm shadow-xs transition-colors"
                onClick={() => onPick(entry)}
                aria-label={`Ajouter ${entry.article.name}`}
              >
                <span className="block font-medium">{entry.article.name}</span>
                <span className="text-ink-muted text-xs">
                  dès {formatXOF(Math.min(...entry.services.map((s) => s.price)))}
                  {entry.article.pricing_unit === "kg" ? " le kilo" : ""}
                </span>
              </button>
            ))}
          </div>
        </div>
      ))}
    </div>
  );
}

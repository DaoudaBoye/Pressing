"use client";

import { DialogBody, DialogContent } from "@/components/ui/dialog";
import { Skeleton } from "@/components/ui/skeleton";
import { ErrorState } from "@/components/ui/states";
import { formatDateTime, formatXOF } from "@/lib/format";
import { usePriceHistory, type ArticleType, type Service } from "./api";

function ServiceHistory({ article, service }: { article: ArticleType; service: Service }) {
  const history = usePriceHistory(article.id, service.id);

  return (
    <section>
      <h3 className="text-ink mb-2 text-sm font-medium">{service.name}</h3>
      {history.isPending ? (
        <Skeleton className="h-10 w-full" />
      ) : history.error ? (
        <ErrorState error={history.error} />
      ) : history.data.length === 0 ? (
        <p className="text-ink-muted text-sm">Aucun prix saisi.</p>
      ) : (
        <ol className="border-border divide-border divide-y rounded-md border text-sm">
          {history.data.map((entry) => (
            <li key={entry.id} className="flex items-center justify-between gap-4 px-3 py-2">
              <span>
                <span className="font-medium tabular-nums">
                  {entry.price === null
                    ? entry.agency
                      ? "Tarif de l'entreprise"
                      : "Non proposé"
                    : formatXOF(entry.price)}
                </span>
                <span className="text-ink-muted ml-2 text-xs">{entry.agency ? entry.agency.name : "Entreprise"}</span>
              </span>
              <span className="text-ink-muted text-right text-xs">
                {formatDateTime(entry.created_at)}
                {entry.author && ` · ${entry.author}`}
              </span>
            </li>
          ))}
        </ol>
      )}
    </section>
  );
}

/** Historique complet des prix d'un article : chaque changement est conservé. */
export function PriceHistoryDialogContent({ article, services }: { article: ArticleType; services: Service[] }) {
  return (
    <DialogContent
      variant="sheet"
      title={`Historique des prix · ${article.name}`}
      description="Du plus récent au plus ancien."
    >
      <DialogBody className="space-y-5">
        {services.map((service) => (
          <ServiceHistory key={service.id} article={article} service={service} />
        ))}
      </DialogBody>
    </DialogContent>
  );
}

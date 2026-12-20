"use client";

import { History } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Select } from "@/components/ui/input";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";
import { formatDateTime } from "@/lib/format";
import { useAuditLog, type AuditEntry } from "./api";
import { actionFilters, actionLabels, actorLabels } from "./labels";

function display(value: unknown): string {
  if (value === null || value === undefined || value === "") return "—";
  if (typeof value === "boolean") return value ? "oui" : "non";
  if (typeof value === "object") return JSON.stringify(value);
  return String(value);
}

function Changes({ changes }: { changes: AuditEntry["changes"] }) {
  const entries = Object.entries(changes ?? {}).filter(
    ([, change]) => change && typeof change === "object" && "to" in change,
  );
  if (entries.length === 0) return <span className="text-ink-faint">—</span>;
  return (
    <ul className="space-y-0.5 text-xs">
      {entries.map(([field, change]) => {
        const { from, to } = change as { from: unknown; to: unknown };
        return (
          <li key={field}>
            <span className="text-ink-muted font-mono">{field}</span> : {display(from)} →{" "}
            <span className="text-ink">{display(to)}</span>
          </li>
        );
      })}
    </ul>
  );
}

/** Journal d'audit en lecture seule : il ne peut être ni modifié ni effacé. */
export function AuditLog() {
  const [action, setAction] = useState("");
  const log = useAuditLog(action);
  const rows = log.data?.pages.flatMap((page) => page.data) ?? [];

  return (
    <Card>
      <div className="border-border flex flex-wrap items-center justify-between gap-2 border-b px-5 py-3">
        <p className="text-ink-muted text-sm">Chaque opération sensible est enregistrée et ne peut pas être effacée.</p>
        <Select
          aria-label="Filtrer par action"
          className="w-auto"
          value={action}
          onChange={(event) => setAction(event.target.value)}
        >
          {actionFilters.map((filter) => (
            <option key={filter.value} value={filter.value}>
              {filter.label}
            </option>
          ))}
        </Select>
      </div>

      {log.isPending ? (
        <TableSkeleton />
      ) : log.error ? (
        <ErrorState error={log.error} onRetry={() => log.refetch()} />
      ) : rows.length === 0 ? (
        <EmptyState icon={History} title="Aucune opération enregistrée" />
      ) : (
        <>
          <Table>
            <thead>
              <tr>
                <Th>Date</Th>
                <Th>Action</Th>
                <Th>Auteur</Th>
                <Th>Détail</Th>
              </tr>
            </thead>
            <tbody>
              {rows.map((entry) => (
                <Tr key={entry.id}>
                  <Td className="text-ink-muted text-xs whitespace-nowrap">{formatDateTime(entry.created_at)}</Td>
                  <Td className="font-medium">{actionLabels[entry.action] ?? entry.action}</Td>
                  <Td>
                    <p>{entry.actor.name ?? "—"}</p>
                    <p className="text-ink-faint text-xs">{actorLabels[entry.actor.type] ?? entry.actor.type}</p>
                  </Td>
                  <Td>
                    <Changes changes={entry.changes} />
                  </Td>
                </Tr>
              ))}
            </tbody>
          </Table>
          {log.hasNextPage && (
            <div className="border-border flex justify-center border-t p-3">
              <Button
                variant="secondary"
                size="sm"
                onClick={() => log.fetchNextPage()}
                disabled={log.isFetchingNextPage}
              >
                {log.isFetchingNextPage ? "Chargement…" : "Afficher plus"}
              </Button>
            </div>
          )}
        </>
      )}
    </Card>
  );
}

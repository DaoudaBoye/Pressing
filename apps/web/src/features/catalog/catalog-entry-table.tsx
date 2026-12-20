"use client";

import { Plus, type LucideIcon } from "lucide-react";
import type { ReactNode } from "react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";

type Column<T> = { header: string; cell: (row: T) => ReactNode; className?: string };

type Props<T extends { id: string; name: string; is_active: boolean }> = {
  query: { data?: T[]; isPending: boolean; error: unknown; refetch: () => unknown };
  columns: Column<T>[];
  icon: LucideIcon;
  emptyTitle: string;
  emptyDescription?: string;
  addLabel: string;
  canManage: boolean;
  onAdd: () => void;
  onEdit: (row: T) => void;
  extraEmptyAction?: ReactNode;
};

/** Liste d'éléments du catalogue : les inactifs restent visibles, car des commandes y font référence. */
export function CatalogEntryTable<T extends { id: string; name: string; is_active: boolean }>(props: Props<T>) {
  const { query, columns, canManage } = props;

  return (
    <Card>
      {canManage && (
        <div className="border-border flex justify-end border-b px-5 py-3">
          <Button size="sm" onClick={props.onAdd}>
            <Plus aria-hidden /> {props.addLabel}
          </Button>
        </div>
      )}
      {query.isPending ? (
        <TableSkeleton />
      ) : query.error ? (
        <ErrorState error={query.error} onRetry={() => query.refetch()} />
      ) : !query.data?.length ? (
        <EmptyState
          icon={props.icon}
          title={props.emptyTitle}
          description={props.emptyDescription}
          action={props.extraEmptyAction}
        />
      ) : (
        <Table>
          <thead>
            <tr>
              <Th>Nom</Th>
              {columns.map((column) => (
                <Th key={column.header} className={column.className}>
                  {column.header}
                </Th>
              ))}
              <Th>Statut</Th>
            </tr>
          </thead>
          <tbody>
            {query.data.map((row) => (
              <Tr
                key={row.id}
                className={canManage ? "cursor-pointer" : undefined}
                onClick={canManage ? () => props.onEdit(row) : undefined}
              >
                <Td className="font-medium">
                  {canManage ? (
                    <button type="button" className="text-left hover:underline" onClick={() => props.onEdit(row)}>
                      {row.name}
                    </button>
                  ) : (
                    row.name
                  )}
                </Td>
                {columns.map((column) => (
                  <Td key={column.header} className={column.className}>
                    {column.cell(row)}
                  </Td>
                ))}
                <Td>
                  <Badge tone={row.is_active ? "success" : "neutral"}>{row.is_active ? "Actif" : "Désactivé"}</Badge>
                </Td>
              </Tr>
            ))}
          </tbody>
        </Table>
      )}
    </Card>
  );
}

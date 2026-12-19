"use client";

import { Building2, Pencil, Plus } from "lucide-react";
import { useState } from "react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog } from "@/components/ui/dialog";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";
import { useSession } from "@/features/auth/session";
import { useAgencies, type Agency } from "./api";
import { AgencyDialogContent } from "./agency-dialog";

export function AgencyList() {
  const { can, readOnly } = useSession();
  const agencies = useAgencies();
  const [editing, setEditing] = useState<Agency | "new" | null>(null);
  const canManage = can("agencies.manage") && !readOnly;

  return (
    <Card>
      <div className="border-border flex items-center justify-between gap-4 border-b px-5 py-3">
        <p className="text-ink-muted text-sm">
          {agencies.data ? `${agencies.data.length} agence${agencies.data.length > 1 ? "s" : ""}` : "\u00a0"}
        </p>
        {canManage && (
          <Button size="sm" onClick={() => setEditing("new")}>
            <Plus aria-hidden /> Nouvelle agence
          </Button>
        )}
      </div>

      {agencies.isPending ? (
        <TableSkeleton rows={3} />
      ) : agencies.error ? (
        <ErrorState error={agencies.error} onRetry={() => agencies.refetch()} />
      ) : agencies.data.length === 0 ? (
        <EmptyState
          icon={Building2}
          title="Aucune agence"
          description="Créez votre première agence pour recevoir des commandes."
        />
      ) : (
        <Table>
          <thead>
            <tr>
              <Th>Agence</Th>
              <Th>Code</Th>
              <Th>Téléphone</Th>
              <Th className="text-right">Employés</Th>
              <Th>Statut</Th>
              {canManage && <Th className="w-12" />}
            </tr>
          </thead>
          <tbody>
            {agencies.data.map((agency) => (
              <Tr key={agency.id}>
                <Td>
                  <p className="font-medium">{agency.name}</p>
                  {agency.address && <p className="text-ink-muted text-xs">{agency.address}</p>}
                </Td>
                <Td className="font-mono text-xs">{agency.code}</Td>
                <Td className="text-ink-muted">{agency.phone ?? "—"}</Td>
                <Td className="text-right tabular-nums">{agency.users_count ?? 0}</Td>
                <Td>
                  <Badge tone={agency.is_active ? "success" : "neutral"}>
                    {agency.is_active ? "Ouverte" : "Fermée"}
                  </Badge>
                </Td>
                {canManage && (
                  <Td>
                    <Button
                      variant="ghost"
                      size="icon"
                      aria-label={`Modifier ${agency.name}`}
                      onClick={() => setEditing(agency)}
                    >
                      <Pencil aria-hidden />
                    </Button>
                  </Td>
                )}
              </Tr>
            ))}
          </tbody>
        </Table>
      )}

      <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
        {editing !== null && (
          <AgencyDialogContent
            key={editing === "new" ? "new" : editing.id}
            agency={editing === "new" ? undefined : editing}
            onDone={() => setEditing(null)}
          />
        )}
      </Dialog>
    </Card>
  );
}

"use client";

import { Lock, Plus, ShieldCheck, Trash2 } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog, DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";
import { useSession } from "@/features/auth/session";
import { notifyError } from "@/lib/forms";
import { useDeleteRole, useRoles, type Role } from "./api";
import { RoleDialogContent } from "./role-dialog";

export function RoleList() {
  const { readOnly } = useSession();
  const roles = useRoles();
  const remove = useDeleteRole();
  const [editing, setEditing] = useState<Role | "new" | null>(null);
  const [deleting, setDeleting] = useState<Role | null>(null);

  const confirmDelete = async () => {
    if (!deleting) return;
    try {
      await remove.mutateAsync(deleting.id);
      toast.success(`Rôle « ${deleting.label} » supprimé.`);
      setDeleting(null);
    } catch (error) {
      notifyError(error);
    }
  };

  return (
    <Card>
      <div className="border-border flex items-center justify-between gap-4 border-b px-5 py-3">
        <p className="text-ink-muted text-sm">Les rôles regroupent les permissions attribuées aux employés.</p>
        {!readOnly && (
          <Button size="sm" onClick={() => setEditing("new")}>
            <Plus aria-hidden /> Nouveau rôle
          </Button>
        )}
      </div>

      {roles.isPending ? (
        <TableSkeleton />
      ) : roles.error ? (
        <ErrorState error={roles.error} onRetry={() => roles.refetch()} />
      ) : roles.data.length === 0 ? (
        <EmptyState icon={ShieldCheck} title="Aucun rôle" />
      ) : (
        <Table>
          <thead>
            <tr>
              <Th>Rôle</Th>
              <Th className="text-right">Permissions</Th>
              <Th className="text-right">Employés</Th>
              <Th className="w-12" />
            </tr>
          </thead>
          <tbody>
            {roles.data.map((role) => (
              <Tr key={role.id} className="cursor-pointer" onClick={() => setEditing(role)}>
                <Td>
                  <p className="flex items-center gap-2 font-medium">
                    {role.label}
                    {role.is_locked && (
                      <Badge>
                        <Lock className="size-3" aria-hidden /> Système
                      </Badge>
                    )}
                  </p>
                  {role.description && <p className="text-ink-muted text-xs">{role.description}</p>}
                </Td>
                <Td className="text-right tabular-nums">{role.permissions?.length ?? 0}</Td>
                <Td className="text-right tabular-nums">{role.users_count ?? 0}</Td>
                <Td>
                  {!role.is_locked && !readOnly && (
                    <Button
                      variant="ghost"
                      size="icon"
                      aria-label={`Supprimer ${role.label}`}
                      onClick={(event) => {
                        event.stopPropagation();
                        setDeleting(role);
                      }}
                    >
                      <Trash2 aria-hidden />
                    </Button>
                  )}
                </Td>
              </Tr>
            ))}
          </tbody>
        </Table>
      )}

      <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
        {editing !== null && (
          <RoleDialogContent
            key={editing === "new" ? "new" : editing.id}
            role={editing === "new" ? undefined : editing}
            onDone={() => setEditing(null)}
          />
        )}
      </Dialog>

      <Dialog open={deleting !== null} onOpenChange={(open) => !open && setDeleting(null)}>
        {deleting && (
          <DialogContent title={`Supprimer « ${deleting.label} » ?`}>
            <DialogBody>
              <p className="text-ink-muted text-sm">
                {deleting.users_count
                  ? `Ce rôle est attribué à ${deleting.users_count} employé(s). Retirez-le d'abord de leurs fiches.`
                  : "Le rôle sera supprimé définitivement. Cette action est enregistrée dans le journal d'audit."}
              </p>
            </DialogBody>
            <DialogFooter>
              <Button variant="secondary" onClick={() => setDeleting(null)}>
                Annuler
              </Button>
              <Button variant="danger" onClick={confirmDelete} disabled={remove.isPending || !!deleting.users_count}>
                Supprimer
              </Button>
            </DialogFooter>
          </DialogContent>
        )}
      </Dialog>
    </Card>
  );
}

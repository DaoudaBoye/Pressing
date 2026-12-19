"use client";

import { MoreHorizontal, Plus, Search, UserRound } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Dialog } from "@/components/ui/dialog";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Input, Select } from "@/components/ui/input";
import { EmptyState, ErrorState, TableSkeleton } from "@/components/ui/states";
import { Table, Td, Th, Tr } from "@/components/ui/table";
import { useAgencies } from "@/features/agencies/api";
import { useSession } from "@/features/auth/session";
import { useRoles } from "@/features/roles/api";
import { notifyError } from "@/lib/forms";
import { formatDateTime } from "@/lib/format";
import { useDebouncedValue } from "@/lib/use-debounced-value";
import { useSetUserActive, useUsers, type User, type UserFilters } from "./api";
import { UserDialogContent } from "./user-dialog";

export function UserList() {
  const session = useSession();
  const canManage = session.can("users.manage") && !session.readOnly;
  const [filters, setFilters] = useState<UserFilters>({ search: "", agency: "", role: "", status: "" });
  const search = useDebouncedValue(filters.search);
  const users = useUsers({ ...filters, search });
  const agencies = useAgencies();
  const roles = useRoles(session.can("users.manage", "roles.manage"));
  const setActive = useSetUserActive();
  const [editing, setEditing] = useState<User | "new" | null>(null);

  const rows = users.data?.pages.flatMap((page) => page.data) ?? [];
  const update = (patch: Partial<UserFilters>) => setFilters((current) => ({ ...current, ...patch }));

  const toggleActive = async (user: User) => {
    try {
      await setActive.mutateAsync({ id: user.id, active: !user.is_active });
      toast.success(
        user.is_active ? `${user.name} ne peut plus se connecter.` : `${user.name} peut de nouveau se connecter.`,
      );
    } catch (error) {
      notifyError(error);
    }
  };

  return (
    <Card>
      <div className="border-border flex flex-wrap items-center gap-2 border-b px-5 py-3">
        <div className="relative min-w-48 flex-1">
          <Search
            className="text-ink-faint pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
            aria-hidden
          />
          <Input
            type="search"
            aria-label="Rechercher un employé"
            placeholder="Nom, e-mail ou téléphone"
            className="pl-9"
            value={filters.search}
            onChange={(event) => update({ search: event.target.value })}
          />
        </div>
        {agencies.data && agencies.data.length > 1 && (
          <Select
            aria-label="Agence"
            className="w-auto"
            value={filters.agency}
            onChange={(event) => update({ agency: event.target.value })}
          >
            <option value="">Toutes les agences</option>
            {agencies.data.map((agency) => (
              <option key={agency.id} value={agency.id}>
                {agency.name}
              </option>
            ))}
          </Select>
        )}
        {roles.data && (
          <Select
            aria-label="Rôle"
            className="w-auto"
            value={filters.role}
            onChange={(event) => update({ role: event.target.value })}
          >
            <option value="">Tous les rôles</option>
            {roles.data.map((role) => (
              <option key={role.id} value={role.name}>
                {role.label}
              </option>
            ))}
          </Select>
        )}
        <Select
          aria-label="Statut"
          className="w-auto"
          value={filters.status}
          onChange={(event) => update({ status: event.target.value as UserFilters["status"] })}
        >
          <option value="">Tous les statuts</option>
          <option value="active">Actifs</option>
          <option value="inactive">Désactivés</option>
        </Select>
        {canManage && (
          <Button size="sm" onClick={() => setEditing("new")}>
            <Plus aria-hidden /> Nouvel employé
          </Button>
        )}
      </div>

      {users.isPending ? (
        <TableSkeleton />
      ) : users.error ? (
        <ErrorState error={users.error} onRetry={() => users.refetch()} />
      ) : rows.length === 0 ? (
        <EmptyState
          icon={UserRound}
          title="Aucun employé trouvé"
          description={
            filters.search || filters.agency || filters.role || filters.status ? "Modifiez les filtres." : undefined
          }
        />
      ) : (
        <>
          <Table>
            <thead>
              <tr>
                <Th>Employé</Th>
                <Th>Rôles</Th>
                <Th>Agences</Th>
                <Th>Dernière connexion</Th>
                <Th>Statut</Th>
                {canManage && <Th className="w-12" />}
              </tr>
            </thead>
            <tbody>
              {rows.map((user) => (
                <Tr key={user.id}>
                  <Td>
                    <p className="font-medium">{user.name}</p>
                    <p className="text-ink-muted text-xs">{[user.email, user.phone].filter(Boolean).join(" · ")}</p>
                  </Td>
                  <Td>
                    <div className="flex flex-wrap gap-1">
                      {user.roles?.map((role) => (
                        <Badge key={role.id}>{role.label}</Badge>
                      ))}
                    </div>
                  </Td>
                  <Td className="text-ink-muted text-xs">{user.agencies?.map((agency) => agency.code).join(", ")}</Td>
                  <Td className="text-ink-muted text-xs whitespace-nowrap">
                    {user.last_login_at ? formatDateTime(user.last_login_at) : "Jamais"}
                  </Td>
                  <Td>
                    <Badge tone={user.is_active ? "success" : "neutral"}>
                      {user.is_active ? "Actif" : "Désactivé"}
                    </Badge>
                  </Td>
                  {canManage && (
                    <Td>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="ghost" size="icon" aria-label={`Actions pour ${user.name}`}>
                            <MoreHorizontal aria-hidden />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                          <DropdownMenuItem onSelect={() => setEditing(user)}>Modifier</DropdownMenuItem>
                          {user.id !== session.user.id && (
                            <DropdownMenuItem onSelect={() => toggleActive(user)}>
                              {user.is_active ? "Désactiver l'accès" : "Réactiver l'accès"}
                            </DropdownMenuItem>
                          )}
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </Td>
                  )}
                </Tr>
              ))}
            </tbody>
          </Table>
          {users.hasNextPage && (
            <div className="border-border flex justify-center border-t p-3">
              <Button
                variant="secondary"
                size="sm"
                onClick={() => users.fetchNextPage()}
                disabled={users.isFetchingNextPage}
              >
                {users.isFetchingNextPage ? "Chargement…" : "Afficher plus"}
              </Button>
            </div>
          )}
        </>
      )}

      <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
        {editing !== null && (
          <UserDialogContent
            key={editing === "new" ? "new" : editing.id}
            user={editing === "new" ? undefined : editing}
            onDone={() => setEditing(null)}
          />
        )}
      </Dialog>
    </Card>
  );
}

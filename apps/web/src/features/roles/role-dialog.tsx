"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { Controller, useForm } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Checkbox, Field } from "@/components/ui/field";
import { Input, Textarea } from "@/components/ui/input";
import { ErrorState, TableSkeleton } from "@/components/ui/states";
import { useSession } from "@/features/auth/session";
import type { Permission } from "@/lib/api/types";
import { applyServerErrors, emptyToNull } from "@/lib/forms";
import { groupPermissions, usePermissionCatalog, useSaveRole, type Role } from "./api";

const schema = z.object({
  label: z.string().trim().min(2, "Le nom doit contenir au moins 2 caractères.").max(80),
  description: z.string().max(255),
  permissions: z.array(z.string()).min(1, "Choisissez au moins une permission."),
});

type Values = z.infer<typeof schema>;
const FIELDS = ["label", "description", "permissions"] as const;

export function RoleDialogContent({ role, onDone }: { role?: Role; onDone: () => void }) {
  const catalog = usePermissionCatalog();
  const { can } = useSession();
  const save = useSaveRole();
  const locked = role?.is_locked ?? false;
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: {
      label: role?.label ?? "",
      description: role?.description ?? "",
      permissions: role?.permissions ?? [],
    },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await save.mutateAsync({
        id: role?.id,
        input: {
          label: values.label,
          description: emptyToNull(values.description),
          permissions: values.permissions as Permission[],
        },
      });
      toast.success(role ? "Rôle mis à jour." : "Rôle créé.");
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, FIELDS);
    }
  });

  return (
    <DialogContent
      variant="sheet"
      title={role ? role.label : "Nouveau rôle"}
      description={
        locked
          ? "Rôle système : il garde toutes les permissions et ne peut pas être modifié."
          : "Vous ne pouvez attribuer que des permissions que vous possédez vous-même."
      }
    >
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <fieldset disabled={locked} className="contents">
          <DialogBody>
            <Field label="Nom du rôle" htmlFor="role-label" error={errors.label?.message}>
              <Input
                id="role-label"
                placeholder="Ex. Caissier principal"
                aria-invalid={!!errors.label}
                {...form.register("label")}
              />
            </Field>
            <Field label="Description" htmlFor="role-description" error={errors.description?.message}>
              <Textarea id="role-description" rows={2} {...form.register("description")} />
            </Field>

            <div>
              <p className="text-ink text-sm font-medium">Permissions</p>
              {errors.permissions && (
                <p role="alert" className="text-danger mt-1 text-xs">
                  {errors.permissions.message}
                </p>
              )}
              {catalog.isPending ? (
                <TableSkeleton rows={4} />
              ) : catalog.error ? (
                <ErrorState error={catalog.error} onRetry={() => catalog.refetch()} />
              ) : (
                <Controller
                  control={form.control}
                  name="permissions"
                  render={({ field }) => {
                    const selected = new Set(field.value);
                    const toggle = (name: string, checked: boolean) => {
                      const next = new Set(selected);
                      if (checked) next.add(name);
                      else next.delete(name);
                      field.onChange([...next]);
                    };
                    return (
                      <div className="mt-3 space-y-5">
                        {groupPermissions(catalog.data).map(([group, permissions]) => (
                          <fieldset key={group}>
                            <legend className="text-ink-muted mb-2 text-xs font-medium tracking-wide uppercase">
                              {group}
                            </legend>
                            <div className="grid gap-2 sm:grid-cols-2">
                              {permissions.map((permission) => (
                                <Checkbox
                                  key={permission.name}
                                  id={`perm-${permission.name}`}
                                  label={permission.label}
                                  checked={selected.has(permission.name)}
                                  // Confort : l'API refuse de toute façon une permission que l'on ne possède pas.
                                  disabled={!locked && !can(permission.name)}
                                  onChange={(event) => toggle(permission.name, event.target.checked)}
                                />
                              ))}
                            </div>
                          </fieldset>
                        ))}
                      </div>
                    );
                  }}
                />
              )}
            </div>
          </DialogBody>
        </fieldset>
        <DialogFooter>
          <Button type="button" variant="secondary" onClick={onDone}>
            {locked ? "Fermer" : "Annuler"}
          </Button>
          {!locked && (
            <Button type="submit" disabled={isSubmitting}>
              {isSubmitting ? "Enregistrement…" : "Enregistrer"}
            </Button>
          )}
        </DialogFooter>
      </form>
    </DialogContent>
  );
}

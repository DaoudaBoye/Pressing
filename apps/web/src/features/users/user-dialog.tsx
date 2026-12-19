"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { Controller, useForm, type Control } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Checkbox, Field } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { Skeleton } from "@/components/ui/skeleton";
import { useAgencies } from "@/features/agencies/api";
import { useRoles } from "@/features/roles/api";
import { applyServerErrors, emptyToNull } from "@/lib/forms";
import { useSaveUser, type User } from "./api";

const PASSWORD_RULE = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/;

const makeSchema = (creating: boolean) =>
  z
    .object({
      name: z.string().trim().min(2, "Le nom doit contenir au moins 2 caractères.").max(120),
      email: z.union([z.literal(""), z.email("Adresse e-mail invalide.")]),
      phone: z.string().trim(),
      password: creating
        ? z.string().regex(PASSWORD_RULE, "8 caractères minimum, avec des lettres et des chiffres.")
        : z.union([
            z.literal(""),
            z.string().regex(PASSWORD_RULE, "8 caractères minimum, avec des lettres et des chiffres."),
          ]),
      role_ids: z.array(z.string()).min(1, "Attribuez au moins un rôle."),
      agency_ids: z.array(z.string()).min(1, "Attribuez au moins une agence."),
    })
    .refine((values) => values.email.trim() || values.phone, {
      message: "Renseignez un e-mail ou un numéro de téléphone pour la connexion.",
      path: ["email"],
    });

type Values = z.infer<ReturnType<typeof makeSchema>>;
const FIELDS = ["name", "email", "phone", "password", "role_ids", "agency_ids"] as const;

function MultiCheck({
  control,
  name,
  options,
  error,
}: {
  control: Control<Values>;
  name: "role_ids" | "agency_ids";
  options: { id: string; label: string; hint?: string }[];
  error?: string;
}) {
  return (
    <Controller
      control={control}
      name={name}
      render={({ field }) => (
        <div>
          <div className="grid gap-2 sm:grid-cols-2">
            {options.map((option) => (
              <Checkbox
                key={option.id}
                id={`${name}-${option.id}`}
                label={option.label}
                description={option.hint}
                checked={field.value.includes(option.id)}
                onChange={(event) =>
                  field.onChange(
                    event.target.checked ? [...field.value, option.id] : field.value.filter((id) => id !== option.id),
                  )
                }
              />
            ))}
          </div>
          {error && (
            <p role="alert" className="text-danger mt-1.5 text-xs">
              {error}
            </p>
          )}
        </div>
      )}
    />
  );
}

export function UserDialogContent({ user, onDone }: { user?: User; onDone: () => void }) {
  const creating = !user;
  const roles = useRoles();
  const agencies = useAgencies();
  const save = useSaveUser();
  const form = useForm<Values>({
    resolver: zodResolver(makeSchema(creating)),
    defaultValues: {
      name: user?.name ?? "",
      email: user?.email ?? "",
      phone: user?.phone ?? "",
      password: "",
      role_ids: user?.roles?.map((role) => role.id) ?? [],
      agency_ids: user?.agencies?.map((agency) => agency.id) ?? [],
    },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await save.mutateAsync({
        id: user?.id,
        input: {
          name: values.name,
          email: emptyToNull(values.email),
          phone: emptyToNull(values.phone),
          ...(values.password ? { password: values.password } : {}),
          role_ids: values.role_ids,
          agency_ids: values.agency_ids,
        },
      });
      toast.success(creating ? "Employé ajouté." : "Fiche employé mise à jour.");
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, FIELDS);
    }
  });

  return (
    <DialogContent
      variant="sheet"
      title={creating ? "Nouvel employé" : user.name}
      description="L'employé se connecte avec son e-mail ou son numéro de téléphone."
    >
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <DialogBody className="space-y-5">
          <Field label="Nom complet" htmlFor="user-name" error={errors.name?.message}>
            <Input id="user-name" aria-invalid={!!errors.name} {...form.register("name")} />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="E-mail" htmlFor="user-email" error={errors.email?.message}>
              <Input
                id="user-email"
                type="email"
                autoComplete="off"
                aria-invalid={!!errors.email}
                {...form.register("email")}
              />
            </Field>
            <Field label="Téléphone" htmlFor="user-phone" error={errors.phone?.message} hint="Ex. 77 123 45 67">
              <Input id="user-phone" type="tel" aria-invalid={!!errors.phone} {...form.register("phone")} />
            </Field>
          </div>
          <Field
            label={creating ? "Mot de passe initial" : "Nouveau mot de passe"}
            htmlFor="user-password"
            error={errors.password?.message}
            hint={creating ? "À communiquer à l'employé." : "Laissez vide pour ne pas le changer."}
          >
            <Input
              id="user-password"
              type="password"
              autoComplete="new-password"
              aria-invalid={!!errors.password}
              {...form.register("password")}
            />
          </Field>

          <div>
            <p className="text-ink mb-2 text-sm font-medium">Rôles</p>
            {roles.data ? (
              <MultiCheck
                control={form.control}
                name="role_ids"
                options={roles.data.map((role) => ({ id: role.id, label: role.label }))}
                error={errors.role_ids?.message}
              />
            ) : (
              <Skeleton className="h-16 w-full" />
            )}
          </div>

          <div>
            <p className="text-ink mb-2 text-sm font-medium">Agences</p>
            {agencies.data ? (
              <MultiCheck
                control={form.control}
                name="agency_ids"
                options={agencies.data.map((agency) => ({ id: agency.id, label: agency.name, hint: agency.code }))}
                error={errors.agency_ids?.message}
              />
            ) : (
              <Skeleton className="h-12 w-full" />
            )}
          </div>
        </DialogBody>
        <DialogFooter>
          <Button type="button" variant="secondary" onClick={onDone}>
            Annuler
          </Button>
          <Button type="submit" disabled={isSubmitting}>
            {isSubmitting ? "Enregistrement…" : "Enregistrer"}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  );
}

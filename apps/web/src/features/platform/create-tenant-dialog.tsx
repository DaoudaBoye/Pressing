"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Field } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { applyServerErrors, emptyToNull } from "@/lib/forms";
import { useCreateTenant } from "./api";

const optionalEmail = z.union([z.literal(""), z.email("Adresse e-mail invalide.")]);

const schema = z
  .object({
    name: z.string().trim().min(2, "Nom requis.").max(120),
    phone: z.string(),
    email: optionalEmail,
    trial_days: z.number({ error: "Nombre de jours invalide." }).int().min(0).max(90),
    agency: z.object({
      code: z
        .string()
        .trim()
        .regex(/^[A-Za-z0-9]{2,10}$/, "2 à 10 lettres ou chiffres."),
      name: z.string().trim().min(2, "Nom requis.").max(120),
    }),
    owner: z.object({
      name: z.string().trim().min(2, "Nom requis.").max(120),
      email: optionalEmail,
      phone: z.string(),
      password: z
        .string()
        .regex(/^(?=.*[A-Za-z])(?=.*\d).{8,}$/, "8 caractères minimum, avec des lettres et des chiffres."),
    }),
  })
  .refine((values) => values.owner.email || values.owner.phone.trim(), {
    message: "E-mail ou téléphone requis pour la connexion.",
    path: ["owner", "email"],
  });

type Values = z.infer<typeof schema>;
const FIELDS = [
  "name",
  "phone",
  "email",
  "trial_days",
  "agency.code",
  "agency.name",
  "owner.name",
  "owner.email",
  "owner.phone",
  "owner.password",
] as const;

export function CreateTenantDialogContent({ onDone }: { onDone: () => void }) {
  const create = useCreateTenant();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: {
      name: "",
      phone: "",
      email: "",
      trial_days: 14,
      agency: { code: "", name: "" },
      owner: { name: "", email: "", phone: "", password: "" },
    },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      const tenant = await create.mutateAsync({
        name: values.name,
        phone: emptyToNull(values.phone),
        email: emptyToNull(values.email),
        trial_days: values.trial_days,
        agency: { code: values.agency.code.toUpperCase(), name: values.agency.name },
        owner: {
          name: values.owner.name,
          email: emptyToNull(values.owner.email),
          phone: emptyToNull(values.owner.phone),
          password: values.owner.password,
        },
      });
      toast.success(`${tenant.name} est ouverte. Communiquez ses accès au propriétaire.`);
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, FIELDS);
    }
  });

  return (
    <DialogContent
      variant="sheet"
      title="Ouvrir une entreprise"
      description="Crée l'entreprise, sa première agence, les rôles par défaut et le compte du propriétaire."
    >
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <DialogBody className="space-y-6">
          <section className="space-y-4">
            <h3 className="text-ink-muted text-xs font-medium tracking-wide uppercase">Entreprise</h3>
            <Field label="Nom commercial" htmlFor="tenant-name" error={errors.name?.message}>
              <Input id="tenant-name" aria-invalid={!!errors.name} {...form.register("name")} />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Téléphone" htmlFor="tenant-phone" error={errors.phone?.message}>
                <Input id="tenant-phone" type="tel" {...form.register("phone")} />
              </Field>
              <Field label="E-mail" htmlFor="tenant-email" error={errors.email?.message}>
                <Input id="tenant-email" type="email" {...form.register("email")} />
              </Field>
            </div>
            <Field
              label="Durée de l'essai (jours)"
              htmlFor="tenant-trial"
              error={errors.trial_days?.message}
              className="max-w-40"
            >
              <Input
                id="tenant-trial"
                type="number"
                min={0}
                max={90}
                {...form.register("trial_days", { valueAsNumber: true })}
              />
            </Field>
          </section>

          <section className="space-y-4">
            <h3 className="text-ink-muted text-xs font-medium tracking-wide uppercase">Première agence</h3>
            <div className="grid gap-4 sm:grid-cols-3">
              <Field label="Code" htmlFor="tenant-agency-code" error={errors.agency?.code?.message}>
                <Input
                  id="tenant-agency-code"
                  className="uppercase"
                  aria-invalid={!!errors.agency?.code}
                  {...form.register("agency.code")}
                />
              </Field>
              <Field
                label="Nom"
                htmlFor="tenant-agency-name"
                error={errors.agency?.name?.message}
                className="sm:col-span-2"
              >
                <Input id="tenant-agency-name" aria-invalid={!!errors.agency?.name} {...form.register("agency.name")} />
              </Field>
            </div>
          </section>

          <section className="space-y-4">
            <h3 className="text-ink-muted text-xs font-medium tracking-wide uppercase">Propriétaire</h3>
            <Field label="Nom complet" htmlFor="tenant-owner-name" error={errors.owner?.name?.message}>
              <Input id="tenant-owner-name" aria-invalid={!!errors.owner?.name} {...form.register("owner.name")} />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="E-mail" htmlFor="tenant-owner-email" error={errors.owner?.email?.message}>
                <Input
                  id="tenant-owner-email"
                  type="email"
                  autoComplete="off"
                  aria-invalid={!!errors.owner?.email}
                  {...form.register("owner.email")}
                />
              </Field>
              <Field label="Téléphone" htmlFor="tenant-owner-phone" error={errors.owner?.phone?.message}>
                <Input
                  id="tenant-owner-phone"
                  type="tel"
                  aria-invalid={!!errors.owner?.phone}
                  {...form.register("owner.phone")}
                />
              </Field>
            </div>
            <Field label="Mot de passe initial" htmlFor="tenant-owner-password" error={errors.owner?.password?.message}>
              <Input
                id="tenant-owner-password"
                type="password"
                autoComplete="new-password"
                aria-invalid={!!errors.owner?.password}
                {...form.register("owner.password")}
              />
            </Field>
          </section>
        </DialogBody>
        <DialogFooter>
          <Button type="button" variant="secondary" onClick={onDone}>
            Annuler
          </Button>
          <Button type="submit" disabled={isSubmitting}>
            {isSubmitting ? "Création…" : "Ouvrir l'entreprise"}
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  );
}

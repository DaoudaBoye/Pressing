"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useEffect } from "react";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Field } from "@/components/ui/field";
import { Input, Textarea } from "@/components/ui/input";
import { ErrorState, TableSkeleton } from "@/components/ui/states";
import { useSession } from "@/features/auth/session";
import { applyServerErrors, emptyToNull } from "@/lib/forms";
import { formatDate } from "@/lib/format";
import { useCompany, useUpdateCompany, type Company } from "./api";
import { CompanyStatusBadge } from "./status";

const schema = z.object({
  name: z.string().trim().min(2, "Le nom doit contenir au moins 2 caractères.").max(120),
  phone: z.string(),
  email: z.union([z.literal(""), z.email("Adresse e-mail invalide.")]),
  address: z.string().max(255),
  tax_id: z.string().max(60),
});

type Values = z.infer<typeof schema>;
const FIELDS = ["name", "phone", "email", "address", "tax_id"] as const;

const toValues = (company: Company): Values => ({
  name: company.name,
  phone: company.phone ?? "",
  email: company.email ?? "",
  address: company.address ?? "",
  tax_id: company.tax_id ?? "",
});

export function CompanySettings() {
  const company = useCompany();
  if (company.isPending) return <TableSkeleton rows={4} />;
  if (company.error) return <ErrorState error={company.error} onRetry={() => company.refetch()} />;
  return <CompanyForm company={company.data} />;
}

function CompanyForm({ company }: { company: Company }) {
  const { can, readOnly } = useSession();
  const update = useUpdateCompany();
  const editable = can("company.manage") && !readOnly;
  const form = useForm<Values>({ resolver: zodResolver(schema), defaultValues: toValues(company) });
  const { errors, isSubmitting, isDirty } = form.formState;

  useEffect(() => form.reset(toValues(company)), [company, form]);

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await update.mutateAsync({
        name: values.name,
        phone: emptyToNull(values.phone),
        email: emptyToNull(values.email),
        address: emptyToNull(values.address),
        tax_id: emptyToNull(values.tax_id),
      });
      toast.success("Informations de l'entreprise enregistrées.");
    } catch (error) {
      applyServerErrors(error, form.setError, FIELDS);
    }
  });

  return (
    <div className="grid gap-6 lg:grid-cols-3">
      <Card className="lg:col-span-2">
        <CardHeader>
          <div>
            <CardTitle>Informations de l&apos;entreprise</CardTitle>
            <CardDescription>Affichées sur les tickets et les factures.</CardDescription>
          </div>
        </CardHeader>
        <form onSubmit={onSubmit} noValidate>
          <fieldset disabled={!editable} className="grid gap-4 px-5 py-4 sm:grid-cols-2">
            <Field label="Nom commercial" htmlFor="company-name" error={errors.name?.message} className="sm:col-span-2">
              <Input id="company-name" aria-invalid={!!errors.name} {...form.register("name")} />
            </Field>
            <Field label="Téléphone" htmlFor="company-phone" error={errors.phone?.message} hint="Ex. 33 820 00 00">
              <Input id="company-phone" type="tel" aria-invalid={!!errors.phone} {...form.register("phone")} />
            </Field>
            <Field label="E-mail" htmlFor="company-email" error={errors.email?.message}>
              <Input id="company-email" type="email" aria-invalid={!!errors.email} {...form.register("email")} />
            </Field>
            <Field label="Adresse" htmlFor="company-address" error={errors.address?.message} className="sm:col-span-2">
              <Textarea id="company-address" rows={2} {...form.register("address")} />
            </Field>
            <Field label="NINEA" htmlFor="company-tax" error={errors.tax_id?.message}>
              <Input id="company-tax" {...form.register("tax_id")} />
            </Field>
          </fieldset>
          {editable && (
            <div className="border-border flex justify-end border-t px-5 py-3">
              <Button type="submit" disabled={!isDirty || isSubmitting}>
                {isSubmitting ? "Enregistrement…" : "Enregistrer"}
              </Button>
            </div>
          )}
        </form>
      </Card>

      <Card className="self-start">
        <CardHeader>
          <CardTitle>Abonnement</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3 text-sm">
          <div className="flex items-center justify-between">
            <span className="text-ink-muted">Statut</span>
            <CompanyStatusBadge status={company.status} label={company.status_label} />
          </div>
          {company.trial_ends_at && company.status === "trialing" && (
            <div className="flex items-center justify-between">
              <span className="text-ink-muted">Fin de l&apos;essai</span>
              <span>{formatDate(company.trial_ends_at)}</span>
            </div>
          )}
          <div className="flex items-center justify-between">
            <span className="text-ink-muted">Devise</span>
            <span>{company.currency}</span>
          </div>
          <div className="flex items-center justify-between">
            <span className="text-ink-muted">Fuseau horaire</span>
            <span>{company.timezone}</span>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}

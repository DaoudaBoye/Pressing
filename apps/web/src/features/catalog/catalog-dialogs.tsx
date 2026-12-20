"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm, useWatch, type FieldValues, type UseFormReturn } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Checkbox, Field } from "@/components/ui/field";
import { Input, Select } from "@/components/ui/input";
import { applyServerErrors, emptyToNull } from "@/lib/forms";
import { useSaveCatalogEntry, type ArticleType, type Service, type ServiceOption } from "./api";

const name = z.string().trim().min(2, "Le nom doit contenir au moins 2 caractères.").max(80);

function Footer({ onDone, submitting }: { onDone: () => void; submitting: boolean }) {
  return (
    <DialogFooter>
      <Button type="button" variant="secondary" onClick={onDone}>
        Annuler
      </Button>
      <Button type="submit" disabled={submitting}>
        {submitting ? "Enregistrement…" : "Enregistrer"}
      </Button>
    </DialogFooter>
  );
}

function ActiveCheckbox<T extends FieldValues & { is_active: boolean }>({
  form,
  id,
  description,
}: {
  form: UseFormReturn<T>;
  id: string;
  description: string;
}) {
  return (
    <Checkbox
      id={id}
      label="Actif"
      description={description}
      {...form.register("is_active" as Parameters<typeof form.register>[0])}
    />
  );
}

// --- Articles ----------------------------------------------------------------

const articleSchema = z.object({
  name,
  category: z.string().max(60),
  pricing_unit: z.enum(["piece", "kg"]),
  is_active: z.boolean(),
});
type ArticleValues = z.infer<typeof articleSchema>;

export function ArticleDialogContent({
  article,
  categories,
  onDone,
}: {
  article?: ArticleType;
  categories: string[];
  onDone: () => void;
}) {
  const save = useSaveCatalogEntry<Omit<ArticleValues, "category"> & { category: string | null }>("article-types");
  const form = useForm<ArticleValues>({
    resolver: zodResolver(articleSchema),
    defaultValues: {
      name: article?.name ?? "",
      category: article?.category ?? "",
      pricing_unit: article?.pricing_unit ?? "piece",
      is_active: article?.is_active ?? true,
    },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await save.mutateAsync({ id: article?.id, input: { ...values, category: emptyToNull(values.category) } });
      toast.success(article ? "Article mis à jour." : "Article ajouté.");
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, ["name", "category", "pricing_unit", "is_active"]);
    }
  });

  return (
    <DialogContent title={article ? `Modifier ${article.name}` : "Nouvel article"}>
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <DialogBody>
          <Field label="Nom" htmlFor="article-name" error={errors.name?.message}>
            <Input
              id="article-name"
              placeholder="Ex. Grand boubou"
              aria-invalid={!!errors.name}
              {...form.register("name")}
            />
          </Field>
          <Field
            label="Catégorie"
            htmlFor="article-category"
            error={errors.category?.message}
            hint="Regroupe les articles à la réception."
          >
            <Input id="article-category" list="article-categories" {...form.register("category")} />
            <datalist id="article-categories">
              {categories.map((category) => (
                <option key={category} value={category} />
              ))}
            </datalist>
          </Field>
          <Field
            label="Facturation"
            htmlFor="article-pricing-unit"
            error={errors.pricing_unit?.message}
            hint="Au kilo : le prix de la grille est un prix au kilo, et le poids est pesé à la réception."
          >
            <Select id="article-pricing-unit" {...form.register("pricing_unit")}>
              <option value="piece">À la pièce</option>
              <option value="kg">Au kilo</option>
            </Select>
          </Field>
          {article && (
            <ActiveCheckbox
              form={form}
              id="article-active"
              description="Un article désactivé n'est plus proposé à la réception."
            />
          )}
        </DialogBody>
        <Footer onDone={onDone} submitting={isSubmitting} />
      </form>
    </DialogContent>
  );
}

// --- Prestations -------------------------------------------------------------

const serviceSchema = z.object({
  name,
  default_turnaround_hours: z.number({ error: "Délai invalide." }).int().min(1, "Au moins 1 heure.").max(720),
  is_active: z.boolean(),
});
type ServiceValues = z.infer<typeof serviceSchema>;

export function ServiceDialogContent({ service, onDone }: { service?: Service; onDone: () => void }) {
  const save = useSaveCatalogEntry<ServiceValues>("services");
  const form = useForm<ServiceValues>({
    resolver: zodResolver(serviceSchema),
    defaultValues: {
      name: service?.name ?? "",
      default_turnaround_hours: service?.default_turnaround_hours ?? 48,
      is_active: service?.is_active ?? true,
    },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await save.mutateAsync({ id: service?.id, input: values });
      toast.success(service ? "Prestation mise à jour." : "Prestation ajoutée.");
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, ["name", "default_turnaround_hours", "is_active"]);
    }
  });

  return (
    <DialogContent title={service ? `Modifier ${service.name}` : "Nouvelle prestation"}>
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <DialogBody>
          <Field label="Nom" htmlFor="service-name" error={errors.name?.message}>
            <Input
              id="service-name"
              placeholder="Ex. Nettoyage à sec"
              aria-invalid={!!errors.name}
              {...form.register("name")}
            />
          </Field>
          <Field
            label="Délai proposé (heures)"
            htmlFor="service-hours"
            error={errors.default_turnaround_hours?.message}
            hint="Date de retrait proposée à la réception : 24 = lendemain, 48 = deux jours."
            className="max-w-56"
          >
            <Input
              id="service-hours"
              type="number"
              min={1}
              max={720}
              aria-invalid={!!errors.default_turnaround_hours}
              {...form.register("default_turnaround_hours", { valueAsNumber: true })}
            />
          </Field>
          {service && (
            <ActiveCheckbox
              form={form}
              id="service-active"
              description="Une prestation désactivée n'est plus proposée."
            />
          )}
        </DialogBody>
        <Footer onDone={onDone} submitting={isSubmitting} />
      </form>
    </DialogContent>
  );
}

// --- Options -----------------------------------------------------------------

const optionSchema = z
  .object({
    name,
    pricing: z.enum(["fixed", "percent"]),
    amount: z.number({ error: "Montant invalide." }).int().min(0),
    is_active: z.boolean(),
  })
  .refine((values) => values.pricing !== "percent" || values.amount <= 500, {
    message: "500 % au maximum.",
    path: ["amount"],
  });
type OptionValues = z.infer<typeof optionSchema>;

export function OptionDialogContent({ option, onDone }: { option?: ServiceOption; onDone: () => void }) {
  const save = useSaveCatalogEntry<OptionValues>("service-options");
  const form = useForm<OptionValues>({
    resolver: zodResolver(optionSchema),
    defaultValues: {
      name: option?.name ?? "",
      pricing: option?.pricing ?? "percent",
      amount: option?.amount ?? 0,
      is_active: option?.is_active ?? true,
    },
  });
  const { errors, isSubmitting } = form.formState;
  const percent = useWatch({ control: form.control, name: "pricing" }) === "percent";

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await save.mutateAsync({ id: option?.id, input: values });
      toast.success(option ? "Option mise à jour." : "Option ajoutée.");
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, ["name", "pricing", "amount", "is_active"]);
    }
  });

  return (
    <DialogContent
      title={option ? `Modifier ${option.name}` : "Nouvelle option"}
      description="Supplément ajouté à un article à la réception (express, détachage…)."
    >
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <DialogBody>
          <Field label="Nom" htmlFor="option-name" error={errors.name?.message}>
            <Input id="option-name" placeholder="Ex. Express" aria-invalid={!!errors.name} {...form.register("name")} />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Calcul" htmlFor="option-pricing">
              <Select id="option-pricing" {...form.register("pricing")}>
                <option value="percent">Pourcentage du prix</option>
                <option value="fixed">Montant fixe (FCFA)</option>
              </Select>
            </Field>
            <Field
              label={percent ? "Supplément (%)" : "Supplément (FCFA)"}
              htmlFor="option-amount"
              error={errors.amount?.message}
              hint={percent ? "50 = +50 % du prix de l'article." : undefined}
            >
              <Input
                id="option-amount"
                type="number"
                min={0}
                aria-invalid={!!errors.amount}
                {...form.register("amount", { valueAsNumber: true })}
              />
            </Field>
          </div>
          {option && (
            <ActiveCheckbox form={form} id="option-active" description="Une option désactivée n'est plus proposée." />
          )}
        </DialogBody>
        <Footer onDone={onDone} submitting={isSubmitting} />
      </form>
    </DialogContent>
  );
}

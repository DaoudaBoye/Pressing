"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Checkbox, Field } from "@/components/ui/field";
import { Input, Textarea } from "@/components/ui/input";
import { applyServerErrors, emptyToNull } from "@/lib/forms";
import { useSaveAgency, type Agency } from "./api";

const schema = z.object({
  code: z
    .string()
    .trim()
    .regex(/^[A-Za-z0-9]{2,10}$/, "2 à 10 lettres ou chiffres, sans espace."),
  name: z.string().trim().min(2, "Le nom doit contenir au moins 2 caractères.").max(120),
  phone: z.string(),
  address: z.string().max(255),
  is_active: z.boolean(),
});

type Values = z.infer<typeof schema>;
const FIELDS = ["code", "name", "phone", "address", "is_active"] as const;

/** Formulaire de création / modification d'agence, à placer dans un <Dialog>. */
export function AgencyDialogContent({ agency, onDone }: { agency?: Agency; onDone: () => void }) {
  const save = useSaveAgency();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: {
      code: agency?.code ?? "",
      name: agency?.name ?? "",
      phone: agency?.phone ?? "",
      address: agency?.address ?? "",
      is_active: agency?.is_active ?? true,
    },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await save.mutateAsync({
        id: agency?.id,
        input: {
          code: values.code.toUpperCase(),
          name: values.name,
          phone: emptyToNull(values.phone),
          address: emptyToNull(values.address),
          is_active: values.is_active,
        },
      });
      toast.success(agency ? "Agence mise à jour." : "Agence créée.");
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, FIELDS);
    }
  });

  return (
    <DialogContent title={agency ? `Modifier ${agency.name}` : "Nouvelle agence"}>
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <DialogBody>
          <div className="grid gap-4 sm:grid-cols-3">
            <Field
              label="Code"
              htmlFor="agency-code"
              error={errors.code?.message}
              hint="Préfixe des tickets"
              className="sm:col-span-1"
            >
              <Input id="agency-code" className="uppercase" aria-invalid={!!errors.code} {...form.register("code")} />
            </Field>
            <Field label="Nom" htmlFor="agency-name" error={errors.name?.message} className="sm:col-span-2">
              <Input
                id="agency-name"
                placeholder="Ex. Plateau"
                aria-invalid={!!errors.name}
                {...form.register("name")}
              />
            </Field>
          </div>
          <Field label="Téléphone" htmlFor="agency-phone" error={errors.phone?.message}>
            <Input id="agency-phone" type="tel" aria-invalid={!!errors.phone} {...form.register("phone")} />
          </Field>
          <Field label="Adresse" htmlFor="agency-address" error={errors.address?.message}>
            <Textarea id="agency-address" rows={2} {...form.register("address")} />
          </Field>
          {agency && (
            <Checkbox
              id="agency-active"
              label="Agence ouverte"
              description="Une agence fermée ne reçoit plus de commandes ; son historique est conservé."
              {...form.register("is_active")}
            />
          )}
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

"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Checkbox, Field } from "@/components/ui/field";
import { Input, Select, Textarea } from "@/components/ui/input";
import { useSession } from "@/features/auth/session";
import { applyServerErrors, emptyToNull, notifyError } from "@/lib/forms";
import { formatDate } from "@/lib/format";
import { useSaveCustomer, useSetCustomerArchived, type Customer } from "./api";

const schema = z.object({
  full_name: z.string().trim().min(2, "Le nom doit contenir au moins 2 caractères.").max(120),
  phone: z
    .string()
    .trim()
    .refine((value) => value.replace(/\D/g, "").length >= 8, "Numéro de téléphone invalide."),
  email: z.union([z.literal(""), z.email("Adresse e-mail invalide.")]),
  address: z.string().max(255),
  type: z.enum(["individual", "business"]),
  sms_opt_in: z.boolean(),
  whatsapp_opt_in: z.boolean(),
  notes: z.string().max(2000),
});

type Values = z.infer<typeof schema>;
const FIELDS = ["full_name", "phone", "email", "address", "type", "sms_opt_in", "whatsapp_opt_in", "notes"] as const;

type CustomerDialogProps = {
  customer?: Customer;
  /** Pré-remplissage d'une nouvelle fiche (ex. le numéro tapé à la réception). */
  initial?: { full_name?: string; phone?: string };
  onDone: () => void;
  onSaved?: (customer: Customer) => void;
};

export function CustomerDialogContent({ customer, initial, onDone, onSaved }: CustomerDialogProps) {
  const { can, readOnly } = useSession();
  const editable = can("customers.manage") && !readOnly;
  const save = useSaveCustomer();
  const archive = useSetCustomerArchived();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: {
      full_name: customer?.full_name ?? initial?.full_name ?? "",
      phone: customer?.phone ?? initial?.phone ?? "",
      email: customer?.email ?? "",
      address: customer?.address ?? "",
      type: customer?.type ?? "individual",
      sms_opt_in: customer?.sms_opt_in ?? true,
      whatsapp_opt_in: customer?.whatsapp_opt_in ?? false,
      notes: customer?.notes ?? "",
    },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      const saved = await save.mutateAsync({
        id: customer?.id,
        input: {
          ...values,
          email: emptyToNull(values.email),
          address: emptyToNull(values.address),
          notes: emptyToNull(values.notes),
        },
      });
      toast.success(customer ? "Fiche client mise à jour." : "Client ajouté.");
      onSaved?.(saved);
      onDone();
    } catch (error) {
      applyServerErrors(error, form.setError, FIELDS);
    }
  });

  const toggleArchive = async () => {
    if (!customer) return;
    try {
      await archive.mutateAsync({ id: customer.id, archived: !customer.archived_at });
      toast.success(customer.archived_at ? "Client restauré." : "Client archivé.");
      onDone();
    } catch (error) {
      notifyError(error);
    }
  };

  return (
    <DialogContent
      variant="sheet"
      title={customer ? customer.full_name : "Nouveau client"}
      description={
        customer
          ? `Client depuis le ${customer.created_at ? formatDate(customer.created_at) : "—"}${customer.archived_at ? " · archivé" : ""}`
          : "Le numéro de téléphone sert à retrouver le client au comptoir."
      }
    >
      <form onSubmit={onSubmit} noValidate className="flex flex-1 flex-col">
        <fieldset disabled={!editable} className="contents">
          <DialogBody>
            <Field label="Nom complet" htmlFor="customer-name" error={errors.full_name?.message}>
              <Input id="customer-name" aria-invalid={!!errors.full_name} {...form.register("full_name")} />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Téléphone" htmlFor="customer-phone" error={errors.phone?.message} hint="Ex. 77 123 45 67">
                <Input id="customer-phone" type="tel" aria-invalid={!!errors.phone} {...form.register("phone")} />
              </Field>
              <Field label="Type" htmlFor="customer-type">
                <Select id="customer-type" {...form.register("type")}>
                  <option value="individual">Particulier</option>
                  <option value="business">Entreprise</option>
                </Select>
              </Field>
            </div>
            <Field label="E-mail" htmlFor="customer-email" error={errors.email?.message}>
              <Input id="customer-email" type="email" aria-invalid={!!errors.email} {...form.register("email")} />
            </Field>
            <Field
              label="Adresse"
              htmlFor="customer-address"
              error={errors.address?.message}
              hint="Utile pour les livraisons."
            >
              <Textarea id="customer-address" rows={2} {...form.register("address")} />
            </Field>
            <Field
              label="Remarques"
              htmlFor="customer-notes"
              error={errors.notes?.message}
              hint="Préférences, allergies aux produits…"
            >
              <Textarea id="customer-notes" rows={3} {...form.register("notes")} />
            </Field>
            <div className="space-y-2">
              <p className="text-ink text-sm font-medium">Notifications</p>
              <Checkbox
                id="customer-sms"
                label="Prévenir par SMS quand la commande est prête"
                {...form.register("sms_opt_in")}
              />
              <Checkbox id="customer-whatsapp" label="Prévenir par WhatsApp" {...form.register("whatsapp_opt_in")} />
            </div>
          </DialogBody>
        </fieldset>
        <DialogFooter className="justify-between">
          <div>
            {customer && editable && (
              <Button type="button" variant="ghost" onClick={toggleArchive} disabled={archive.isPending}>
                {customer.archived_at ? "Restaurer" : "Archiver"}
              </Button>
            )}
          </div>
          <div className="flex gap-2">
            <Button type="button" variant="secondary" onClick={onDone}>
              {editable ? "Annuler" : "Fermer"}
            </Button>
            {editable && (
              <Button type="submit" disabled={isSubmitting}>
                {isSubmitting ? "Enregistrement…" : "Enregistrer"}
              </Button>
            )}
          </div>
        </DialogFooter>
      </form>
    </DialogContent>
  );
}

"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { Card, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Field } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { useChangePassword } from "@/features/auth/api";
import { applyServerErrors } from "@/lib/forms";

const schema = z
  .object({
    current_password: z.string().min(1, "Saisissez votre mot de passe actuel."),
    password: z
      .string()
      .regex(/^(?=.*[A-Za-z])(?=.*\d).{8,}$/, "8 caractères minimum, avec des lettres et des chiffres."),
    password_confirmation: z.string(),
  })
  .refine((values) => values.password === values.password_confirmation, {
    message: "Les deux mots de passe ne correspondent pas.",
    path: ["password_confirmation"],
  });

type Values = z.infer<typeof schema>;
const FIELDS = ["current_password", "password", "password_confirmation"] as const;

export function ChangePasswordForm() {
  const change = useChangePassword();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: { current_password: "", password: "", password_confirmation: "" },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await change.mutateAsync(values);
      form.reset();
      toast.success("Mot de passe modifié.");
    } catch (error) {
      applyServerErrors(error, form.setError, FIELDS);
    }
  });

  return (
    <Card className="max-w-lg">
      <CardHeader>
        <div>
          <CardTitle>Mot de passe</CardTitle>
          <CardDescription>Choisissez un mot de passe que vous n&apos;utilisez nulle part ailleurs.</CardDescription>
        </div>
      </CardHeader>
      <form onSubmit={onSubmit} noValidate>
        <div className="space-y-4 px-5 py-4">
          <Field label="Mot de passe actuel" htmlFor="current-password" error={errors.current_password?.message}>
            <Input
              id="current-password"
              type="password"
              autoComplete="current-password"
              aria-invalid={!!errors.current_password}
              {...form.register("current_password")}
            />
          </Field>
          <Field label="Nouveau mot de passe" htmlFor="new-password" error={errors.password?.message}>
            <Input
              id="new-password"
              type="password"
              autoComplete="new-password"
              aria-invalid={!!errors.password}
              {...form.register("password")}
            />
          </Field>
          <Field label="Confirmation" htmlFor="confirm-password" error={errors.password_confirmation?.message}>
            <Input
              id="confirm-password"
              type="password"
              autoComplete="new-password"
              aria-invalid={!!errors.password_confirmation}
              {...form.register("password_confirmation")}
            />
          </Field>
        </div>
        <div className="border-border flex justify-end border-t px-5 py-3">
          <Button type="submit" disabled={isSubmitting}>
            {isSubmitting ? "Enregistrement…" : "Changer le mot de passe"}
          </Button>
        </div>
      </form>
    </Card>
  );
}

"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { Field } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { applyServerErrors } from "@/lib/forms";
import { usePlatformLogin } from "./api";

const schema = z.object({
  identifier: z.email("Adresse e-mail invalide."),
  password: z.string().min(1, "Saisissez votre mot de passe."),
});

type Values = z.infer<typeof schema>;

export function PlatformLoginForm() {
  const router = useRouter();
  const login = usePlatformLogin();
  const form = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { identifier: "", password: "" } });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await login.mutateAsync(values);
      router.replace("/platform/tenants");
    } catch (error) {
      applyServerErrors(error, form.setError, ["identifier", "password"]);
    }
  });

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-4">
      <Field label="E-mail" htmlFor="platform-email" error={errors.identifier?.message}>
        <Input
          id="platform-email"
          type="email"
          autoComplete="username"
          autoFocus
          aria-invalid={!!errors.identifier}
          {...form.register("identifier")}
        />
      </Field>
      <Field label="Mot de passe" htmlFor="platform-password" error={errors.password?.message}>
        <Input
          id="platform-password"
          type="password"
          autoComplete="current-password"
          aria-invalid={!!errors.password}
          {...form.register("password")}
        />
      </Field>
      <Button type="submit" className="w-full" disabled={isSubmitting}>
        {isSubmitting ? "Connexion…" : "Se connecter"}
      </Button>
    </form>
  );
}

"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { z } from "zod";
import { Button } from "@/components/ui/button";
import { Checkbox, Field } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { applyServerErrors } from "@/lib/forms";
import { useLogin } from "./api";

const schema = z.object({
  identifier: z.string().trim().min(1, "Saisissez votre e-mail ou votre numéro de téléphone."),
  password: z.string().min(1, "Saisissez votre mot de passe."),
  remember: z.boolean(),
});

type Values = z.infer<typeof schema>;

export function LoginForm() {
  const router = useRouter();
  const login = useLogin();
  const form = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: { identifier: "", password: "", remember: true },
  });
  const { errors, isSubmitting } = form.formState;

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await login.mutateAsync(values);
      router.replace("/dashboard");
    } catch (error) {
      applyServerErrors(error, form.setError, ["identifier", "password"]);
    }
  });

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-4">
      <Field label="E-mail ou téléphone" htmlFor="identifier" error={errors.identifier?.message}>
        <Input
          id="identifier"
          autoComplete="username"
          autoFocus
          placeholder="vous@exemple.sn ou 77 123 45 67"
          aria-invalid={!!errors.identifier}
          {...form.register("identifier")}
        />
      </Field>
      <Field label="Mot de passe" htmlFor="password" error={errors.password?.message}>
        <Input
          id="password"
          type="password"
          autoComplete="current-password"
          aria-invalid={!!errors.password}
          {...form.register("password")}
        />
      </Field>
      <Checkbox id="remember" label="Rester connecté sur cet appareil" {...form.register("remember")} />
      <Button type="submit" className="w-full" disabled={isSubmitting}>
        {isSubmitting ? "Connexion…" : "Se connecter"}
      </Button>
    </form>
  );
}

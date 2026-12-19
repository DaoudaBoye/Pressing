import type { Metadata } from "next";
import { AuthScreen } from "@/components/layout/auth-screen";
import { PlatformLoginForm } from "@/features/platform/platform-login-form";

export const metadata: Metadata = { title: "Console SaaS" };

export default function PlatformLoginPage() {
  return (
    <AuthScreen title="Console SaaS" description="Réservée à l'équipe de l'éditeur." suffix="Console">
      <PlatformLoginForm />
    </AuthScreen>
  );
}

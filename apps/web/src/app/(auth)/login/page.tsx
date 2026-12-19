import type { Metadata } from "next";
import { AuthScreen } from "@/components/layout/auth-screen";
import { LoginForm } from "@/features/auth/login-form";

export const metadata: Metadata = { title: "Connexion" };

export default function LoginPage() {
  return (
    <AuthScreen title="Connexion" description="Accédez à l'espace de votre pressing.">
      <LoginForm />
    </AuthScreen>
  );
}

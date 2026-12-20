import type { Metadata } from "next";
import { PageHeader } from "@/components/layout/page-header";
import { ChangePasswordForm } from "@/features/account/change-password-form";

export const metadata: Metadata = { title: "Mon compte" };

export default function AccountPage() {
  return (
    <>
      <PageHeader title="Mon compte" description="Sécurité de votre accès." />
      <ChangePasswordForm />
    </>
  );
}

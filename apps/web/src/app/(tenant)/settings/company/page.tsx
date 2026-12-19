import type { Metadata } from "next";
import { CompanySettings } from "@/features/company/company-form";
import { RequirePermission } from "@/features/settings/settings-nav";

export const metadata: Metadata = { title: "Entreprise" };

export default function CompanySettingsPage() {
  return (
    <RequirePermission anyOf={["company.manage"]}>
      <CompanySettings />
    </RequirePermission>
  );
}

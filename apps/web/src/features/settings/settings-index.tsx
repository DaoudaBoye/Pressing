"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { useSession } from "@/features/auth/session";
import { settingsTabs } from "./settings-nav";

/** /settings : ouvre le premier onglet accessible à l'employé. */
export function SettingsIndex() {
  const router = useRouter();
  const { can } = useSession();
  const first = settingsTabs.find((tab) => can(...tab.anyOf));

  useEffect(() => {
    if (first) router.replace(first.href);
  }, [first, router]);

  if (!first) {
    return (
      <p role="alert" className="text-ink-muted py-12 text-center text-sm">
        Vous n&apos;avez accès à aucun paramètre.
      </p>
    );
  }
  return null;
}

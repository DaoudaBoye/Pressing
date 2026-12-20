"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import type { ReactNode } from "react";
import { Brand } from "@/components/layout/brand";
import { UserMenu } from "@/components/layout/user-menu";
import { usePlatformLogout } from "./api";
import { usePlatformSession } from "./platform-gate";

export function PlatformShell({ children }: { children: ReactNode }) {
  const admin = usePlatformSession();
  const router = useRouter();
  const logout = usePlatformLogout();

  return (
    <div className="min-h-screen">
      <header className="border-border bg-surface sticky top-0 z-30 border-b">
        <div className="mx-auto flex h-14 max-w-6xl items-center gap-6 px-4 lg:px-6">
          <Link href="/platform/tenants">
            <Brand suffix="Console SaaS" />
          </Link>
          <nav aria-label="Console" className="flex flex-1 gap-1">
            <Link href="/platform/tenants" className="bg-subtle text-ink rounded-md px-2.5 py-1.5 text-sm font-medium">
              Entreprises
            </Link>
          </nav>
          <UserMenu
            name={admin.name}
            subtitle={admin.role_label}
            onLogout={() => logout.mutate(undefined, { onSettled: () => router.replace("/platform/login") })}
          />
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-8 lg:px-6">{children}</main>
    </div>
  );
}

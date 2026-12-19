"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { cn } from "@/lib/utils";
import { isAvailable, navigation, type NavItem } from "./navigation";

function NavLink({ item, active }: { item: NavItem; active: boolean }) {
  const Icon = item.icon;
  const base = "flex h-8 items-center gap-2.5 rounded-md px-2.5 text-sm";

  if (!isAvailable(item)) {
    return (
      <span
        className={cn(base, "text-ink-faint cursor-not-allowed")}
        title={`Disponible à la phase ${item.phase}`}
        aria-disabled="true"
      >
        <Icon className="size-4" aria-hidden />
        <span className="flex-1">{item.label}</span>
        <span className="text-[10px] font-medium tracking-wide uppercase">Phase {item.phase}</span>
      </span>
    );
  }

  return (
    <Link
      href={item.href}
      aria-current={active ? "page" : undefined}
      className={cn(
        base,
        "transition-colors",
        active ? "bg-subtle text-ink font-medium" : "text-ink-muted hover:bg-subtle hover:text-ink",
      )}
    >
      <Icon className="size-4" aria-hidden />
      {item.label}
    </Link>
  );
}

export function AppSidebar() {
  const pathname = usePathname();

  return (
    <aside className="border-border bg-surface hidden w-60 shrink-0 flex-col border-r lg:flex">
      <div className="border-border flex h-14 items-center gap-2 border-b px-4">
        <span className="bg-accent grid size-7 place-items-center rounded-md text-xs font-bold text-white">P</span>
        <span className="text-sm font-semibold">Pressing</span>
      </div>
      <nav aria-label="Navigation principale" className="flex-1 space-y-5 overflow-y-auto p-3">
        {navigation.map((section, index) => (
          <div key={section.label ?? index}>
            {section.label && (
              <p className="text-ink-faint px-2.5 pb-1.5 text-[11px] font-medium tracking-wide uppercase">
                {section.label}
              </p>
            )}
            <ul className="space-y-0.5">
              {section.items.map((item) => (
                <li key={item.href}>
                  <NavLink item={item} active={pathname === item.href || pathname.startsWith(`${item.href}/`)} />
                </li>
              ))}
            </ul>
          </div>
        ))}
      </nav>
    </aside>
  );
}

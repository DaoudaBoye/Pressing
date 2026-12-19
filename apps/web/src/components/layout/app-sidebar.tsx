"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { cn } from "@/lib/utils";
import { Brand } from "./brand";
import { isAvailable, type NavItem, type NavSection } from "./navigation";

function NavLink({ item, active, onNavigate }: { item: NavItem; active: boolean; onNavigate?: () => void }) {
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
      onClick={onNavigate}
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

export function SidebarNav({ sections, onNavigate }: { sections: NavSection[]; onNavigate?: () => void }) {
  const pathname = usePathname();

  return (
    <nav aria-label="Navigation principale" className="flex-1 space-y-5 overflow-y-auto p-3">
      {sections.map((section, index) => (
        <div key={section.label ?? index}>
          {section.label && (
            <p className="text-ink-faint px-2.5 pb-1.5 text-[11px] font-medium tracking-wide uppercase">
              {section.label}
            </p>
          )}
          <ul className="space-y-0.5">
            {section.items.map((item) => (
              <li key={item.href}>
                <NavLink
                  item={item}
                  onNavigate={onNavigate}
                  active={pathname === item.href || pathname.startsWith(`${item.href}/`)}
                />
              </li>
            ))}
          </ul>
        </div>
      ))}
    </nav>
  );
}

export function AppSidebar({ sections }: { sections: NavSection[] }) {
  return (
    <aside className="border-border bg-surface sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-r lg:flex">
      <div className="border-border flex h-14 items-center border-b px-4">
        <Brand />
      </div>
      <SidebarNav sections={sections} />
    </aside>
  );
}

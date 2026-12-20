"use client";

import { ChevronDown, KeyRound, LogOut } from "lucide-react";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";

export function initials(name: string): string {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]!.toUpperCase())
    .join("");
}

type UserMenuProps = {
  name: string;
  subtitle: string;
  onLogout: () => void;
  onAccount?: () => void;
};

export function UserMenu({ name, subtitle, onLogout, onAccount }: UserMenuProps) {
  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        className="hover:bg-subtle flex items-center gap-2 rounded-md py-1 pr-1.5 pl-1 text-sm"
        aria-label="Menu du compte"
      >
        <span className="bg-accent-soft text-accent grid size-7 place-items-center rounded-full text-xs font-semibold">
          {initials(name)}
        </span>
        <span className="hidden max-w-40 truncate font-medium sm:block">{name}</span>
        <ChevronDown className="text-ink-faint size-4" aria-hidden />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <DropdownMenuLabel>
          <p className="text-ink truncate text-sm font-medium">{name}</p>
          <p className="text-ink-muted truncate text-xs">{subtitle}</p>
        </DropdownMenuLabel>
        <DropdownMenuSeparator />
        {onAccount && (
          <DropdownMenuItem onSelect={onAccount}>
            <KeyRound aria-hidden /> Mot de passe
          </DropdownMenuItem>
        )}
        <DropdownMenuItem onSelect={onLogout}>
          <LogOut aria-hidden /> Se déconnecter
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

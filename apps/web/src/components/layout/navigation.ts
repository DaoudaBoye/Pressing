import {
  Banknote,
  BarChart3,
  Boxes,
  ClipboardCheck,
  LayoutDashboard,
  type LucideIcon,
  Receipt,
  ScanLine,
  Settings,
  Shirt,
  Tags,
  Truck,
  Users,
  Wallet,
} from "lucide-react";
import type { Permission } from "@/lib/api/types";

export type NavItem = {
  label: string;
  href: string;
  icon: LucideIcon;
  /** Phase du plan de développement qui livre ce module. */
  phase: number;
  /** Visible si l'employé a au moins une de ces permissions (confort : l'API reste juge). */
  anyOf?: Permission[];
};

export type NavSection = { label?: string; items: NavItem[] };

/** Phase actuellement livrée : les modules des phases suivantes sont affichés comme « à venir ». */
export const CURRENT_PHASE = 3;

export const SETTINGS_PERMISSIONS: Permission[] = [
  "company.manage",
  "agencies.manage",
  "users.view",
  "users.manage",
  "roles.manage",
  "audit.view",
];

export const navigation: NavSection[] = [
  {
    items: [{ label: "Tableau de bord", href: "/dashboard", icon: LayoutDashboard, phase: 0 }],
  },
  {
    label: "Activité",
    items: [
      { label: "Réception", href: "/reception", icon: ScanLine, phase: 3, anyOf: ["orders.create"] },
      { label: "Commandes", href: "/orders", icon: Receipt, phase: 3, anyOf: ["orders.view", "orders.create"] },
      { label: "Production", href: "/production", icon: Shirt, phase: 4 },
      { label: "Contrôle qualité", href: "/quality", icon: ClipboardCheck, phase: 4 },
      { label: "Livraisons", href: "/deliveries", icon: Truck, phase: 9 },
    ],
  },
  {
    label: "Finances",
    items: [
      { label: "Caisse", href: "/cash", icon: Wallet, phase: 5 },
      { label: "Paiements", href: "/payments", icon: Banknote, phase: 5 },
      { label: "Rapports", href: "/reports", icon: BarChart3, phase: 7 },
    ],
  },
  {
    label: "Gestion",
    items: [
      {
        label: "Clients",
        href: "/customers",
        icon: Users,
        phase: 2,
        anyOf: ["customers.view", "customers.manage"],
      },
      {
        label: "Catalogue et tarifs",
        href: "/catalog",
        icon: Tags,
        phase: 2,
        anyOf: ["catalog.view", "catalog.manage"],
      },
      { label: "Stocks", href: "/inventory", icon: Boxes, phase: 9 },
      {
        label: "Paramètres",
        href: "/settings",
        icon: Settings,
        phase: 1,
        anyOf: SETTINGS_PERMISSIONS,
      },
    ],
  },
];

export const isAvailable = (item: NavItem) => item.phase <= CURRENT_PHASE;

/** Retire les entrées auxquelles l'employé n'a pas accès, puis les sections vides. */
export function visibleNavigation(can: (...permissions: Permission[]) => boolean): NavSection[] {
  return navigation
    .map((section) => ({ ...section, items: section.items.filter((item) => !item.anyOf || can(...item.anyOf)) }))
    .filter((section) => section.items.length > 0);
}

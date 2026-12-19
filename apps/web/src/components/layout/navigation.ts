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
  Truck,
  Users,
  Wallet,
} from "lucide-react";

export type NavItem = {
  label: string;
  href: string;
  icon: LucideIcon;
  /** Phase du plan de développement qui livre ce module. */
  phase: number;
};

export type NavSection = { label?: string; items: NavItem[] };

/** Phase actuellement livrée : les modules des phases suivantes sont affichés comme « à venir ». */
export const CURRENT_PHASE = 0;

export const navigation: NavSection[] = [
  {
    items: [{ label: "Tableau de bord", href: "/dashboard", icon: LayoutDashboard, phase: 0 }],
  },
  {
    label: "Activité",
    items: [
      { label: "Réception", href: "/reception", icon: ScanLine, phase: 3 },
      { label: "Commandes", href: "/orders", icon: Receipt, phase: 3 },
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
      { label: "Clients", href: "/customers", icon: Users, phase: 2 },
      { label: "Stocks", href: "/inventory", icon: Boxes, phase: 9 },
      { label: "Paramètres", href: "/settings", icon: Settings, phase: 1 },
    ],
  },
];

export const isAvailable = (item: NavItem) => item.phase <= CURRENT_PHASE;

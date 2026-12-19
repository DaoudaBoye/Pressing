import type { Metadata } from "next";
import { PriceGrid } from "@/features/catalog/price-grid";

export const metadata: Metadata = { title: "Tarifs" };

export default function Page() {
  return <PriceGrid />;
}

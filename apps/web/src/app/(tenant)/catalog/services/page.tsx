import type { Metadata } from "next";
import { ServiceList } from "@/features/catalog/catalog-lists";

export const metadata: Metadata = { title: "Prestations" };

export default function Page() {
  return <ServiceList />;
}

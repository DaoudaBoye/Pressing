import type { Metadata } from "next";
import { OptionList } from "@/features/catalog/catalog-lists";

export const metadata: Metadata = { title: "Options" };

export default function Page() {
  return <OptionList />;
}

import type { Metadata } from "next";
import { ArticleList } from "@/features/catalog/catalog-lists";

export const metadata: Metadata = { title: "Articles" };

export default function Page() {
  return <ArticleList />;
}

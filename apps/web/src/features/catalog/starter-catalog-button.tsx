"use client";

import { Sparkles } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { notifyError } from "@/lib/forms";
import { useImportStarterCatalog } from "./api";

/** Propose les articles et prestations courants, sans aucun prix : les tarifs restent à saisir. */
export function StarterCatalogButton() {
  const starter = useImportStarterCatalog();

  return (
    <Button
      variant="secondary"
      size="sm"
      disabled={starter.isPending}
      onClick={async () => {
        try {
          await starter.mutateAsync();
          toast.success("Articles et prestations courants ajoutés. Il reste à saisir vos prix dans l'onglet Tarifs.");
        } catch (error) {
          notifyError(error);
        }
      }}
    >
      <Sparkles aria-hidden /> Partir d&apos;un catalogue type (sans prix)
    </Button>
  );
}

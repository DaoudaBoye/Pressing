import type { FieldValues, Path, UseFormSetError } from "react-hook-form";
import { toast } from "sonner";
import { ApiError } from "@/lib/api/client";

/**
 * Reporte les erreurs de validation de l'API (422, RFC 9457) sur les champs du formulaire.
 * Les erreurs sans champ correspondant, ou d'un autre type, sont affichées en toast.
 */
export function applyServerErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>,
  fields: readonly string[],
): void {
  if (error instanceof ApiError && error.problem.errors) {
    let unmatched: string | undefined;
    for (const [field, messages] of Object.entries(error.problem.errors)) {
      const target = fields.find((name) => field === name || field.startsWith(`${name}.`));
      if (target) setError(target as Path<T>, { type: "server", message: messages[0] });
      else unmatched ??= messages[0];
    }
    if (unmatched) toast.error(unmatched);
    return;
  }
  notifyError(error);
}

export function notifyError(error: unknown): void {
  toast.error(error instanceof Error ? error.message : "Une erreur inattendue est survenue.");
}

/** Champ texte facultatif : chaîne vide → null pour l'API. */
export const emptyToNull = (value: string | null | undefined) => (value?.trim() ? value.trim() : null);

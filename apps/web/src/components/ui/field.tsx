import type { ComponentProps, ReactNode } from "react";
import { cn } from "@/lib/utils";

export function Label({ className, ...props }: ComponentProps<"label">) {
  return <label className={cn("text-ink text-sm font-medium", className)} {...props} />;
}

type FieldProps = {
  label: string;
  htmlFor: string;
  error?: string;
  hint?: string;
  className?: string;
  children: ReactNode;
};

/** Libellé + contrôle + aide + message d'erreur, reliés pour les lecteurs d'écran. */
export function Field({ label, htmlFor, error, hint, className, children }: FieldProps) {
  return (
    <div className={cn("space-y-1.5", className)}>
      <Label htmlFor={htmlFor}>{label}</Label>
      {children}
      {error ? (
        <p id={`${htmlFor}-error`} role="alert" className="text-danger text-xs">
          {error}
        </p>
      ) : (
        hint && <p className="text-ink-faint text-xs">{hint}</p>
      )}
    </div>
  );
}

type CheckboxProps = Omit<ComponentProps<"input">, "type"> & { label: ReactNode; description?: ReactNode };

export function Checkbox({ label, description, className, id, ...props }: CheckboxProps) {
  return (
    <label htmlFor={id} className={cn("flex cursor-pointer items-start gap-2.5 text-sm", className)}>
      <input
        id={id}
        type="checkbox"
        className="border-border-strong accent-accent mt-0.5 size-4 shrink-0 rounded disabled:opacity-50"
        {...props}
      />
      <span>
        <span className="text-ink">{label}</span>
        {description && <span className="text-ink-muted block text-xs">{description}</span>}
      </span>
    </label>
  );
}

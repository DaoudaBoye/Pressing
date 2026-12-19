import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

export const controlClass =
  "border-border bg-surface text-ink placeholder:text-ink-faint rounded-control h-9 w-full border px-3 text-sm shadow-xs transition-colors outline-none focus-visible:border-accent focus-visible:ring-accent/20 focus-visible:ring-3 disabled:bg-subtle disabled:text-ink-muted aria-invalid:border-danger";

export function Input({ className, ...props }: ComponentProps<"input">) {
  return <input className={cn(controlClass, className)} {...props} />;
}

export function Textarea({ className, ...props }: ComponentProps<"textarea">) {
  return <textarea className={cn(controlClass, "h-auto min-h-20 py-2", className)} {...props} />;
}

export function Select({ className, ...props }: ComponentProps<"select">) {
  return <select className={cn(controlClass, "pr-8", className)} {...props} />;
}

export function Brand({ suffix }: { suffix?: string }) {
  return (
    <span className="flex items-center gap-2">
      <span className="bg-accent grid size-7 place-items-center rounded-md text-xs font-bold text-white">P</span>
      <span className="text-sm font-semibold">Pressing</span>
      {suffix && <span className="text-ink-faint text-xs font-medium">{suffix}</span>}
    </span>
  );
}

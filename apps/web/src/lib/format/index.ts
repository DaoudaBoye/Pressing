/** Fuseau d'affichage : les dates sont stockées en UTC par l'API. */
export const DISPLAY_TIME_ZONE = "Africa/Dakar";
const LOCALE = "fr-SN";

const xof = new Intl.NumberFormat(LOCALE, { maximumFractionDigits: 0 });

/** 12500 → « 12 500 FCFA ». Les montants XOF sont des entiers. */
export function formatXOF(amount: number): string {
  return `${xof.format(amount)}\u00a0FCFA`;
}

export function formatDateTime(iso: string): string {
  return new Intl.DateTimeFormat(LOCALE, {
    dateStyle: "medium",
    timeStyle: "short",
    timeZone: DISPLAY_TIME_ZONE,
  }).format(new Date(iso));
}

export function formatTime(iso: string): string {
  return new Intl.DateTimeFormat(LOCALE, {
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
    timeZone: DISPLAY_TIME_ZONE,
  }).format(new Date(iso));
}

export function formatDate(iso: string): string {
  return new Intl.DateTimeFormat(LOCALE, { dateStyle: "medium", timeZone: DISPLAY_TIME_ZONE }).format(new Date(iso));
}

/** +221771234567 → « +221 77 123 45 67 » (numéros sénégalais) ; autres numéros inchangés. */
export function formatPhone(e164: string): string {
  const match = /^\+221(\d{2})(\d{3})(\d{2})(\d{2})$/.exec(e164);
  return match ? `+221 ${match.slice(1).join(" ")}` : e164;
}

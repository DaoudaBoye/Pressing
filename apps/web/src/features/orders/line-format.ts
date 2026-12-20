import type { Order } from "./api";

type Line = Pick<Order["lines"][number], "pricing_unit" | "weight_grams" | "quantity">;

const kilos = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 3 });

/** 3500 → « 3,5 kg ». */
export function formatWeight(grams: number): string {
  return `${kilos.format(grams / 1000)} kg`;
}

/** Préfixe d'une ligne : « 2 × » à la pièce, « 3,5 kg de » au kilo. */
export function lineQuantity(line: Line): string {
  return line.pricing_unit === "kg" && line.weight_grams
    ? `${formatWeight(line.weight_grams)} de`
    : `${line.quantity} ×`;
}

export const isByWeight = (line: Line) => line.pricing_unit === "kg";

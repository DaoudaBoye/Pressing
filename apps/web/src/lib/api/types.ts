import type { components } from "./schema";

/** Raccourci vers un schéma généré depuis l'OpenAPI de l'API. */
export type Schema<K extends keyof components["schemas"]> = components["schemas"][K];

export type Collection<T> = { data: T[] };

export type CursorPage<T> = {
  data: T[];
  meta: { per_page: number; next_cursor: string | null; prev_cursor: string | null };
};

export type Permission = Schema<"SaveRoleRequest">["permissions"][number];

/** Construit une query string en ignorant les valeurs vides. */
export function toQuery(params: Record<string, string | number | null | undefined>): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== "") search.set(key, String(value));
  }
  const query = search.toString();
  return query ? `?${query}` : "";
}

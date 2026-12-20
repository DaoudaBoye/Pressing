import { request, type APIRequestContext } from "@playwright/test";

/**
 * Accès direct à l'API pour préparer les données des tests (jamais de données fictives en base :
 * chaque test crée sa propre entreprise via les vraies routes de la console SaaS).
 */
export const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";
export const PLATFORM_ADMIN = {
  email: process.env.E2E_PLATFORM_EMAIL ?? "admin@pressing.test",
  password: process.env.E2E_PLATFORM_PASSWORD ?? "admin-dev-2026",
};

/** Identifiant unique par exécution, pour que les tests restent indépendants. */
export const uid = () => `${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`;

async function xsrf(context: APIRequestContext): Promise<string> {
  const state = await context.storageState();
  const cookie = state.cookies.find((c) => c.name === "XSRF-TOKEN");
  if (!cookie) throw new Error("Cookie XSRF-TOKEN absent : l'API est-elle démarrée ?");
  return decodeURIComponent(cookie.value);
}

async function send(context: APIRequestContext, method: "POST" | "PATCH", path: string, data?: unknown) {
  const response = await context.fetch(`/api/v1${path}`, {
    method,
    data,
    headers: { "X-XSRF-TOKEN": await xsrf(context), Accept: "application/json" },
  });
  if (!response.ok()) throw new Error(`${method} ${path} → ${response.status()} ${await response.text()}`);
  return response.status() === 204 ? null : response.json();
}

export async function platformSession() {
  // Le Referer rend la requête « stateful » pour Sanctum (session par cookie, comme le navigateur).
  const context = await request.newContext({
    baseURL: API_URL,
    extraHTTPHeaders: { Referer: "http://localhost:3000/", Accept: "application/json" },
  });
  await context.get("/sanctum/csrf-cookie");
  await send(context, "POST", "/platform/auth/login", {
    identifier: PLATFORM_ADMIN.email,
    password: PLATFORM_ADMIN.password,
  });
  return {
    createTenant: async (name: string) => {
      const id = uid();
      const owner = { name: "Awa Ndiaye", email: `owner-${id}@e2e.test`, password: "Proprio2026" };
      const body = await send(context, "POST", "/platform/tenants", {
        name,
        agency: { code: "PLT", name: "Plateau" },
        owner,
      });
      return { tenant: body.data as { id: string; name: string }, owner };
    },
    suspend: (tenantId: string, reason: string) =>
      send(context, "POST", `/platform/tenants/${tenantId}/suspend`, { reason }),
    dispose: () => context.dispose(),
  };
}

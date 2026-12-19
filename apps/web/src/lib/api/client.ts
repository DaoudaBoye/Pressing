/**
 * Client HTTP de l'API Laravel.
 * - Authentification Sanctum par cookie (credentials: "include") + jeton CSRF XSRF-TOKEN.
 * - Les erreurs RFC 9457 (application/problem+json) sont converties en ApiError.
 * Le tenant n'est jamais envoyé par le frontend : l'API le déduit de la session.
 */
export const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

export type ProblemDetails = {
  type: string;
  title: string;
  status: number;
  detail?: string;
  instance?: string;
  errors?: Record<string, string[]>;
};

export class ApiError extends Error {
  constructor(public readonly problem: ProblemDetails) {
    super(problem.detail ?? problem.title);
    this.name = "ApiError";
  }

  get status() {
    return this.problem.status;
  }

  /** Premier message d'erreur d'un champ, pour les formulaires. */
  fieldError(field: string): string | undefined {
    return this.problem.errors?.[field]?.[0];
  }
}

const UNSAFE_METHODS = new Set(["POST", "PUT", "PATCH", "DELETE"]);

function readCookie(name: string): string | undefined {
  if (typeof document === "undefined") return undefined;
  const match = document.cookie.split("; ").find((row) => row.startsWith(`${name}=`));
  return match ? decodeURIComponent(match.split("=")[1]) : undefined;
}

async function ensureCsrfCookie() {
  if (readCookie("XSRF-TOKEN")) return;
  await fetch(`${API_URL}/sanctum/csrf-cookie`, { credentials: "include" });
}

type ApiFetchOptions = RequestInit & {
  /** Statuts d'erreur dont le corps est une réponse métier valide (ex. 503 sur /health). */
  acceptStatuses?: number[];
};

export async function apiFetch<T>(path: string, { acceptStatuses = [], ...init }: ApiFetchOptions = {}): Promise<T> {
  const method = (init.method ?? "GET").toUpperCase();
  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");
  if (init.body && !(init.body instanceof FormData)) headers.set("Content-Type", "application/json");

  if (UNSAFE_METHODS.has(method)) {
    await ensureCsrfCookie();
    const token = readCookie("XSRF-TOKEN");
    if (token) headers.set("X-XSRF-TOKEN", token);
  }

  let response: Response;
  try {
    response = await fetch(`${API_URL}/api/v1${path}`, { ...init, method, headers, credentials: "include" });
  } catch {
    throw new ApiError({
      type: "about:blank",
      title: "API injoignable",
      status: 0,
      detail: "Vérifiez votre connexion.",
    });
  }

  const isJson = (response.headers.get("Content-Type") ?? "").includes("json");
  const body = isJson ? await response.json() : null;

  if (!response.ok && !acceptStatuses.includes(response.status)) {
    if (body && typeof body === "object" && "status" in body && "title" in body) {
      throw new ApiError(body as ProblemDetails);
    }
    throw new ApiError({ type: "about:blank", title: response.statusText || "Erreur", status: response.status });
  }

  return body as T;
}

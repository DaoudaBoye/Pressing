"use client";

import { MutationCache, QueryCache, QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { useState, type ReactNode } from "react";
import { Toaster } from "sonner";
import { ApiError } from "@/lib/api/client";

/** Clés des requêtes de session : un 401 ailleurs force leur rechargement, et donc la redirection vers la connexion. */
export const SESSION_KEYS = [
  ["auth", "me"],
  ["platform", "me"],
] as const;

const isSessionKey = (key: readonly unknown[]) => key[1] === "me";

function makeClient() {
  const client: QueryClient = new QueryClient({
    queryCache: new QueryCache({
      onError: (error, query) => {
        if (error instanceof ApiError && error.status === 401 && !isSessionKey(query.queryKey)) {
          SESSION_KEYS.forEach((queryKey) => client.invalidateQueries({ queryKey }));
        }
      },
    }),
    mutationCache: new MutationCache({
      onError: (error) => {
        if (error instanceof ApiError && error.status === 401) {
          SESSION_KEYS.forEach((queryKey) => client.invalidateQueries({ queryKey }));
        }
      },
    }),
    defaultOptions: {
      queries: {
        staleTime: 30_000,
        refetchOnWindowFocus: false,
        // Une erreur 4xx est une réponse définitive : inutile de réessayer.
        retry: (count, error) => !(error instanceof ApiError && error.status >= 400 && error.status < 500) && count < 1,
      },
    },
  });
  return client;
}

export function Providers({ children }: { children: ReactNode }) {
  const [client] = useState(makeClient);

  return (
    <QueryClientProvider client={client}>
      {children}
      <Toaster position="bottom-right" richColors closeButton />
    </QueryClientProvider>
  );
}

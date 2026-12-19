"use client";

import { RefreshCw } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { formatTime } from "@/lib/format";
import { useHealth } from "./use-health";

const CHECK_LABELS: Record<string, string> = { database: "Base de données", cache: "Cache Redis" };

export function SystemStatusCard() {
  const { data, error, isPending, isFetching, refetch } = useHealth();

  return (
    <Card>
      <CardHeader>
        <div>
          <CardTitle>État du système</CardTitle>
          <CardDescription>Connexion en direct à l’API et à ses dépendances.</CardDescription>
        </div>
        <Button variant="secondary" size="sm" onClick={() => refetch()} disabled={isFetching}>
          <RefreshCw className={isFetching ? "animate-spin" : undefined} aria-hidden />
          Vérifier
        </Button>
      </CardHeader>
      <CardContent>
        {isPending ? (
          <div className="space-y-3" aria-label="Chargement">
            <Skeleton className="h-5 w-40" />
            <Skeleton className="h-5 w-56" />
          </div>
        ) : error ? (
          <div role="alert" className="flex items-center gap-2">
            <Badge tone="danger">API injoignable</Badge>
            <span className="text-ink-muted">{error.message}</span>
          </div>
        ) : (
          <div className="space-y-3">
            <div className="flex items-center gap-2">
              <Badge tone={data.status === "ok" ? "success" : "warning"}>
                {data.status === "ok" ? "Opérationnel" : "Dégradé"}
              </Badge>
              <span className="text-ink-muted text-xs">Vérifié à {formatTime(data.time)}</span>
            </div>
            <ul className="divide-border rounded-control border-border divide-y border">
              {Object.entries(data.checks).map(([name, state]) => (
                <li key={name} className="flex items-center justify-between px-3 py-2">
                  <span>{CHECK_LABELS[name] ?? name}</span>
                  <Badge tone={state === "ok" ? "success" : "danger"}>{state === "ok" ? "OK" : "En échec"}</Badge>
                </li>
              ))}
            </ul>
          </div>
        )}
      </CardContent>
    </Card>
  );
}

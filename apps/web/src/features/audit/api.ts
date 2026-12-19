"use client";

import { useInfiniteQuery } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import { toQuery, type CursorPage, type Schema } from "@/lib/api/types";

export type AuditEntry = Schema<"AuditLogResource">;

export function useAuditLog(action: string) {
  return useInfiniteQuery({
    queryKey: ["audit-logs", action],
    queryFn: ({ pageParam }) =>
      apiFetch<CursorPage<AuditEntry>>(`/audit-logs${toQuery({ action, cursor: pageParam })}`),
    initialPageParam: null as string | null,
    getNextPageParam: (page) => page.meta.next_cursor,
  });
}

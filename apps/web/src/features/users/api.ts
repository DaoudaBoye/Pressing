"use client";

import { useInfiniteQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { apiFetch } from "@/lib/api/client";
import { toQuery, type CursorPage, type Schema } from "@/lib/api/types";

export type User = Schema<"UserResource">;
export type SaveUserInput = Schema<"SaveUserRequest">;
export type UserFilters = { search: string; agency: string; role: string; status: "" | "active" | "inactive" };

export const usersKey = ["users"] as const;

export function useUsers(filters: UserFilters) {
  return useInfiniteQuery({
    queryKey: [...usersKey, filters],
    queryFn: ({ pageParam }) => apiFetch<CursorPage<User>>(`/users${toQuery({ ...filters, cursor: pageParam })}`),
    initialPageParam: null as string | null,
    getNextPageParam: (page) => page.meta.next_cursor,
  });
}

export function useSaveUser() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, input }: { id?: string; input: Partial<SaveUserInput> }) =>
      (
        await apiFetch<{ data: User }>(id ? `/users/${id}` : "/users", {
          method: id ? "PATCH" : "POST",
          body: JSON.stringify(input),
        })
      ).data,
    onSuccess: () => client.invalidateQueries({ queryKey: usersKey }),
  });
}

export function useSetUserActive() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, active }: { id: string; active: boolean }) =>
      (await apiFetch<{ data: User }>(`/users/${id}/${active ? "activate" : "deactivate"}`, { method: "POST" })).data,
    onSuccess: () => client.invalidateQueries({ queryKey: usersKey }),
  });
}

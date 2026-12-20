"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { meKey } from "@/features/auth/api";
import { apiFetch } from "@/lib/api/client";
import type { Schema } from "@/lib/api/types";

export type Company = Schema<"CompanyResource">;
export type UpdateCompanyInput = Schema<"UpdateCompanyRequest">;

const companyKey = ["company"] as const;

export function useCompany() {
  return useQuery({
    queryKey: companyKey,
    queryFn: async () => (await apiFetch<{ data: Company }>("/company")).data,
  });
}

export function useUpdateCompany() {
  const client = useQueryClient();
  return useMutation({
    mutationFn: async (input: UpdateCompanyInput) =>
      (await apiFetch<{ data: Company }>("/company", { method: "PATCH", body: JSON.stringify(input) })).data,
    onSuccess: (company) => {
      client.setQueryData(companyKey, company);
      client.invalidateQueries({ queryKey: meKey });
    },
  });
}

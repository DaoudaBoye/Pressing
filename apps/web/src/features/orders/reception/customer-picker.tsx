"use client";

import { Phone, Search, UserPlus, X } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Dialog } from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { useSession } from "@/features/auth/session";
import { useCustomers, type Customer } from "@/features/customers/api";
import { CustomerDialogContent } from "@/features/customers/customer-dialog";
import { formatPhone } from "@/lib/format";
import { useDebouncedValue } from "@/lib/use-debounced-value";

/** Étape 1 : retrouver le client (nom ou quelques chiffres) ou le créer sans quitter la réception. */
export function CustomerPicker({
  customer,
  onChange,
  error,
}: {
  customer: Customer | null;
  onChange: (customer: Customer | null) => void;
  error?: string;
}) {
  const { can, readOnly } = useSession();
  const [search, setSearch] = useState("");
  const [creating, setCreating] = useState(false);
  const debounced = useDebouncedValue(search.trim());
  const results = useCustomers(debounced.length >= 2 ? debounced : "", false);
  const matches = debounced.length >= 2 ? (results.data?.pages[0]?.data.slice(0, 6) ?? []) : [];
  const digits = search.replace(/\D/g, "");

  return (
    <Card>
      <CardHeader>
        <CardTitle>1. Client</CardTitle>
      </CardHeader>
      <CardContent className="space-y-3">
        {customer ? (
          <div className="border-accent bg-accent-soft/40 flex items-center justify-between gap-3 rounded-lg border px-4 py-3">
            <div>
              <p className="font-medium">{customer.full_name}</p>
              <p className="text-ink-muted flex items-center gap-1 font-mono text-xs">
                <Phone className="size-3" aria-hidden /> {formatPhone(customer.phone)}
              </p>
              {customer.notes && <p className="text-ink-muted mt-1 text-xs">{customer.notes}</p>}
            </div>
            <Button variant="ghost" size="sm" onClick={() => onChange(null)}>
              <X aria-hidden /> Changer
            </Button>
          </div>
        ) : (
          <>
            <div className="flex gap-2">
              <div className="relative flex-1">
                <Search
                  className="text-ink-faint pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                  aria-hidden
                />
                <Input
                  type="search"
                  autoFocus
                  aria-label="Rechercher le client"
                  aria-invalid={!!error}
                  placeholder="Nom ou numéro (ex. 77 12…)"
                  className="pl-9"
                  value={search}
                  onChange={(event) => setSearch(event.target.value)}
                />
              </div>
              {can("customers.manage") && !readOnly && (
                <Button variant="secondary" onClick={() => setCreating(true)}>
                  <UserPlus aria-hidden /> Nouveau client
                </Button>
              )}
            </div>
            {error && <p className="text-danger text-xs">{error}</p>}
            {debounced.length >= 2 &&
              (results.isPending ? (
                <p className="text-ink-muted text-sm">Recherche…</p>
              ) : matches.length === 0 ? (
                <p className="text-ink-muted text-sm">Aucun client trouvé. Créez sa fiche avec « Nouveau client ».</p>
              ) : (
                <ul className="divide-border border-border divide-y rounded-lg border" aria-label="Clients trouvés">
                  {matches.map((match) => (
                    <li key={match.id}>
                      <button
                        type="button"
                        className="hover:bg-subtle flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left"
                        onClick={() => onChange(match)}
                      >
                        <span className="font-medium">{match.full_name}</span>
                        <span className="text-ink-muted font-mono text-xs">{formatPhone(match.phone)}</span>
                      </button>
                    </li>
                  ))}
                </ul>
              ))}
          </>
        )}
      </CardContent>

      <Dialog open={creating} onOpenChange={setCreating}>
        {creating && (
          <CustomerDialogContent
            initial={digits.length >= 8 ? { phone: search.trim() } : { full_name: search.trim() }}
            onDone={() => setCreating(false)}
            onSaved={onChange}
          />
        )}
      </Dialog>
    </Card>
  );
}

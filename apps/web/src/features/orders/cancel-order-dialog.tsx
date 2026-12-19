"use client";

import { useState } from "react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Field } from "@/components/ui/field";
import { Textarea } from "@/components/ui/input";
import { ApiError } from "@/lib/api/client";
import { notifyError } from "@/lib/forms";
import { useCancelOrder, type Order } from "./api";

export function CancelOrderDialogContent({ order, onDone }: { order: Order; onDone: () => void }) {
  const cancel = useCancelOrder(order.id);
  const [reason, setReason] = useState("");
  const [error, setError] = useState<string>();

  const submit = async () => {
    try {
      await cancel.mutateAsync(reason.trim());
      toast.success(`Commande ${order.number} annulée.`);
      onDone();
    } catch (err) {
      if (err instanceof ApiError && err.fieldError("reason")) setError(err.fieldError("reason"));
      else notifyError(err);
    }
  };

  return (
    <DialogContent
      title={`Annuler la commande ${order.number}`}
      description="La commande reste visible avec le motif et votre nom. Cette action ne peut pas être défaite."
    >
      <DialogBody>
        <Field label="Motif de l'annulation" htmlFor="cancel-reason" error={error}>
          <Textarea
            id="cancel-reason"
            rows={3}
            autoFocus
            maxLength={255}
            aria-invalid={!!error}
            value={reason}
            onChange={(event) => setReason(event.target.value)}
          />
        </Field>
      </DialogBody>
      <DialogFooter>
        <Button variant="secondary" onClick={onDone}>
          Garder la commande
        </Button>
        <Button variant="danger" disabled={reason.trim().length < 3 || cancel.isPending} onClick={submit}>
          {cancel.isPending ? "Annulation…" : "Annuler la commande"}
        </Button>
      </DialogFooter>
    </DialogContent>
  );
}

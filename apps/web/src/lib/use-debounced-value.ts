"use client";

import { useEffect, useState } from "react";

/** Valeur retardée : évite une requête API à chaque frappe dans un champ de recherche. */
export function useDebouncedValue<T>(value: T, delay = 300): T {
  const [debounced, setDebounced] = useState(value);
  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), delay);
    return () => clearTimeout(timer);
  }, [value, delay]);
  return debounced;
}

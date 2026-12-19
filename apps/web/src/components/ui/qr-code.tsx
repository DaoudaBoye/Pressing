import QRCode from "qrcode";
import { useMemo } from "react";
import { cn } from "@/lib/utils";

/**
 * QR code en SVG (vectoriel : net à l'impression thermique comme à l'écran).
 * Généré localement, sans service externe.
 */
export function QrCode({ value, label, className }: { value: string; label: string; className?: string }) {
  const { size, path } = useMemo(() => {
    const { modules } = QRCode.create(value, { errorCorrectionLevel: "M" });
    let d = "";
    for (let y = 0; y < modules.size; y++) {
      for (let x = 0; x < modules.size; x++) {
        if (modules.get(x, y)) d += `M${x + 2} ${y + 2}h1v1h-1z`;
      }
    }
    return { size: modules.size + 4, path: d };
  }, [value]);

  return (
    <svg
      viewBox={`0 0 ${size} ${size}`}
      role="img"
      aria-label={label}
      shapeRendering="crispEdges"
      className={cn("bg-white", className)}
    >
      <path d={path} fill="#000" />
    </svg>
  );
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain;

/** Unité de facturation d'un article : à la pièce, ou au poids (linge au kilo). */
enum PricingUnit: string
{
    case Piece = 'piece';
    case Kilogram = 'kg';

    public function label(): string
    {
        return match ($this) {
            self::Piece => 'À la pièce',
            self::Kilogram => 'Au kilo',
        };
    }

    /** Montant d'une quantité au prix unitaire donné, arrondi au franc supérieur pour le poids. */
    public function amount(int $unitPrice, int $quantity, ?int $grams): int
    {
        return match ($this) {
            self::Piece => $unitPrice * $quantity,
            self::Kilogram => intdiv($unitPrice * (int) $grams + 999, 1000),
        };
    }
}

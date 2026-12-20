<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain;

enum OptionPricing: string
{
    /** Montant XOF ajouté au prix de l'article. */
    case Fixed = 'fixed';
    /** Pourcentage du prix de l'article (ex. express +50 %). */
    case Percent = 'percent';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Montant fixe',
            self::Percent => 'Pourcentage du prix',
        };
    }

    /** Supplément pour un article au prix donné, arrondi au franc supérieur. */
    public function surcharge(int $amount, int $articlePrice): int
    {
        return match ($this) {
            self::Fixed => $amount,
            self::Percent => intdiv($articlePrice * $amount + 99, 100),
        };
    }
}

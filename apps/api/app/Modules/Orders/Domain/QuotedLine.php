<?php

declare(strict_types=1);

namespace App\Modules\Orders\Domain;

use App\Modules\Catalog\Domain\PricingUnit;
use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\Service;

/**
 * Ligne chiffrée. À la pièce : (prix + options par pièce) × quantité.
 * Au kilo : prix au kilo × poids (arrondi au franc supérieur) + options sur le sac.
 */
final readonly class QuotedLine
{
    /** @param list<QuotedOption> $options */
    public function __construct(
        public ArticleType $article,
        public Service $service,
        public int $quantity,
        public int $unitPrice,
        public array $options,
        public ?string $notes,
        public PricingUnit $unit = PricingUnit::Piece,
        public ?int $weightGrams = null,
    ) {}

    /** Montant avant options : prix × quantité, ou prix au kilo × poids. */
    public function baseAmount(): int
    {
        return $this->unit->amount($this->unitPrice, $this->quantity, $this->weightGrams);
    }

    /** Suppléments des options : par pièce (à la pièce) ou pour le sac (au kilo). */
    public function optionsAmount(): int
    {
        return array_sum(array_map(fn (QuotedOption $option) => $option->unitSurcharge, $this->options));
    }

    public function total(): int
    {
        return $this->unit === PricingUnit::Kilogram
            ? $this->baseAmount() + $this->optionsAmount()
            : ($this->unitPrice + $this->optionsAmount()) * $this->quantity;
    }
}

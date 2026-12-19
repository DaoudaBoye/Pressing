<?php

declare(strict_types=1);

namespace App\Modules\Orders\Domain;

use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\Service;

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
    ) {}

    /** Suppléments des options, par pièce. */
    public function optionsAmount(): int
    {
        return array_sum(array_map(fn (QuotedOption $option) => $option->unitSurcharge, $this->options));
    }

    public function total(): int
    {
        return ($this->unitPrice + $this->optionsAmount()) * $this->quantity;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Orders\Domain;

use App\Modules\Catalog\Models\ServiceOption;

final readonly class QuotedOption
{
    public function __construct(
        public ServiceOption $option,
        public int $unitSurcharge,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Domain\QuotedLine;
use App\Modules\Orders\Domain\QuotedOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property QuotedLine $resource */
final class QuotedLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $line = $this->resource;

        return [
            'article_name' => $line->article->name,
            'service_name' => $line->service->name,
            'quantity' => $line->quantity,
            'unit_price' => $line->unitPrice,
            /** Suppléments des options, par pièce (XOF). */
            'options_amount' => $line->optionsAmount(),
            'line_total' => $line->total(),
            'options' => collect($line->options)->map(fn (QuotedOption $option): array => [
                'name' => $option->option->name,
                'unit_surcharge' => $option->unitSurcharge,
            ])->values(),
        ];
    }
}

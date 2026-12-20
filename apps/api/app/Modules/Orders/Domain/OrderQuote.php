<?php

declare(strict_types=1);

namespace App\Modules\Orders\Domain;

use App\Modules\Catalog\Domain\PriceList;
use App\Modules\Catalog\Domain\PricingUnit;
use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceOption;
use App\Modules\Organization\Models\Agency;
use Illuminate\Validation\ValidationException;

/**
 * Calcule le prix d'une commande à partir de la grille tarifaire de l'agence.
 * Seul le serveur fixe les prix : le client n'envoie que des références et des quantités.
 */
final readonly class OrderQuote
{
    public function __construct(private PriceList $priceList) {}

    /**
     * @param  list<array{article_type_id: string, service_id: string, quantity: int, weight_grams?: ?int, option_ids?: list<string>, notes?: ?string}>  $lines
     * @return array{lines: list<QuotedLine>, subtotal: int, discount_amount: int, total: int, turnaround_hours: int}
     */
    public function __invoke(Agency $agency, array $lines, int $discount = 0): array
    {
        $articles = ArticleType::query()->whereIn('public_id', array_column($lines, 'article_type_id'))->get()->keyBy('public_id');
        $services = Service::query()->whereIn('public_id', array_column($lines, 'service_id'))->get()->keyBy('public_id');
        $optionIds = collect($lines)->flatMap(fn (array $line) => $line['option_ids'] ?? [])->unique()->values()->all();
        $options = ServiceOption::query()->whereIn('public_id', $optionIds)->get()->keyBy('public_id');
        $grid = $this->priceList->current($agency);

        $errors = [];
        $quoted = [];
        $turnaround = 0;
        foreach ($lines as $index => $line) {
            $article = $articles[$line['article_type_id']] ?? null;
            $service = $services[$line['service_id']] ?? null;
            if (! $article?->is_active) {
                $errors["lines.{$index}.article_type_id"] = 'Cet article n\'est plus proposé.';

                continue;
            }
            if (! $service?->is_active) {
                $errors["lines.{$index}.service_id"] = 'Cette prestation n\'est plus proposée.';

                continue;
            }

            $entry = $grid[$article->id.':'.$service->id] ?? null;
            $price = $entry === null ? null : ($entry['has_agency_price'] ? $entry['agency_price'] : $entry['default_price']);
            if ($price === null) {
                $errors["lines.{$index}.service_id"] = "Aucun prix pour « {$article->name} · {$service->name} » dans cette agence.";

                continue;
            }

            $byWeight = $article->pricing_unit === PricingUnit::Kilogram;
            $grams = $byWeight ? (int) ($line['weight_grams'] ?? 0) : null;
            if ($byWeight && $grams <= 0) {
                $errors["lines.{$index}.weight_grams"] = "Indiquez le poids pesé pour « {$article->name} ».";

                continue;
            }
            $quantity = $byWeight ? 1 : $line['quantity'];
            // Les options en % s'appliquent au prix de la pièce, ou au montant du sac pour le linge au kilo.
            $optionBase = $byWeight ? $article->pricing_unit->amount($price, 1, $grams) : $price;

            $lineOptions = [];
            foreach (array_values(array_unique($line['option_ids'] ?? [])) as $optionId) {
                $option = $options[$optionId] ?? null;
                if (! $option?->is_active) {
                    $errors["lines.{$index}.option_ids"] = 'Une option choisie n\'est plus proposée.';

                    continue 2;
                }
                $lineOptions[] = new QuotedOption($option, $option->pricing->surcharge($option->amount, $optionBase));
            }

            $quoted[] = new QuotedLine($article, $service, $quantity, $price, $lineOptions, $line['notes'] ?? null, $article->pricing_unit, $grams);
            $turnaround = max($turnaround, $service->default_turnaround_hours);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $subtotal = array_sum(array_map(fn (QuotedLine $line) => $line->total(), $quoted));
        if ($discount > $subtotal) {
            throw ValidationException::withMessages(['discount_amount' => 'La remise ne peut pas dépasser le montant de la commande.']);
        }

        return [
            'lines' => $quoted,
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'total' => $subtotal - $discount,
            'turnaround_hours' => $turnaround,
        ];
    }
}

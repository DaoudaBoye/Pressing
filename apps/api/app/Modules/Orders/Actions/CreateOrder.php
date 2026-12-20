<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Domain\OrderNumbers;
use App\Modules\Orders\Domain\OrderQuote;
use App\Modules\Orders\Domain\QuotedLine;
use App\Modules\Orders\Domain\QuotedOption;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Réception d'une commande au comptoir : prix calculés par le serveur, numéro attribué,
 * une étiquette par pièce, le tout dans une seule transaction.
 */
final readonly class CreateOrder
{
    public function __construct(
        private OrderQuote $quote,
        private OrderNumbers $numbers,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array{lines: list<array{article_type_id: string, service_id: string, quantity: int, weight_grams?: ?int, option_ids?: list<string>, notes?: ?string}>, discount_amount?: ?int, discount_reason?: ?string, promised_at?: ?string, notes?: ?string}  $data
     */
    public function __invoke(User $actor, Agency $agency, Customer $customer, array $data): Order
    {
        $discount = (int) ($data['discount_amount'] ?? 0);
        $quote = ($this->quote)($agency, $data['lines'], $discount);

        $order = DB::transaction(function () use ($actor, $agency, $customer, $data, $quote, $discount) {
            $order = Order::query()->create([
                'number' => $this->numbers->next($agency),
                'agency_id' => $agency->id,
                'customer_id' => $customer->id,
                'subtotal' => $quote['subtotal'],
                'discount_amount' => $discount,
                'discount_reason' => $discount > 0 ? ($data['discount_reason'] ?? null) : null,
                'total' => $quote['total'],
                'promised_at' => isset($data['promised_at'])
                    ? CarbonImmutable::parse($data['promised_at'])
                    : self::defaultPromise($quote['turnaround_hours']),
                'notes' => $data['notes'] ?? null,
                'tracking_token' => Str::random(40),
                'created_by' => $actor->id,
            ]);

            $piece = 0;
            foreach ($quote['lines'] as $position => $line) {
                $orderLine = $order->lines()->create([
                    'position' => $position + 1,
                    'article_type_id' => $line->article->id,
                    'service_id' => $line->service->id,
                    'article_name' => $line->article->name,
                    'service_name' => $line->service->name,
                    'quantity' => $line->quantity,
                    'pricing_unit' => $line->unit->value,
                    'weight_grams' => $line->weightGrams,
                    'unit_price' => $line->unitPrice,
                    'options_amount' => $line->optionsAmount(),
                    'line_total' => $line->total(),
                    'notes' => $line->notes,
                ]);
                $orderLine->options()->createMany(array_map(fn (QuotedOption $option) => [
                    'service_option_id' => $option->option->id,
                    'name' => $option->option->name,
                    'pricing' => $option->option->pricing,
                    'rate' => $option->option->amount,
                    'unit_surcharge' => $option->unitSurcharge,
                ], $line->options));

                for ($i = 0; $i < $line->quantity; $i++) {
                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'order_line_id' => $orderLine->id,
                        'code' => sprintf('%s-%02d', $order->number, ++$piece),
                    ]);
                }
            }

            return $order;
        });

        $this->audit->record('order.created', $order, [
            'number' => $order->number,
            'agency' => $agency->code,
            'customer' => $customer->full_name,
            'pieces' => array_sum(array_map(fn (QuotedLine $line) => $line->quantity, $quote['lines'])),
            'total' => $order->total,
            'discount_amount' => $discount ?: null,
            'discount_reason' => $order->discount_reason,
        ]);

        return $order;
    }

    /**
     * Retrait proposé : délai le plus long des prestations, arrondi à 18 h le jour dit
     * (heure de Dakar), pour annoncer une date simple au client.
     */
    public static function defaultPromise(int $turnaroundHours): CarbonImmutable
    {
        return CarbonImmutable::now('Africa/Dakar')
            ->addHours(max($turnaroundHours, 1))
            ->setTime(18, 0)
            ->utc();
    }
}

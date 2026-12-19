<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Actions\CancelOrder;
use App\Modules\Orders\Actions\CreateOrder;
use App\Modules\Orders\Domain\OrderQuote;
use App\Modules\Orders\Domain\OrderStatus;
use App\Modules\Orders\Http\Requests\CancelOrderRequest;
use App\Modules\Orders\Http\Requests\CreateOrderRequest;
use App\Modules\Orders\Http\Requests\QuoteOrderRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Http\Resources\OrderSummaryResource;
use App\Modules\Orders\Http\Resources\QuotedLineResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;

final class OrderController
{
    /**
     * Commandes des agences de l'employé, les plus récentes d'abord.
     *
     * Paramètres : `search` (numéro, nom ou téléphone du client), `status`, `agency`, `customer`, `per_page`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Order::class);
        $request->validate(['status' => ['nullable', new Enum(OrderStatus::class)]]);

        $orders = Order::query()
            ->visibleTo($this->actor($request))
            ->with(['customer', 'agency'])
            ->withCount('items')
            ->when($request->string('search')->trim()->toString(), fn (Builder $q, string $search) => $q->search($search))
            ->when($request->string('status')->toString(), fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($request->string('agency')->toString(), fn (Builder $q, string $agency) => $q->whereHas(
                'agency', fn (Builder $a) => $a->where('public_id', $agency),
            ))
            ->when($request->string('customer')->toString(), fn (Builder $q, string $customer) => $q->whereHas(
                'customer', fn (Builder $c) => $c->where('public_id', $customer),
            ))
            ->orderByDesc('id')
            ->cursorPaginate(min($request->integer('per_page', 25), 100));

        return OrderSummaryResource::collection($orders);
    }

    /** Calcul du prix avant validation, selon la grille de l'agence. Rien n'est enregistré. */
    public function quote(QuoteOrderRequest $request, OrderQuote $quote): JsonResponse
    {
        $agency = $this->agency($request);
        $result = $quote($agency, $request->validated('lines'), (int) $request->validated('discount_amount', 0));

        return response()->json(['data' => [
            'lines' => QuotedLineResource::collection($result['lines']),
            'subtotal' => $result['subtotal'],
            'discount_amount' => $result['discount_amount'],
            'total' => $result['total'],
            /** Date de retrait proposée par défaut. */
            'promised_at' => CreateOrder::defaultPromise($result['turnaround_hours'])->toIso8601String(),
        ]]);
    }

    public function store(CreateOrderRequest $request, CreateOrder $create): JsonResponse
    {
        $customer = Customer::query()->where('public_id', $request->validated('customer_id'))->firstOrFail();
        if ($customer->archived_at !== null) {
            throw ValidationException::withMessages(['customer_id' => 'Ce client est archivé : restaurez-le avant de prendre sa commande.']);
        }

        $order = $create($this->actor($request), $this->agency($request), $customer, $request->validated());

        return (new OrderResource($this->loaded($order)))->response()->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($this->loaded($order));
    }

    public function cancel(CancelOrderRequest $request, Order $order, CancelOrder $cancel): OrderResource
    {
        return new OrderResource($this->loaded($cancel($this->actor($request), $order, $request->validated('reason'))));
    }

    private function loaded(Order $order): Order
    {
        return $order->load(['customer', 'agency', 'author', 'canceller', 'lines.options', 'items']);
    }

    /** Agence de dépôt : active et parmi celles de l'employé. */
    private function agency(Request $request): Agency
    {
        $agency = Agency::query()
            ->where('public_id', $request->input('agency_id'))
            ->visibleTo($this->actor($request))
            ->where('is_active', true)
            ->first();

        if ($agency === null) {
            throw ValidationException::withMessages(['agency_id' => 'Vous ne pouvez pas prendre de commande pour cette agence.']);
        }

        return $agency;
    }

    private function actor(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}

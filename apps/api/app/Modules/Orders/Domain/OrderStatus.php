<?php

declare(strict_types=1);

namespace App\Modules\Orders\Domain;

/** Cycle de vie d'une commande (et de chacune de ses pièces). */
enum OrderStatus: string
{
    case Received = 'received';
    case InProgress = 'in_progress';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Reçue',
            self::InProgress => 'En traitement',
            self::Ready => 'Prête',
            self::Delivered => 'Retirée',
            self::Cancelled => 'Annulée',
        };
    }

    /** Une commande ne s'annule que tant que le travail n'a pas commencé. */
    public function isCancellable(): bool
    {
        return $this === self::Received;
    }
}

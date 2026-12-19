<?php

declare(strict_types=1);

namespace App\Core\Money;

use InvalidArgumentException;
use JsonSerializable;

/**
 * Montant immuable en unités entières de la devise (le franc CFA XOF n'a pas de subdivision).
 */
final readonly class Money implements JsonSerializable
{
    private function __construct(
        public int $amount,
        public string $currency,
    ) {}

    public static function of(int $amount, string $currency = 'XOF'): self
    {
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException("Devise invalide : {$currency}");
        }

        return new self($amount, $currency);
    }

    public static function zero(string $currency = 'XOF'): self
    {
        return self::of(0, $currency);
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount - $other->amount, $this->currency);
    }

    public function times(int $quantity): self
    {
        return new self($this->amount * $quantity, $this->currency);
    }

    public function negate(): self
    {
        return new self(-$this->amount, $this->currency);
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function isNegative(): bool
    {
        return $this->amount < 0;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amount === $other->amount;
    }

    /** Format d'affichage sénégalais : « 12 500 FCFA ». */
    public function format(): string
    {
        $formatted = number_format(abs($this->amount), 0, ',', "\u{202F}");
        $sign = $this->amount < 0 ? '-' : '';
        $symbol = $this->currency === 'XOF' ? 'FCFA' : $this->currency;

        return "{$sign}{$formatted}\u{00A0}{$symbol}";
    }

    /** @return array{amount:int, currency:string} */
    public function jsonSerialize(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException("Devises différentes : {$this->currency} et {$other->currency}");
        }
    }
}

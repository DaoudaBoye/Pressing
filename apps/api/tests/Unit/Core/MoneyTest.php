<?php

declare(strict_types=1);

use App\Core\Money\Money;

it('adds and subtracts amounts in the same currency', function () {
    $total = Money::of(12_500)->plus(Money::of(2_000))->minus(Money::of(500));

    expect($total->amount)->toBe(14_000)->and($total->currency)->toBe('XOF');
});

it('refuses to mix currencies', function () {
    Money::of(100, 'XOF')->plus(Money::of(100, 'EUR'));
})->throws(InvalidArgumentException::class);

it('formats amounts in FCFA', function () {
    expect(Money::of(1_250_000)->format())->toBe("1\u{202F}250\u{202F}000\u{00A0}FCFA")
        ->and(Money::of(-500)->format())->toBe("-500\u{00A0}FCFA");
});

it('is immutable', function () {
    $price = Money::of(1_000);
    $price->times(3);

    expect($price->amount)->toBe(1_000);
});

<?php

declare(strict_types=1);

namespace App\Core\Support;

/**
 * Normalise un numéro de téléphone au format E.164, avec le Sénégal (+221) par défaut.
 * « 77 123 45 67 » => « +221771234567 ».
 */
final class PhoneNumber
{
    public static function normalize(?string $input, string $defaultCountryCode = '221'): ?string
    {
        if ($input === null || trim($input) === '') {
            return null;
        }

        $digits = preg_replace('/[^\d+]/', '', $input) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = '+'.substr($digits, 2);
        }

        if (str_starts_with($digits, '+')) {
            $normalized = '+'.preg_replace('/\D/', '', substr($digits, 1));
        } elseif (strlen($digits) === 9) {
            $normalized = '+'.$defaultCountryCode.$digits;
        } elseif (str_starts_with($digits, $defaultCountryCode)) {
            $normalized = '+'.$digits;
        } else {
            $normalized = '+'.$digits;
        }

        return preg_match('/^\+\d{8,15}$/', $normalized) === 1 ? $normalized : null;
    }

    public static function isEmail(string $identifier): bool
    {
        return str_contains($identifier, '@');
    }
}

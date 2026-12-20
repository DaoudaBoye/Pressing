<?php

declare(strict_types=1);

namespace App\Modules\Platform\Domain;

enum PlatformRole: string
{
    case SuperAdmin = 'super_admin';
    case Support = 'support';
    case Finance = 'finance';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrateur',
            self::Support => 'Support',
            self::Finance => 'Finance SaaS',
        };
    }

    public function canManageTenants(): bool
    {
        return $this === self::SuperAdmin;
    }
}

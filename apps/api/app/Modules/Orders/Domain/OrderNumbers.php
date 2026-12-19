<?php

declare(strict_types=1);

namespace App\Modules\Orders\Domain;

use App\Modules\Organization\Models\Agency;
use Illuminate\Support\Facades\DB;

/**
 * Numérotation continue par agence : PLT-00001, PLT-00002…
 * L'incrément est atomique (INSERT … ON CONFLICT), sans doublon même au comptoir chargé.
 */
final class OrderNumbers
{
    public function next(Agency $agency): string
    {
        $row = DB::selectOne(
            'INSERT INTO order_sequences (tenant_id, agency_id, last_number) VALUES (?, ?, 1)
             ON CONFLICT (tenant_id, agency_id) DO UPDATE SET last_number = order_sequences.last_number + 1
             RETURNING last_number',
            [$agency->tenant_id, $agency->id],
        );

        return sprintf('%s-%05d', $agency->code, $row->last_number);
    }
}

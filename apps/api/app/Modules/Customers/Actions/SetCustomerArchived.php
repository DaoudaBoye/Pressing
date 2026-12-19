<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Customers\Models\Customer;

/** Archiver masque le client des recherches sans effacer son historique. */
final readonly class SetCustomerArchived
{
    public function __construct(private AuditLogger $audit) {}

    public function __invoke(Customer $customer, bool $archived): Customer
    {
        if ($archived === ($customer->archived_at !== null)) {
            return $customer;
        }

        $customer->forceFill(['archived_at' => $archived ? now() : null])->save();
        $this->audit->record($archived ? 'customer.archived' : 'customer.restored', $customer);

        return $customer;
    }
}

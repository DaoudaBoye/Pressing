<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Customers\Models\Customer;

final readonly class SaveCustomer
{
    public function __construct(private AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function __invoke(array $data, ?Customer $customer = null): Customer
    {
        $creating = $customer === null;
        $customer ??= new Customer;
        $customer->fill($data)->save();

        $this->audit->record(
            $creating ? 'customer.created' : 'customer.updated',
            $customer,
            $creating ? ['full_name' => $customer->full_name, 'phone' => $customer->phone] : AuditLogger::diff($customer),
        );

        return $customer;
    }
}

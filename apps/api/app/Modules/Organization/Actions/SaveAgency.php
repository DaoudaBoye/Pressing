<?php

declare(strict_types=1);

namespace App\Modules\Organization\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Organization\Models\Agency;

final readonly class SaveAgency
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{code?: string, name?: string, phone?: ?string, address?: ?string, is_active?: bool}  $data
     */
    public function __invoke(array $data, ?Agency $agency = null): Agency
    {
        $creating = $agency === null;
        $agency ??= new Agency(['is_active' => true]);
        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }
        $agency->fill($data)->save();

        $this->audit->record(
            $creating ? 'agency.created' : 'agency.updated',
            $agency,
            $creating ? ['code' => $agency->code, 'name' => $agency->name] : AuditLogger::diff($agency),
        );

        return $agency;
    }
}

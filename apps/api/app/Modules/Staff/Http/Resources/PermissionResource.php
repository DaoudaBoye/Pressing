<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Resources;

use App\Modules\Staff\Domain\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Permission du catalogue, avec son libellé et son groupe d'affichage.
 *
 * @property-read Permission $resource
 */
final class PermissionResource extends JsonResource
{
    /** @return array<string, string> */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource->value,
            'label' => $this->resource->label(),
            'group' => $this->resource->group(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Core\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Création / modification d'un élément du catalogue (article, prestation, option), avec audit.
 * Les éléments ne sont jamais supprimés : ils sont désactivés, car les commandes y font référence.
 */
final readonly class SaveCatalogEntry
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @template T of Model
     *
     * @param  T  $entry
     * @param  array<string, mixed>  $data
     * @return T
     */
    public function __invoke(Model $entry, array $data, string $auditPrefix): Model
    {
        $creating = ! $entry->exists;
        $entry->fill($data)->save();

        $this->audit->record(
            $auditPrefix.($creating ? '.created' : '.updated'),
            $entry,
            $creating ? ['name' => $entry->getAttribute('name')] : AuditLogger::diff($entry),
        );

        return $entry;
    }
}

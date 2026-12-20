<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Catalog\Domain\PricingUnit;
use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Catalogue de départ proposé à une nouvelle entreprise : articles et prestations courants
 * au Sénégal, SANS prix (les tarifs sont propres à chaque pressing et saisis par lui).
 */
final readonly class ImportStarterCatalog
{
    /** @var array<string, list<string>> */
    public const ARTICLES = [
        'Hauts' => ['Chemise', 'Polo / T-shirt', 'Veste', 'Blouse', 'Pull'],
        'Bas' => ['Pantalon', 'Jupe', 'Short'],
        'Tenues' => ['Costume 2 pièces', 'Costume 3 pièces', 'Robe', 'Robe de soirée', 'Robe de mariée', 'Manteau'],
        'Tenues traditionnelles' => ['Grand boubou', 'Boubou simple', 'Kaftan', 'Taille basse', 'Tenue brodée'],
        'Linge de maison' => ['Drap', 'Housse de couette', 'Couverture', 'Rideau', 'Nappe', 'Serviette'],
        'Accessoires' => ['Cravate', 'Foulard', 'Casquette / chapeau'],
    ];

    /** @var list<string> Articles facturés au poids */
    public const BY_WEIGHT = ['Linge au kilo'];

    /** @var array<string, int> Prestation => délai proposé en heures */
    public const SERVICES = [
        'Lavage et repassage' => 48,
        'Nettoyage à sec' => 72,
        'Repassage seul' => 24,
        'Lavage seul' => 48,
    ];

    public function __construct(private AuditLogger $audit) {}

    public function __invoke(): void
    {
        if (ArticleType::query()->exists() || Service::query()->exists()) {
            throw ValidationException::withMessages([
                'catalog' => 'Le catalogue de départ ne peut être importé que dans un catalogue vide.',
            ]);
        }

        DB::transaction(function () {
            $order = 0;
            foreach (self::ARTICLES as $category => $names) {
                foreach ($names as $name) {
                    ArticleType::query()->create(['name' => $name, 'category' => $category, 'sort_order' => $order++]);
                }
            }

            foreach (self::BY_WEIGHT as $name) {
                ArticleType::query()->create([
                    'name' => $name, 'category' => 'Au kilo', 'sort_order' => $order++, 'pricing_unit' => PricingUnit::Kilogram,
                ]);
            }

            $order = 0;
            foreach (self::SERVICES as $name => $hours) {
                Service::query()->create(['name' => $name, 'default_turnaround_hours' => $hours, 'sort_order' => $order++]);
            }
        });

        $this->audit->record('catalog.starter_imported');
    }
}

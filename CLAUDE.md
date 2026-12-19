# Conventions du projet Pressing

Lire le README pour la structure et les commandes. Règles non négociables :

- **Multi-tenant** : ne jamais accepter de `tenant_id` venant du client. Le tenant vient de l'utilisateur authentifié (`TenantContext`). Toute table métier a `tenant_id` et des clés étrangères composites `(tenant_id, x_id)`. Toute nouvelle route métier doit être couverte par la suite `tests/Isolation`.
- **Finances** : paiements, mouvements de caisse et dépenses ne sont jamais modifiés ni supprimés ; une erreur se corrige par une écriture d'annulation. Montants en XOF entiers (`App\Core\Money\Money`).
- **Backend** : un module = `app/Modules/<Module>` (Actions, Domain, Http/Controllers|Requests|Resources, Models, Policies, Database/Migrations, routes.php, Tests). Contrôleurs `final` et minces : FormRequest → Policy → Action → Resource. `declare(strict_types=1)` partout. Erreurs API au format RFC 9457.
- **Frontend** : code par fonctionnalité dans `src/features/<feature>`, composants partagés dans `src/components`. Types API générés (`npm run api:types`), jamais écrits à la main. Les permissions côté interface ne sont qu'un confort : la sécurité est côté API.
- **Interface** : français, fuseau `Africa/Dakar`, aucune donnée fictive présentée comme réelle.
- **Tests** : `vendor/bin/pest` et `npm run lint && npm run typecheck` doivent passer avant toute PR.

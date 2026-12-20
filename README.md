# Pressing

Plateforme SaaS multi-tenant de gestion de pressing pour le Sénégal et l'Afrique de l'Ouest :
réception des commandes, suivi article par article, production, contrôle qualité, caisse,
paiements (espèces, Wave, Orange Money…), livraisons, stocks et rapports.

Le dossier d'architecture validé (10 livrables) : <https://claude.ai/artifact/YUqFGf61dHyprM7FNJih5N>

## Structure

| Dossier | Contenu |
| --- | --- |
| `apps/api` | API REST Laravel 13 (`/api/v1`), Sanctum, Pest, OpenAPI (Scramble) |
| `apps/web` | Application Next.js 16, React, TypeScript, Tailwind CSS |
| `infra/docker` | Images et scripts d'initialisation pour le développement |
| `docs/adr` | Décisions d'architecture |

## Démarrage rapide (Docker)

```bash
cp apps/api/.env.example apps/api/.env
cp apps/web/.env.example apps/web/.env.local
docker compose up -d
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate
docker compose exec api php artisan platform:create-admin --name="Admin" --email=admin@exemple.sn --password="un-mot-de-passe-long"
```

- Application web : <http://localhost:3000>
- API : <http://localhost:8000/api/v1/health>
- Documentation API (OpenAPI) : <http://localhost:8000/docs/api>

### Après un `git pull`

```bash
docker compose exec api php artisan migrate
docker compose restart web
```

Sous Windows, le serveur web ne voit pas toujours les fichiers modifiés par `git pull` : le redémarrer suffit. Si l'interface reste ancienne, supprimez `apps/web/.next` puis redémarrez `web`.

## Démarrage sans Docker

Prérequis : PHP 8.3+ (pdo_pgsql, redis, intl), Composer, Node 22, PostgreSQL 16+, Redis.

```bash
# API
cd apps/api
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan platform:create-admin --name="Admin" --email=admin@exemple.sn --password="un-mot-de-passe-long"
php artisan serve            # http://localhost:8000

# Web
cd apps/web
npm install
cp .env.example .env.local
npm run dev                  # http://localhost:3000
```

## Premiers pas

1. Console SaaS : <http://localhost:3000/platform/login> avec le compte créé par `platform:create-admin`.
2. « Ouvrir une entreprise » crée l'entreprise, sa première agence, les rôles par défaut et le compte du propriétaire.
3. Le propriétaire se connecte sur <http://localhost:3000/login> (e-mail ou téléphone) et gère ses agences, employés et rôles dans Paramètres.

La base PostgreSQL applique la sécurité au niveau des lignes (RLS) : l'utilisateur applicatif `pressing` ne voit que l'entreprise du contexte courant. Pour inspecter toutes les données, utilisez le superutilisateur `postgres`.

## Qualité

| Commande | Rôle |
| --- | --- |
| `cd apps/api && vendor/bin/pest` | Tests unitaires, fonctionnels et d'architecture (PostgreSQL `pressing_test`) |
| `cd apps/api && vendor/bin/pint` | Formatage PHP |
| `cd apps/web && npm run lint && npm run typecheck` | Lint et types |
| `cd apps/api && vendor/bin/pest --testsuite=Isolation` | Preuves d'isolation entre entreprises (HTTP, Eloquent, RLS, clés composites) |
| `cd apps/web && npm run test:e2e` | Tests Playwright (API démarrée, admin SaaS via `E2E_PLATFORM_EMAIL` / `E2E_PLATFORM_PASSWORD`) |
| `cd apps/web && npm run api:types` | Régénère les types TypeScript depuis la spec OpenAPI |

La CI GitHub Actions exécute l'ensemble à chaque pull request. Une phase n'est close que si la CI est verte.

## Plan de développement

| Phase | Contenu | État |
| --- | --- | --- |
| 0 | Socle : monorepo, Docker, CI, conventions, design system | Livrée |
| 1 | Tenancy, authentification, rôles et permissions, isolation prouvée | En revue (PR #2) |
| 2 | Clients, catalogue et grille tarifaire (par agence, historisée) | En revue (PR #3) |
| 3 | Réception des commandes, tickets et QR codes | En revue |
| 4 | Production et contrôle qualité | À venir |
| 5 | Paiements et caisse | À venir |
| 6 | Notifications SMS et WhatsApp | À venir |
| 7 | Tableaux de bord et rapports | À venir |
| 8 | Abonnements SaaS | À venir |
| 9 | Dépenses, livraisons, stocks, fournisseurs | À venir |
| 10 | Mise en production | À venir |

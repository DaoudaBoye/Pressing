# Web Pressing (Next.js 16)

Voir le README à la racine du dépôt pour l'installation.

- `src/app` : routes (App Router). `(tenant)` = application pressing, `(platform)` = console SaaS (phase 1+).
- `src/features/<feature>` : code par fonctionnalité (hooks API, composants, schémas).
- `src/components` : composants d'interface partagés (design system, layout).
- `src/lib/api` : client HTTP et types générés depuis l'OpenAPI (`npm run api:types`).

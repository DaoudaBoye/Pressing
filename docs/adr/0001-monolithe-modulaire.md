# ADR 0001 — Monolithe modulaire et monorepo

- Statut : accepté (2026-12-19)

## Décision

Une seule API Laravel découpée en modules métier (`app/Modules/*`), chargés par
`App\Core\Modules\ModuleServiceProvider`, et une application Next.js, dans un même dépôt.

## Raisons

Un seul déploiement à exploiter, des transactions simples entre modules du cœur métier
(commande, paiement, caisse), et des frontières de modules qui permettent d'extraire un
service plus tard si le besoin apparaît.

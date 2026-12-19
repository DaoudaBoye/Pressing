# ADR 0002 — Isolation multi-tenant en base partagée

- Statut : accepté (2026-12-19)

## Décision

Base et schéma PostgreSQL partagés, avec cinq verrous indépendants :
contexte tenant résolu côté serveur, global scope Eloquent, règle de validation `TenantExists`,
clés étrangères composites `(tenant_id, id)`, et Row Level Security PostgreSQL.

## Conséquences

L'API se connecte avec un rôle PostgreSQL sans `BYPASSRLS` et positionne `app.tenant_id`
à chaque requête et chaque job. La console SaaS utilise une connexion dédiée.
Une suite de tests d'isolation bloque la CI.

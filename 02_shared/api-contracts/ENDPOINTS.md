# Catalogue des endpoints MATIGO V1

Le catalogue de référence des endpoints Web et Flutter, y compris les méthodes HTTP effectives, les payloads, les permissions et les règles métier, est maintenu dans [`CONTRAT_FRONTEND_WEB_FLUTTER_V1.md`](CONTRAT_FRONTEND_WEB_FLUTTER_V1.md).

Cette page reste volontairement courte afin d'éviter de maintenir deux matrices de routes divergentes. Le contrat frontend est la source canonique pour l'intégration.

Base API : `/api/v1`  
Authentification : `Authorization: Bearer <token>`  
Format de réponse : JSON, enveloppes `success`, `data`, `meta` et erreurs avec `request_id`.  
Idempotence : `Idempotency-Key` sur les mutations portant `matigo.idempotent`.

# Contrat API MATIGO V1

Le contrat complet des routes effectivement enregistrées, des charges utiles principales, des règles d'accès et des conventions pour les clients Web et Flutter se trouve dans :

- [`CONTRAT_FRONTEND_WEB_FLUTTER_V1.md`](CONTRAT_FRONTEND_WEB_FLUTTER_V1.md)
- [`ENDPOINTS.md`](ENDPOINTS.md)
- [`openapi.yaml`](openapi.yaml) — index OpenAPI partiel des principaux schémas ; ne pas le considérer comme une description exhaustive des routes.

Base path : `/api/v1`. Les routes métier utilisent Sanctum Bearer Token, un compte actif et le contrôle RBAC central. Les opérations idempotentes nécessitent `Idempotency-Key`. Les quantités et montants décimaux doivent être transmis comme chaînes afin de préserver la précision PostgreSQL `DECIMAL(15,2)`.

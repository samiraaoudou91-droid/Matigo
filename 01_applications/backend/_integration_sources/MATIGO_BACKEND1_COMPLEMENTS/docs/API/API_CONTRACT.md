# Contrat API v1

Base path: `/api/v1`

## Réponses
Succès: `{ "success": true, "data": ..., "meta": ... }`.
Erreur: `{ "success": false, "message": "...", "errors": ..., "meta": {"request_id": "..."} }`.

## Routes disponibles dans cette livraison
- `GET /health` — disponibilité applicative et connectivité SQL.
- `POST /auth/login` — email, password, device_name facultatif; retourne un bearer token.
- `GET /auth/me` — profil de l'utilisateur authentifié.
- `POST /auth/logout` — révoque le jeton courant.

Les routes métier ne sont pas exposées tant que le circuit métier, les permissions et les schémas de transition ne sont pas validés. Les ajouter prématurément serait dangereux.

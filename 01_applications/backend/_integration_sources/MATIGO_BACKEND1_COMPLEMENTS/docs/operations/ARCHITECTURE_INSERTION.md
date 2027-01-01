# Emplacement dans l'architecture MATIGO

Le backend est un composant frère des deux clients, pas un sous-dossier de l'un d'eux.

```text
MATIGO/
├── backend/        ← contenu de cette archive
├── frontend-web/  ← client web existant
├── mobile/        ← application Flutter existante
├── documentation/
└── infrastructure/
```

Dans l'archive finale, le dossier racine s'appelle `backend`. Extraire le ZIP à la racine du dépôt MATIGO. Si un dossier `backend` existe déjà, le sauvegarder d'abord ; remplacer ensuite son contenu par cette version en conservant séparément les fichiers `.env`, les sauvegardes, journaux et fichiers déposés. Ne jamais placer le backend dans `frontend-web/` ou `mobile/`.

Les clients Web et Flutter communiquent exclusivement avec l'API HTTP du backend. Aucun client ne doit se connecter directement à PostgreSQL.

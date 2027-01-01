# MATIGO — Livraison accélérée V1.0.0

Cette archive rassemble le backend Laravel consolidé, l'interface Web JavaScript responsive, les correctifs de compatibilité PostgreSQL/Laravel, la commande de création du premier administrateur technique et les documents d'installation.

## Démarrage sur le poste WAMP

1. Extraire le dossier `MATIGO` dans `C:\wamp64\www\` (ou dans le répertoire Web utilisé par WAMP).
2. Dans `MATIGO\backend`, copier `.env.example` vers `.env`.
3. Modifier dans `.env` les accès PostgreSQL réels : `DB_HOST`, `DB_PORT`, `DB_DATABASE=matigo`, `DB_USERNAME`, `DB_PASSWORD`. Ne pas mettre de valeurs fictives.
4. Vérifier que PHP 8.2+ et l'extension `pdo_pgsql` sont activés.
5. Ouvrir un terminal dans `MATIGO\backend`, puis exécuter :

```powershell
composer install
php artisan key:generate
php artisan migrate --pretend
php artisan migrate
php artisan matigo:create-admin
```

6. Ouvrir `http://localhost/MATIGO/backend/public/matigo/`.
7. Se connecter avec le compte créé à l'étape 5.
8. Créer les comptes opérationnels avec leurs rôles institutionnels. L'administrateur technique ne possède pas automatiquement les permissions métier.

## Base de données déjà mise à niveau

La base `matigo` a déjà reçu le script `database/patches/MATIGO_MISE_A_NIVEAU_BASE_V1_0_0.sql` et PostgreSQL a confirmé `COMMIT`. Les 12 tables complémentaires ont été vérifiées présentes. Ne pas réexécuter le MPD et ne jamais utiliser `migrate:fresh` ou `db:wipe`.

Les migrations fournies vérifient maintenant l'existence des tables complémentaires avant de les créer. `migrate --pretend` est une étape de contrôle avant leur inscription dans le registre Laravel.

## Configuration métier à faire

Le workflow de demande n'est volontairement pas préconfiguré avec un circuit inventé. Le profil habilité doit saisir les étapes et permissions officiellement confirmées par l'IAI-Cameroun. Les statuts qui autorisent les entrées/sorties de stock doivent également être alignés sur les états réellement employés par l'établissement.

## Limites à annoncer honnêtement

- Interface Web responsive disponible ; aucun client Flutter natif n'est inclus dans cette livraison.
- Le backend et l'interface ont passé des contrôles statiques de syntaxe. L'installation Composer, l'exécution Laravel, les migrations en situation réelle et les appels HTTP doivent encore être vérifiés sur le poste WAMP connecté à la base.
- Ce paquet constitue une livraison académique de démonstration accélérée, pas une certification de mise en production.

Voir `backend/docs/DELIVERY/INSTALLATION_RAPIDE_MATIGO.md`, `backend/docs/API/ENDPOINTS.md` et `backend/docs/DELIVERY/ETAT_LIVRAISON_MATIGO.md`.

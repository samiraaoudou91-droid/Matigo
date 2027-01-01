> **Document historique — périmètre V1.1.** Certaines sections « périmètre non livré » et « résultats vérifiés » décrivent l'état antérieur à l'assemblage complet. Elles ne constituent plus l'état courant. Pour le périmètre livré, les routes, contrats et validations actuels, consulter `../operations/LOT2_LOT3_REPORT.md`, `../operations/FINAL_VALIDATION.md` et `../API/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md`.

# Rapport des corrections — MATIGO Backend V1.1 HARDENED

Date : 25 décembre 2026

## Défauts corrigés dans le socle

| Réf. | Problème initial | Correction livrée |
|---|---|---|
| SEC-01 | Permission inactive encore acceptée | `PermissionChecker` exige `MATIGO_PERMISSION.actif = true` |
| SEC-02 | Middleware de permission non déclaré pour usage futur | Alias `matigo.permission` conservé et documentation de raccordement ; aucune route métier fictive ajoutée |
| SEC-03 | `guarded = []` sur modèles métier | Mass assignment fermé avec `guarded = ['*']` |
| SEC-04 | Durée de rate limit non respectée | Middleware dédié avec fenêtres en secondes, quota par IP, compte et couple compte/IP |
| SEC-05 | E-mails insensibles à la casse sans unicité correspondante | Normalisation à la connexion et index unique sur `LOWER(email)` |
| SEC-06 | Jeton Sanctum wildcard | Capacité restreinte à `matigo:api`, droits métier contrôlés côté serveur |
| ROB-01 | Calcul du stock avec `float` | `DecimalAmount` en centièmes entiers et stockage sous forme décimale exacte |
| ROB-02 | Validation incomplète des paramètres du mouvement | Validation stricte des types, identifiants, quantités, sources et motifs |
| ROB-03 | `quantite_servie` non synchronisée | Trigger PostgreSQL après insertion du mouvement de sortie, dans la même transaction |
| ROB-04 | Sources métier et état d'approbation non vérifiés | Contrôle des sources et liste des statuts autorisés configurable, bloquée par défaut |
| ROB-05 | Ajustements sans justification | Motif obligatoire et permission `stock.adjust` |
| ROB-06 | Stock initial modifiable après mouvements | Trigger d'immuabilité après premier mouvement |
| ROB-07 | Pas de garde-fou d'audit dans le cas stock | Événement `JOURNAL_AUDIT` écrit dans la même transaction |
| ROB-08 | Utilisation incomplète de la clé d'idempotence | Middleware prêt pour les futures routes mutatives JSON |
| WF-01 | Action de workflow pouvant référencer une étape d'un autre workflow | Précontrôle de données et trigger de cohérence dans la migration 000003 |
| DB-01 | Rollback pouvait supprimer des extensions contenant des données | Migrations 000001/000002 refusent le rollback si les tables ne sont pas vides |
| AUD-01 | Journal d’audit modifiable/supprimable en SQL applicatif | Trigger PostgreSQL append-only sur `JOURNAL_AUDIT` |

## Périmètre non livré

La V1 initiale ne contenait pas les cas d'utilisation des modules métier complets. Cette version ne prétend pas les créer artificiellement. Les API de demandes, workflow complet, approvisionnement, commandes, réceptions, patrimoine, affectations, inventaires, maintenance, prêts, documents, communication et notifications doivent encore être conçues, implémentées et testées.

Le mouvement de stock reste non exposé en HTTP, car le dictionnaire de statuts d'approbation et la matrice des habilitations doivent être validés avec l'institution. Le middleware d'idempotence est livré mais doit être attaché aux futures routes mutatives.

## Points de validation obligatoire sur la vraie base

- Exécuter la migration 000003 sur une copie sauvegardée ; elle refuse de continuer s'il existe des e-mails dupliqués en casse, des différences entre `quantite_servie` et le journal de stock ou des actions workflow mal associées.
- Vérifier les triggers PostgreSQL réels.
- Confirmer les valeurs exactes de statuts dans `.env`.
- Distribuer les permissions selon une matrice institutionnelle approuvée ; le seeder ne fait aucune attribution automatique.
- Installer Composer, générer et versionner `composer.lock`, puis exécuter PHPUnit, Pint et les tests d'intégration.

## Résultats réellement vérifiés ici

- 52 fichiers PHP passés par `php -l` sans erreur après correction.
- `composer.json` parsé comme JSON valide.
- Test direct du Value Object décimal : 4 cas valides et 2 cas invalides réussis.
- Inspection statique du raccordement des colonnes avec le MPD fourni.

Non vérifiés : `composer install`, résolution des versions, PHPUnit/Laravel, migrations sur PostgreSQL réel, exécution des triggers, scénarios HTTP, concurrence réelle et audit de déploiement. L'environnement de préparation n'a pas Composer, `pdo_pgsql` ni `mbstring` ; aucun résultat d'exécution Laravel ou PostgreSQL n'est donc revendiqué.

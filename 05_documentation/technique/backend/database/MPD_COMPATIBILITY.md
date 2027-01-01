# Compatibilité avec le MPD MATIGO

Le script `reference/MATIGO_MPD_FINAL_POSTGRESQL.sql` décrit le schéma métier de départ (29 tables). Il est fourni à titre documentaire uniquement et ne doit pas être rejoué sur une base déjà créée.

## Règles impératives

- Ne pas exécuter ce script sur une base MATIGO déjà créée.
- Ne pas lancer `migrate:fresh`, `db:wipe` ou `schema:drop` sur la base existante.
- Les migrations 000001–000003 ajoutent des extensions et protections ; elles ne recréent pas les 29 tables métier.
- Avant migration : sauvegarde vérifiée, inspection de `php artisan migrate:status`, `php artisan migrate --pretend` et validation explicite.
- Les migrations 000001 et 000002 refusent leur rollback si les tables contiennent des données.
- Le compte SQL applicatif doit avoir les droits strictement nécessaires ; séparer le propriétaire du schéma et le compte d'exécution si possible.

## Colonnes et relations confirmées dans le MPD fourni

- `MOUVEMENT_STOCK` possède la clé `id_mouvement_stock`, les colonnes `date_mouvement`, `type_mouvement`, `quantite`, `stock_avant`, `stock_apres`, `motif`, `id_article`, `id_user`, `id_ligne_reception` et `id_ligne_demande`.
- `ARTICLE.stock_initial` et les quantités de stock sont en `DECIMAL(15,2)`.
- `LIGNE_DEMANDE` porte `quantite_approuvee` et `quantite_servie`.
- Les triggers métier du MPD contrôlent le type d'article, la cohérence de la source, les soldes et l'immutabilité des mouvements.
- `UTILISATEUR` porte un rôle principal unique ; les permissions sont étendues via `MATIGO_PERMISSION` et `MATIGO_ROLE_PERMISSION`.

## Apports de la migration 000003

- Index unique sur `LOWER(UTILISATEUR.email)` après contrôle des doublons.
- Refus de modifier `ARTICLE.stock_initial` après le premier mouvement.
- Synchronisation de `LIGNE_DEMANDE.quantite_servie` à chaque sortie liée à une demande.
- Vérification que l'étape d'une action appartient au workflow de son instance.
- Protection append-only de `JOURNAL_AUDIT` : UPDATE/DELETE refusés.
- Précontrôles bloquants si les mouvements historiques et `quantite_servie`, ou les relations workflow existantes, sont incohérents.

## Paramètres non décidables à partir du MPD seul

- Les valeurs finales autorisant la sortie d'une demande et la mise en stock d'une réception ne sont pas contraintes par le MPD. Les variables `MATIGO_STOCK_DEMAND_ALLOWED_STATUSES` et `MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES` restent vides par défaut et bloquent ces opérations jusqu'à validation institutionnelle.
- Les associations entre rôles et permissions doivent provenir de la matrice d'habilitation validée par l'IAI-Cameroun ; le seeder n'attribue aucun droit arbitrairement.
- Le workflow complet (acteurs, ordre, délégations, retours, rejets et clôture) reste à implémenter.

`RESULTAT_INVENTAIRE` est agrégé par catégorie/état ; `MATIGO_INVENTAIRE_BIEN` ajoute le relevé unitaire sans supprimer l'agrégat.

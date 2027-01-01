# MATIGO — Note d'arbitrage et de stabilisation V1.0.0

**Date :** 27 décembre 2026  
**Objet :** Stabiliser le projet sans recommencer le MCD ni le MLD.  
**Statut :** Décision de travail proposée pour verrouiller le périmètre V1.

## 1. Décision directrice

Le MCD et le MLD déjà réalisés sont conservés comme livrables de conception validés dans le parcours du projet. Ils ne sont ni redessinés ni reconstruits.

Pour terminer la première version, le MPD PostgreSQL `MATIGO_MPD_FINAL_POSTGRESQL.sql` devient le **contrat technique de référence de l'implémentation V1**, car les backends ont été conçus autour de ses tables, colonnes, contraintes et déclencheurs.

Les éventuels écarts entre les documents de conception et ce MPD sont traités par une présente note d'arbitrage et par des adaptations applicatives ciblées. Aucun changement de schéma n'est introduit dans cette phase, sauf découverte ultérieure d'un blocage réel impossible à résoudre dans la couche applicative ; un tel cas devra faire l'objet d'une décision explicite et d'une migration additive, jamais d'une refonte du modèle.

## 2. Arbitrages fonctionnels pour la V1

| Sujet | Décision V1 | Traitement technique | Évolution éventuelle |
|---|---|---|---|
| Réceptions directes sans commande | Hors périmètre V1 | L'API exige une commande et une ligne de commande, conformément aux NOT NULL et FK du MPD. Ne pas fabriquer une commande fictive. | Réexaminer en V1.1 si le besoin institutionnel est confirmé. |
| Réceptions partielles | Conservées | Respecter les quantités commandées, reçues et conformes, les contraintes et le déclencheur SQL existants. | Aucune refonte de modèle prévue. |
| Rôles utilisateurs | Un rôle principal par utilisateur | Respecter `UTILISATEUR.id_role`. Le seeder RBAC attribue des permissions au rôle. Si un cumul institutionnel est requis, définir un rôle composite explicite, toujours stocké comme rôle principal unique. | Multi-rôles seulement dans une version ultérieure avec décision de données distincte. |
| Inventaire physique | Inventaire agrégé par catégorie et état | Exploiter `CAMPAGNE_INVENTAIRE`, `RESULTAT_INVENTAIRE` et les données `BIEN`. Calculer les quantités attendues à partir des biens enregistrés et les comparer aux quantités constatées. Ne pas utiliser de table de scan individuel absente du MPD. | Traçabilité individuelle par scan en V1.1 si elle devient indispensable. |
| Mouvements de stock multi-articles | Une ligne de mouvement par article | Une seule requête métier peut accepter plusieurs lignes, mais le service crée un mouvement par article dans une transaction DB atomique. Chaque mouvement référence sa ligne source correspondante. | Aucune table d'en-tête supplémentaire en V1. |
| Précision des quantités | Deux décimales en V1 | Validation stricte au niveau API/service ; rejeter les valeurs ayant plus de deux décimales au lieu de les arrondir silencieusement. Utiliser des chaînes décimales/NUMERIC, pas des flottants binaires pour les calculs métier. | Trois décimales à revoir seulement avec un besoin d'unités fractionnaires confirmé et une migration cohérente. |
| Maintenance | Cycle géré dans les tables existantes | Utiliser `INCIDENT` et `OPERATION_MAINTENANCE` : signalement, planification, réalisation, coûts estimé/réel, clôture via statuts applicatifs contrôlés. Respecter les liens vers `BIEN`, `CATEGORIE` et `RESULTAT_INVENTAIRE`. | Les détails multi-intervenants/pièces détachées peuvent être reportés. |
| Déplacements patrimoniaux | Conserver le modèle existant | Utiliser `AFFECTATION`, `MOUVEMENT_BIEN` et `PRET` selon leur sens métier ; ne pas créer d'historique redondant. | Compléter seulement si une règle de gestion manque réellement. |

## 3. Règles de compatibilité pour les backends

1. Le MPD fourni est le contrat de persistance : noms de tables, colonnes, types, nullabilité, clés et contraintes doivent être respectés.
2. Les modèles Eloquent, repositories, DTO, Form Requests, contrôleurs et services doivent être adaptés au MPD ; on ne modifie pas les fichiers MCD/MLD pour faire disparaître un écart de code.
3. Toute fonctionnalité non représentable sans changer le schéma est soit simplifiée pour la V1, soit explicitement reportée. Aucune donnée fictive ne doit être créée pour contourner une contrainte.
4. Les opérations touchant plusieurs lignes doivent utiliser une transaction, avec verrouillage adapté lorsque les quantités ou disponibilités peuvent être concurrentes.
5. Les contrôles d'autorisation RBAC et les contrôles de propriété/périmètre des données restent obligatoires ; une permission globale ne doit pas être déduite d'une permission personnelle.
6. Les migrations complémentaires éventuelles doivent être additives, réversibles autant que possible et testées sur une base isolée. Interdiction de `migrate:fresh`, `db:wipe`, DROP global ou réexécution du MPD sur une base contenant des données.

## 4. Gouvernance des ZIP et versions

- Les ZIP historiques sont conservés comme archives de provenance ; ils ne sont plus réassemblés individuellement.
- `MATIGO_BACKEND_ASSEMBLED_PREINTEGRATION_V1_0_0.zip` est le candidat de travail consolidé, pas une certification de production.
- Toute correction future est un patch ciblé avec chemin exact, sauvegarde, manifeste et rapport de test.
- Backend 2 reste inchangé au niveau de sa source de référence ; les corrections de compatibilité sont réalisées par adaptation/extension dans le socle lorsque c'est possible.
- Il n'est plus créé de nouveau ZIP pour une correction mineure. Une nouvelle archive n'est produite qu'à un jalon cohérent, avec version, manifeste et empreinte.

## 5. Plan de fin de projet — sans reprise du MCD/MLD

### Étape A — Verrouillage V1
- Appliquer les arbitrages de la présente note.
- Établir une matrice de traçabilité : fonctionnalité → permission → endpoint → table/colonnes MPD → test attendu.
- Marquer les éléments reportés en V1.1.

### Étape B — Audit de compatibilité du code
- Comparer chaque modèle Eloquent et chaque requête au MPD.
- Vérifier les routes réellement enregistrées et éliminer les doublons.
- Vérifier le chargement et l'ordre des seeders, le catalogue RBAC et les rôles.
- Contrôler les transactions, les quantités, les statuts et les références étrangères.

### Étape C — Recette isolée
- Cloner le projet dans un espace de test distinct.
- Installer les dépendances avec le lockfile ; ne pas modifier la copie de travail sans sauvegarde.
- Créer une base PostgreSQL de test vierge et y exécuter les migrations réellement retenues ou un MPD versionné, jamais sur la base réelle.
- Exécuter tests unitaires, tests HTTP, tests RBAC et scénarios métier.
- Produire un rapport qui distingue tests passés, échoués, bloqués et non exécutés.

### Étape D — Interfaces et démonstration
- Stabiliser les contrats API.
- Développer/connecter le frontend Web et Flutter.
- Faire la recette utilisateur par rôle et préparer les scénarios de soutenance.

## 6. Critères de clôture V1

La V1 pourra être déclarée prête à démontrer lorsque :

- les parcours P1 (demandes), P2 (entrées/sorties de stock et patrimoine) et P3 (approvisionnement/réception) passent leurs scénarios nominaux et d'erreur ;
- les inventaires agrégés, affectations, prêts et maintenances passent leurs tests ;
- les six rôles et leurs permissions sont vérifiés par tests HTTP ;
- aucune route sensible n'est accessible sans authentification et permission correspondante ;
- le MPD et les modèles/requêtes concordent sur les tables et colonnes effectivement utilisées ;
- les migrations et seeders s'exécutent sur une base de test isolée ;
- les résultats de recette sont consignés sans présenter les contrôles statiques comme des tests d'intégration.

## 7. Limites connues à ne pas masquer

Cette note ne certifie pas que tous les ZIP sont déjà exécutables ensemble. Elle fixe la méthode pour les rendre compatibles sans refaire le MCD/MLD. Les validations Laravel, PHPUnit et PostgreSQL doivent encore être exécutées dans un environnement complet.

**Conclusion : MATIGO poursuit sur la conception existante. Le MCD et le MLD ne sont pas recommencés. Le travail restant est un travail de stabilisation applicative, de réduction du périmètre V1 et de recette technique.**

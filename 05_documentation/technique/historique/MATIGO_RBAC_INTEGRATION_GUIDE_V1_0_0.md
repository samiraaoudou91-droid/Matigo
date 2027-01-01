# MATIGO — Guide d'intégration RBAC — Version finale 1.0.0

## Pourquoi deux ZIP ?

Les ZIP sont deux livrables de code complémentaires, mais ils ne représentent pas deux applications ou deux bases RBAC indépendantes :

- `MATIGO_RBAC_BACKEND1_CORE_V1_0_0.zip` installe la source unique des rôles, permissions et vérifications ;
- `MATIGO_RBAC_BACKEND2_ADAPTER_V1_0_0.zip` protège les endpoints métier du Backend 2 en réutilisant cette même source.

**Les deux sont destinés à la même application Laravel et à la même racine `MATIGO/backend/`.** Ne pas créer `backend1/` et `backend2/` en tant que deux projets Laravel, ni dupliquer les tables d'habilitation.

## Comment lire les archives plus tard

Chaque archive contient un sous-dossier `backend/`. Lors de l'intégration future, copier le contenu de ce sous-dossier dans la racine Laravel `C:\\wamp64\\www\\MATIGO\\backend\\`, en conservant les sous-chemins `app/`, `routes/`, `database/` et `tests/`. Ne pas créer `MATIGO/backend/backend/`.

## Ordre d'intégration future (aucune opération demandée maintenant)

1. Conserver les ZIP sources de Backend 1 V1.1 et Backend 2 V1 comme références immuables.
2. Créer une copie de travail du projet Laravel.
3. Intégrer Backend 2 dans cette copie et le lot de compléments Backend 1 si retenu.
4. Copier le contenu du ZIP Adapter dans cette racine Laravel commune (ajouts uniquement).
5. Copier le contenu du ZIP Core dans la même racine ; sauvegarder avant remplacement les trois fichiers listés dans `PATCH_MANIFEST.md`.
6. Comparer les différences ; vérifier que le ZIP Backend 2 d'origine n'a pas été modifié.
7. Vérifier les tables, colonnes et contraintes dans une copie de base de test ; aucune migration ou aucun seeder sur la base réelle à ce stade.
8. Faire approuver par l'IAI-Cameroun les six rôles, les attributions, les étapes de workflow, les délégations et les éventuels seuils de validation financière.
9. Exécuter le seeder RBAC dans une base de test ; il ne modifie pas `UTILISATEUR.id_role`.
10. Attribuer les rôles aux comptes dans une procédure séparée, contrôlée et auditée.
11. Exécuter les tests PHPUnit, HTTP, PostgreSQL et les tests de sécurité ; traiter les écarts avant l'intégration réelle.

## Contrôles non destructifs

- Ne pas utiliser `migrate:fresh`, `db:wipe`, `schema:drop`, `DROP TABLE` ou rejouer le MPD sur une base contenant des données.
- Ne pas modifier l'archive Backend 2.
- Les fichiers remplacés du Backend 1 doivent être sauvegardés.
- Le seeder utilise des insertions idempotentes, n'efface aucune permission additionnelle et n'affecte aucun rôle à un utilisateur.
- Les permissions de l'établissement doivent être auditées avant révocation de tout droit préexistant non prévu dans la matrice.

## Validation réellement effectuée

La livraison sera contrôlée par : syntaxe PHP, tests autonomes de la carte des routes et du catalogue, contrôle des fichiers ZIP/CRC et empreintes SHA-256. Aucun test Laravel/PHPUnit contre la vraie application, aucune requête PostgreSQL, aucun script d'intégration, aucune migration et aucun seeder ne sont exécutés dans cet environnement.

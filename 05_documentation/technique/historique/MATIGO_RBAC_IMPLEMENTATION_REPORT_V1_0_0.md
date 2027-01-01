# Rapport final — Implémentation RBAC MATIGO V1.0.0

## 1. Décision d'architecture

Deux archives complémentaires sont livrées, mais elles ne représentent pas deux applications ni deux référentiels de permissions indépendants.

- **Backend 1 Core** : autorité unique des rôles, permissions, associations et vérification.
- **Backend 2 Adapter** : pare-feu HTTP des routes métier, qui appelle le même `PermissionChecker`.

Les deux paquets doivent être intégrés dans **une seule racine Laravel `MATIGO/backend/`** et partager **une seule base PostgreSQL**. Le ZIP source Backend 2 n'a pas été modifié.

## 2. Référentiel fourni

- 6 rôles canoniques.
- 56 permissions déclarées.
- 124 associations initiales rôle-permission.
- Matrice Markdown et CSV générées directement depuis le catalogue PHP pour éviter un écart entre documentation et code.

Le Requérant possède des permissions limitées à ses demandes, documents, signalements et biens affectés. Il ne reçoit pas `loan.read` : dans le service actuel, `PRET.id_user` désigne le créateur du prêt et pas nécessairement son bénéficiaire. Accorder un droit de lecture personnelle sans identifier le bénéficiaire créerait une ambiguïté d'accès.

L'Administrateur technique ne reçoit aucun privilège métier par défaut. Le seeder n'affecte aucun utilisateur à un rôle.

## 3. Mesures d'autorisation

- `PermissionChecker` vérifie le compte actif, le droit actif et les associations role-permission.
- Un droit `*.read.all` autorise la lecture `*.read` correspondante, sans héritage vers les écritures.
- Les routes métier Backend 2 sont placées derrière un middleware à refus par défaut.
- Les transitions de workflow sont autorisées selon `permission_requise` de l'étape courante ; le demandeur ne peut pas traiter son propre circuit.
- L'enregistrement et la validation d'une réception sont séparés (`receiving.record` / `receiving.validate`) ; l'auteur ne peut pas valider sa propre réception.
- Les relevés d'inventaire et la clôture sont séparés (`inventory.scan.record` / `inventory.campaign.close`).
- Les permissions de mouvements de stock sont liées au type de mouvement.
- Les téléchargements de documents sont limités au déposant ou aux rôles autorisés à consulter globalement.
- Les notifications restent exemptées de permission supplémentaire uniquement parce que les contrôleurs filtrent par utilisateur connecté.
- Les référentiels paramétrés `services` et `organismes` sont résolus depuis les paramètres réels de la route Laravel ; toute autre valeur est refusée.
- Un endpoint de consultation des pièces jointes de sa propre demande est fourni sans divulguer le chemin privé du stockage.
- Le défaut de consultation `GET /prets` est contourné par un contrôleur de compatibilité Backend 1 chargé après les routes métier, sans toucher au ZIP Backend 2.

## 4. Seeder et non-destruction

`MatigoRbacSeeder` ajoute les six rôles canoniques, le catalogue de permissions et les associations définies par la matrice au moyen d'inserts idempotents. Il ne modifie pas `UTILISATEUR.id_role`, ne supprime pas les associations préexistantes et ne réactive pas une permission désactivée.

Conséquence : les anciens droits éventuellement présents dans la base doivent être audités avant activation. Le paquet ne peut pas prouver, sans inspection de la base réellement utilisée, qu'aucun rôle existant ne possède de droit supplémentaire.

## 5. Décisions métier encore à faire valider

- L'IAI-Cameroun doit approuver les six intitulés de rôles et leurs attributions.
- Les étapes exactes du workflow de demande et les personnes de substitution doivent être définies avant activation.
- Les seuils et règles de délégation financière DAF / Représentant résident ne sont pas inventés dans ce paquet.
- Le bénéficiaire d'un prêt doit être distingué du créateur avant d'ouvrir une consultation personnelle des prêts aux requérants.

## 6. Contrôles effectués dans cet environnement

- **15 fichiers PHP du lot RBAC** : contrôle syntaxique `php -l` réussi.
- **Catalogue autonome** : 6 rôles, 56 permissions et 124 associations ; aucune référence de permission de rôle non déclarée.
- **Couverture statique des routes** : 99 combinaisons méthode/route distinctes extraites du fichier API Backend 2 et du fichier complémentaire ; toutes sont mappées, les deux routes de notifications personnelles étant explicitement exemptées parce qu'elles sont filtrées côté contrôleur.
- **Paramètres de route dynamiques** : tests autonomes réussis pour `services` et `organismes`, et rejet d'une ressource inconnue.
- **Refus par défaut** : une route inconnue renvoie `null` dans la carte, valeur qui déclenche le refus par le middleware.
- **Archives** : test CRC ZIP et empreintes SHA-256 effectués sur les livrables finaux.
- **Intégrité Backend 2 source** : empreinte SHA-256 conservée : `44b2d429661de9160414cb7a7c40ea3c3df3e29eeeabaeacc60489cc05d51661`.

## 7. Ce qui n'a pas été validé

- Les tests PHPUnit du projet n'ont pas été exécutés : les dépendances Composer (`vendor/`) ne sont pas présentes dans cette session.
- Aucun test HTTP Laravel réel n'a été exécuté.
- Aucune requête contre une base PostgreSQL réelle n'a été exécutée.
- Aucun seeder, script d'installation, migration ou commande n'a été lancé sur le poste de l'utilisateur.

La livraison est une **version complète de conception et de code préparatoire à l'intégration**, avec validations statiques. Elle n'est pas présentée comme une certification de production avant les tests Laravel/PostgreSQL et l'approbation institutionnelle.

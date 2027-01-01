# MATIGO — Scénario de démonstration académique

## Préparation

- Vérifier l'accès à PostgreSQL 16.12 et la base `matigo`.
- Installer les dépendances avec Composer et exécuter les migrations corrigées.
- Créer le compte Administrateur technique avec `php artisan matigo:create-admin`.
- Depuis ce compte, créer au minimum un compte Requérant, un compte Chef de service comptabilité matières et patrimoine et un compte Sous-directrice comptabilité matières et patrimoine.
- Affecter les services et rôles selon l'organisation retenue dans le cahier des charges.

## Déroulé conseillé

1. **Authentification et habilitations** : connexion, affichage du profil, création des utilisateurs et attribution des rôles.
2. **Référentiels** : création des catégories BIEN_DURABLE et CONSOMMABLE, puis des articles, fournisseurs, services et organismes utiles à la démonstration.
3. **Demande** : connexion comme Requérant, création d'une demande contenant plusieurs lignes, sauvegarde en brouillon puis consultation.
4. **Circuit de validation** : configuration du workflow par le rôle habilité, uniquement après confirmation de l'ordre et des permissions par l'établissement ; soumission d'une demande et traitement par les profils autorisés.
5. **Approvisionnement et commande** : création d'un approvisionnement, puis d'une commande fournisseur avec ses lignes.
6. **Réception et stock** : enregistrement d'une réception partielle ou complète, contrôle de la réception puis validation. Présenter ensuite les mouvements et l'état des stocks.
7. **Patrimoine** : création d'un bien durable, affectation à un utilisateur et consultation de son historique.
8. **Inventaire** : création d'une campagne, démarrage, saisie des relevés individuels et consultation des résultats/rapprochements.
9. **Maintenance et prêts** : signalement d'un incident, planification et clôture d'une opération de maintenance ; création d'un prêt externe et restitution du bien.
10. **Traçabilité** : consultation des notifications et du journal d'audit.

## Règles de démonstration

- Employer des données fictives explicitement identifiées comme données de démonstration.
- Ne pas utiliser de noms, coordonnées ou informations personnelles réelles sans autorisation.
- Ne pas présenter un workflow par défaut comme une procédure officielle : son ordre doit être validé par l'IAI-Cameroun.
- Ne pas forcer des mouvements de stock si les statuts autorisés ne sont pas configurés et confirmés.
- Pour les quantités et coûts, transmettre des chaînes décimales (par exemple `12.50`) et ne pas dépasser deux décimales pour les quantités.

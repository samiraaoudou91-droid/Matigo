# Architecture des modules métier

## Style retenu

Monolithe modulaire Laravel, avec séparation pragmatique Presentation / Application / Domain / Infrastructure. Les règles métier critiques sont portées par des services applicatifs. PostgreSQL demeure l'autorité finale pour les contraintes relationnelles et les triggers du MPD.

## Modules couverts

| Domaine | Implémentation de cette livraison |
|---|---|
| IdentityAccess / Users | Administration des utilisateurs, rôles et permissions ; réutilisation du PermissionChecker et de Sanctum |
| Requests | Création, correction, consultation, soumission et lignes de demande |
| Workflow | Définition, étapes, activation, actions séquentielles et historique |
| Suppliers | Consultation, création et modification des fournisseurs |
| Procurement | Création et consultation des approvisionnements |
| Orders | Commandes et lignes ; montant calculé par PostgreSQL, respect de la précision du MPD |
| Receiving | Réceptions partielles et lignes ; validation avant entrée en stock |
| Inventory | Consultation du solde, mouvements sécurisés, campagnes et relevés unitaires |
| Assets / Assignments | Biens, affectations, restitutions et historique |
| Maintenance | Incidents et opérations de maintenance |
| Loans | Prêts multi-biens et restitutions par ligne |
| Documents | Dépôt privé, SHA-256, contrôle MIME/poids, accès au déposant ou permission globale |
| Communication | Conversations, participants, messages et notifications de message |
| Notifications | Consultation et lecture des notifications personnelles |
| Audit | Lecture du journal append-only existant ; écriture via AuditLogger |

## Frontières et règles de dépendance

- Les contrôleurs ne doivent pas devenir le lieu de calcul des règles métier.
- Les écritures sensibles utilisent des transactions et des verrous de lignes lorsque nécessaire.
- Les ressources génériques reposent sur une allowlist explicite : aucune table arbitraire n'est exposée.
- Aucun endpoint de suppression physique n'est exposé pour les données métier.
- Le champ `ARTICLE.stock_initial` n'est jamais exposé aux écritures de l'API.
- Les affectations, mouvements de stock, actions de workflow et journaux d'audit ne sont pas modifiables par CRUD générique.
- Les appels inter-clients Web/Flutter passent par la même API REST versionnée.

## Limites fonctionnelles connues

- Les statuts métier doivent être alignés avec les procédures réellement validées par l'IAI-Cameroun. Les valeurs utilisées par les services sont explicites dans le code et doivent être confrontées aux pratiques internes.
- Le workflow livré exécute les transitions des demandes (`DEMANDE`). Il doit être configuré et associé aux rôles/permissions par l'administrateur institutionnel. Aucun rôle ne reçoit automatiquement des droits.
- Les étapes optionnelles ne sont pas prises en charge dans le moteur de cette version : les étapes configurées sont obligatoires et doivent être ordonnées de 1 à N.
- Les statuts des biens, incidents, opérations de maintenance, approvisionnements et commandes ne sont pas modifiables par CRUD générique ; leurs matrices de transition doivent être validées avant d'ajouter les cas d'utilisation correspondants.
- Les résultats agrégés d'inventaire, les exports avancés et le traitement asynchrone de l'outbox ne sont pas fournis dans cette extension.
- Les documents PDF, JPEG et PNG sont servis depuis le disque local privé Laravel (`local`). Les formats bureautiques et un stockage objet privé nécessiteront une validation de contenu et un adaptateur dédiés.
- Les alertes, notifications et événements asynchrones utilisent les tables existantes ; le traitement opérationnel de l'outbox et les envois externes (mail/SMS/WhatsApp) restent à raccorder séparément.
- Le reporting consolidé, l'export comptable avancé et les tableaux de bord analytiques ne sont pas inclus dans ce paquet API.

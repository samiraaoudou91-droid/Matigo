# Baseline de sécurité — Backend 2

## Contrôles intégrés

- Toutes les routes métier sont conçues pour être incluses sous Sanctum, vérification du compte actif et limitation de débit du socle.
- Les permissions sont vérifiées côté serveur via `PermissionChecker`, qui contrôle l'utilisateur actif et l'état actif de la permission.
- Les ressources génériques sont limitées à une allowlist et à des champs autorisés explicitement.
- Les champs sensibles tels que mots de passe, identifiants techniques et stock initial ne sont pas exposés par les ressources génériques.
- Les écritures critiques sont transactionnelles ; les lignes métier sont verrouillées lorsque le traitement l'exige.
- Les mouvements de stock réutilisent `RecordStockMovement` du Backend 1, avec calcul décimal exact et validation des sources.
- Les actions de workflow contrôlent la permission de l'étape, l'état du circuit, la séparation demandeur/approbateur et empêchent un acteur de traiter plusieurs étapes du même circuit.
- Les fichiers sont limités en taille et MIME, renommés, stockés sur le disque privé local, hashés SHA-256 et téléchargés après contrôle d'accès.
- Les actions sensibles sont consignées via `AuditLogger` dans le journal append-only existant.
- Les mutations idempotentes nécessitent `Idempotency-Key`.

## Configuration et exploitation requises

- `APP_DEBUG=false` hors développement ; secrets conservés uniquement dans `.env` local.
- HTTPS obligatoire en réseau réel ; CORS limité aux origines Web approuvées.
- Le compte PostgreSQL applicatif doit avoir uniquement les droits requis et ne doit pas pouvoir désactiver les triggers d'audit ni modifier le schéma.
- Sauvegardes régulières et tests de restauration.
- Disque documentaire privé, hors répertoire public ; antivirus/inspection de contenu à ajouter selon politique institutionnelle.
- Journalisation et supervision des erreurs sans enregistrer mots de passe, tokens ou contenu sensible.
- Matrice des rôles et permissions validée par les responsables avant activation.

## Points qui nécessitent une validation institutionnelle

- Statuts qui autorisent l'entrée de réception et la sortie sur demande (`MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES`, `MATIGO_STOCK_DEMAND_ALLOWED_STATUSES`).
- Étapes, responsables et permissions des circuits de validation.
- Politique de conservation des documents et durée de conservation des journaux.
- Conditions de restitution des biens, règles de prêts, niveaux d'urgence et statuts de maintenance.

Cette baseline ne remplace pas une revue de sécurité, un test d'intrusion ni des tests d'intégration PostgreSQL.

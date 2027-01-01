# Idempotence des requêtes MATIGO

Le middleware `matigo.idempotent` est prévu pour les routes API mutatives authentifiées. Il n'est volontairement pas appliqué aux routes actuelles, car aucune route métier de création/modification n'est encore exposée.

Pour toute route POST/PUT/PATCH qui déclenche une opération non répétable, appliquer ensemble `auth:sanctum`, `active.user`, la permission métier et `matigo.idempotent`.

Le client doit envoyer un en-tête `Idempotency-Key` unique (16 à 100 caractères). Une réutilisation avec un utilisateur, une route ou un contenu différent donne HTTP 409. La réponse JSON est conservée 24 heures. Les réponses 5xx ne sont pas figées afin de permettre une nouvelle tentative. Les requêtes multipart/fichiers sont exclues.

L'idempotence ne remplace ni une transaction métier ni les contraintes SQL. Les effets externes (email, notifications, fichiers) doivent être émis après validation transactionnelle, idéalement via `MATIGO_OUTBOX`.

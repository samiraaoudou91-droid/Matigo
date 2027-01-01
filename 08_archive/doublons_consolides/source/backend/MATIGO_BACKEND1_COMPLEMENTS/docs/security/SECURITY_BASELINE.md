# Socle de sécurité MATIGO V1.1

- Secrets en `.env`, jamais dans l'archive ou le dépôt. `APP_DEBUG=false` hors environnement local isolé.
- Sanctum : jetons hachés en base, capacité applicative limitée à `matigo:api`, expiration explicite, révocation du jeton courant à la déconnexion.
- Connexion : normalisation de l'e-mail, réponse d'échec uniforme, limite d'échec par identifiant/IP et par IP.
- Autorisations : contrôle des comptes actifs, permissions activées et affectations rôle/permission côté serveur. Aucune permission n'est attribuée automatiquement par le seeder.
- Mass assignment fermé sur les modèles métier. Utiliser des DTO/Requests validés et des cas d'utilisation dédiés.
- Stock : chaînes décimales, pas de float ; transactions ; verrouillage des lignes ; contraintes et triggers PostgreSQL maintenus ; stock initial protégé ; sorties synchronisées avec `quantite_servie`.
- Audit : utiliser `AuditLogger` dans la même transaction que l'opération ; les clés sensibles connues sont expurgées des snapshots. Le trigger append-only bloque UPDATE/DELETE, mais ne protège pas contre TRUNCATE, la désactivation des triggers ou un superutilisateur : le compte applicatif ne doit jamais avoir ces privilèges et les journaux critiques doivent être exportés vers un stockage séparé.
- Idempotence : utiliser `matigo.idempotent` sur les routes mutatives JSON après authentification et autorisation ; les transferts de fichiers sont exclus de ce middleware.
- Documents : stockage privé uniquement ; contrôle d'accès au téléchargement ; validation MIME/taille/extension, empreinte et analyse antivirus à implémenter avant l'ouverture du module.
- Réseau : HTTPS même sur LAN ; CORS limité aux origines autorisées ; proxy de confiance configuré correctement ; compte PostgreSQL applicatif à privilèges minimaux.
- Exploitation : logs sans mots de passe, jetons ni contenu documentaire ; sauvegardes chiffrées ; restauration régulièrement testée.

Le socle n'est pas une certification. Les tests d'intégration et l'audit de déploiement restent obligatoires.

# Portes qualité obligatoires

1. `composer validate`, génération/validation d’un `composer.lock` sur le poste de développement, puis installation reproductible avec ce lock commité.
2. `php artisan test` : unitaires et fonctionnels.
3. `vendor/bin/pint --test`.
4. Analyse statique PHP (PHPStan/Larastan à intégrer après validation de la version).
5. Tests PostgreSQL réels des migrations et triggers, jamais uniquement SQLite.
6. Tests négatifs d'autorisation (utilisateur inactif, permission absente ou désactivée, mauvais périmètre).
7. Tests d'intégrité des mouvements : types incompatibles, source non validée, quantités excédentaires, solde négatif, double envoi et concurrence.
8. Tests d'authentification : e-mail de casse différente, jeton expiré/révoqué, rate limit par IP.
9. Tests de restauration de sauvegarde.
10. Revue de configuration production : HTTPS, `APP_DEBUG=false`, secrets, CORS, droits PostgreSQL et journaux. Le rôle SQL applicatif ne doit avoir ni TRUNCATE ni droit de désactiver les triggers d’audit.

La validation syntaxique seule n'autorise pas un déploiement.

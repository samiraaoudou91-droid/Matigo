# Compatibilité et cycle de support

À la date de préparation de cette archive (25 décembre 2026), Laravel 12 reste compatible avec PHP 8.2, mais sa période de corrections de bugs est terminée depuis le 13 août 2026 et les correctifs de sécurité sont annoncés jusqu'au 24 février 2027. Laravel 13 est la branche actuelle et exige PHP 8.3 ou plus.

Références officielles :
- https://laravel.com/php/docs/12.x/releases
- https://laravel.com/php/docs/releases

Le choix Laravel 12 dans cette livraison est conservé uniquement pour rester exécutable avec l'environnement local PHP 8.2.29 déjà utilisé. Ce n'est pas un choix de support à long terme. Avant la mise en production institutionnelle, planifier et tester la montée de PHP vers 8.3+ et de Laravel vers 13, ou vers la branche maintenue au moment du déploiement. Ne pas effectuer cette mise à niveau sans tests de compatibilité et sauvegarde.

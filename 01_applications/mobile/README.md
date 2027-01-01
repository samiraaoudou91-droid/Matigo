# MATIGO Mobile

Socle Flutter de l’application mobile MATIGO.

## Prérequis
- Flutter stable installé et disponible dans le PATH.
- Un backend MATIGO accessible sur le réseau de développement.

## Démarrage
1. `flutter pub get`
2. `flutter run --dart-define=MATIGO_API_BASE_URL=http://10.0.2.2:8000/api/v1` (émulateur Android).

Sur un appareil physique, remplace `10.0.2.2` par l’adresse IP LAN du poste qui exécute Laravel. Le contrat commun est dans `../../02_shared/api-contracts/`.

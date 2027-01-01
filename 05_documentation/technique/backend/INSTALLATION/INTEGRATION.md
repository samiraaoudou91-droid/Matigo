# Intégration MATIGO — note de transition

Ce document décrivait l'injection d'un ancien paquet Backend 2 dans un socle séparé. Cette procédure historique n'est plus la procédure d'installation de l'assemblage livré : les routes métier sont déjà intégrées dans `routes/api.php`, `routes/api/v1.php` et `routes/api/matigo_complements.php`, avec le pare-feu RBAC central.

Pour cette version assemblée, suivre exclusivement :

- [`../operations/INSTALLATION.md`](../operations/INSTALLATION.md) pour l'installation et les contrôles locaux ;
- [`../API/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md`](../API/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md) pour le contrat Web/Flutter ;
- [`../operations/LOT2_LOT3_REPORT.md`](../operations/LOT2_LOT3_REPORT.md) pour les modifications et limites de validation.

Ne pas relancer l'ancien script d'intégration, ne pas ajouter une seconde fois `require routes/api/v1.php`, et ne pas créer un second groupe `/api/v1`.

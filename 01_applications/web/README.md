# MATIGO Web

Application Web MATIGO — Vue 3, TypeScript, Vite, Vue Router et Pinia.

## Démarrage

1. Installer Node.js LTS.
2. Copier `.env.example` vers `.env` et ajuster `VITE_API_BASE_URL`.
3. Exécuter `npm install`.
4. Exécuter `npm run dev`.

## Scripts

- `npm run dev` : serveur de développement.
- `npm run typecheck` : vérification TypeScript/Vue.
- `npm run build` : vérification et build de production.

Le contrat d’intégration est centralisé dans `../../02_shared/api-contracts/`. Les écrans sont des points de départ neutres : la maquette Figma doit guider leur implémentation.

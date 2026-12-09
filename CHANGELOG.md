# Journal des versions

## 1.0.0 – 2026-12-09

Première version.

- Cache de pages complet (accueil, catégories, fiches produit, pages CMS) pour les visiteurs
  non connectés au panier vide, via les hooks `actionDispatcherBefore` et `actionOutputHTMLBefore`.
- Modes Désactivé / Test (cookie secret, un seul navigateur) / Actif.
- Clé par boutique, domaine, chemin, paramètres autorisés, langue, devise, pays et type d'appareil.
- Exclusions : connexion, panier non vide, non-GET, AJAX, paramètres inconnus, messages,
  réponses ≠ 200, maintenance, debug, employé connecté.
- Paramètres publicitaires ignorés pour la clé, jamais enregistrés.
- Vidage automatique (catalogue, prix, CMS, Creative Elements, blog, rupture de stock,
  vidage du cache PrestaShop) et durée de vie réglable.
- Page de configuration : état, nombre de pages, vidage manuel, activation du mode test.
- 35 tests de comportement exécutés par GitHub Actions (PHP 7.1 à 8.1).

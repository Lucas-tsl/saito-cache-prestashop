# Journal des versions

## 1.0.2 – 2026-12-09

- **Compatible PrestaShop 8** : l'installation était refusée au-delà de 1.7.99.99. Testé sur
  PrestaShop 8.2.7 (PHP 8.1) : MISS puis HIT (0,19 s → 0,02 s), paramètres publicitaires
  ignorés, paramètre inconnu en BYPASS, panier non vide exclu, cache vidé à la mise à jour
  d'un produit.
- Cookie du mode Test : l'attribut `secure` n'est ajouté que si la boutique est en https.
  Une boutique servie en http sur un vrai domaine (préproduction, par exemple) refusait le cookie.

## 1.0.1 – 2026-12-09

- **Correctif mode Test** : un employé connecté au back-office était toujours exclu du cache
  (le cookie du back-office est aussi envoyé sur la boutique), ce qui rendait le mode Test
  inutilisable. En mode Test, l'employé qui teste est désormais traité comme un visiteur ;
  en mode Actif, les employés restent exclus. Le cache est vidé à chaque changement de mode.
- Nouvel en-tête de diagnostic `X-Physio-Cache: BYPASS (raison)`, visible uniquement par les
  navigateurs de test.
- Page de configuration : message affiché dans la page au lieu d'une fenêtre d'alerte,
  et indication « mode test activé / non activé » pour le navigateur courant.
- 38 tests de comportement.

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

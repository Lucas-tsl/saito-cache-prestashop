# Physio Cache

[![Tests](https://github.com/Lucas-tsl/physiocache/actions/workflows/ci.yml/badge.svg)](https://github.com/Lucas-tsl/physiocache/actions/workflows/ci.yml)
![PrestaShop](https://img.shields.io/badge/PrestaShop-1.7.1%20→%201.7.8-df0067)
![PHP](https://img.shields.io/badge/PHP-7.1%20→%208.1-777bb4)
![Licence](https://img.shields.io/badge/licence-MIT-green)

**Cache de pages complet, gratuit et sans dépendance pour PrestaShop 1.7.**
Les pages catalogue (accueil, catégories, fiches produit, pages CMS) sont enregistrées en HTML
et resservies directement aux visiteurs non connectés au panier vide : PrestaShop ne recalcule
rien, le temps de réponse du serveur passe de plus d'une seconde à quelques dizaines de millisecondes.

> Développé pour une boutique PrestaShop 1.7.7 dont les pages demandaient 450 à 1 100 requêtes SQL
> (≈ 1,2 à 1,6 s de calcul serveur), sans possibilité d'installer un module payant ni de modifier
> la configuration du serveur web.

## Fonctionnement

```
Requête ──► actionDispatcherBefore ──► page en cache et fraîche ? ──oui──► HTML renvoyé (HIT), fin
                                              │ non
                                              ▼
                                  PrestaShop calcule la page
                                              │
                                              ▼
                       actionOutputHTMLBefore ──► éligible ? ──oui──► HTML enregistré (MISS)
```

- **Deux hooks natifs** de PrestaShop 1.7 : `actionDispatcherBefore` (servir) et
  `actionOutputHTMLBefore` (enregistrer). Aucun override, aucune modification du cœur.
- **Stockage fichier** dans `var/cache/prod/physiocache/`, écriture atomique (fichier temporaire + `rename`).
- **Clé de cache** : boutique, domaine, chemin, paramètres autorisés, langue, devise, pays,
  type d'appareil (ordinateur / tablette / mobile).
- **Contrôle** : en-tête HTTP `X-Physio-Cache: HIT` ou `MISS`. En mode Test, une page non
  concernée renvoie `X-Physio-Cache: BYPASS (raison)` (panier non vide, paramètre d'URL, etc.).

## Ce qui n'est jamais mis en cache

| Cas | Raison |
|---|---|
| Visiteur connecté, panier non vide | contenu personnel |
| Requête non GET, AJAX | actions et contenus dynamiques |
| Paramètres d'URL inconnus (filtres `q=`, recherche, aperçus…) | évite les variantes infinies et l'empoisonnement du cache |
| Page affichant un message (erreur, confirmation) | message propre au visiteur |
| Réponse autre que 200, contrôleur modifié en cours de route | 404, redirections |
| Boutique en maintenance, mode debug, profilage | PrestaShop doit garder la main |
| Employé connecté au back-office (mode Actif) | éléments d'édition visibles ; en mode Test, l'employé qui teste est traité comme un visiteur |

Les paramètres publicitaires (`utm_*`, `gclid`, `fbclid`, `msclkid`…) sont ignorés pour la clé :
la page en cache est servie, mais une page vue avec ces paramètres n'est jamais enregistrée.

## Vidage automatique

Création, modification ou suppression d'un produit, d'une déclinaison, d'une catégorie,
d'un prix spécifique, d'une règle de prix catalogue, d'une page CMS, d'une marque, d'un
fournisseur, d'une image, d'un contenu Creative Elements ou d'un article de blog ;
produit passant en rupture de stock ; bouton « Vider le cache » de PrestaShop.
Durée de vie maximale réglable (30 minutes par défaut) pour les changements datés
(début et fin de promotion, retour en stock).

## Installation

1. Télécharger `physiocache.zip` depuis la page [Releases](https://github.com/Lucas-tsl/physiocache/releases).
2. Back-office > Modules > Gestionnaire de modules > **Installer un module** > envoyer le zip.
   Le module s'installe en mode **Désactivé**.
3. **Configurer** > mode **Test** > Enregistrer, puis « **Activer le mode test sur ce navigateur** » :
   seul ce navigateur utilise le cache.
4. Sur la boutique, déconnecté et panier vide : outils de développement > Réseau >
   `X-Physio-Cache` doit passer de `MISS` à `HIT` au rechargement.
5. Vérifier ajout au panier, connexion, filtres, formulaires, bandeau cookies, mobile,
   puis passer en mode **Actif**.

En cas de problème : **Désactiver** le module (le cache est vidé immédiatement).

## Limites connues

- Les visites servies depuis le cache ne passent pas par PrestaShop : elles ne sont pas
  comptées par le module de statistiques natif (`statsdata`) et les événements envoyés côté
  serveur par certains modules (API de conversion) ne partent pas. Les outils JavaScript
  (Google Analytics / Tag Manager, pixels) fonctionnent normalement.
- Un module qui affiche côté serveur un contenu propre au visiteur sans connexion ni panier
  (par exemple un bandeau cookies calculé en PHP) doit être vérifié en mode Test.
- Après une modification de réglages de la boutique ou de modules, cliquer sur « Vider le cache ».

## Tests

```bash
bash tests/run.sh
```

38 scénarios simulent des requêtes dans un faux environnement PrestaShop (mise en cache,
exclusions, paramètres publicitaires, variantes mobile, modes, expiration, vidage).
Ils sont exécutés par GitHub Actions sur PHP 7.1 à 8.1 à chaque envoi.

## Crédits

Règles d'éligibilité et d'invalidation inspirées des pratiques du module open source
[LiteSpeed Cache for PrestaShop](https://github.com/litespeedtech/lscache_prestashop) (GPLv3) ;
aucun code n'en est repris. Développé par **Lucas Troteseil**.

## Licence

[MIT](LICENSE)

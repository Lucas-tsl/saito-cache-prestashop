![Saito Cache](.github/banner.png)

# Saito Cache

[![Tests](https://github.com/Lucas-tsl/saito-cache-prestashop/actions/workflows/ci.yml/badge.svg)](https://github.com/Lucas-tsl/saito-cache-prestashop/actions/workflows/ci.yml)
![PrestaShop](https://img.shields.io/badge/PrestaShop-1.7.1%20→%208.2-df0067)
![PHP](https://img.shields.io/badge/PHP-7.1%20→%208.1-777bb4)
![Licence](https://img.shields.io/badge/licence-MIT-green)

**Cache de pages complet, gratuit et sans dépendance pour PrestaShop 1.7 et 8.**
Les pages catalogue (accueil, catégories, fiches produit, pages CMS) sont enregistrées en HTML
et resservies directement aux visiteurs non connectés au panier vide : PrestaShop ne recalcule
rien, le temps de réponse du serveur passe de plus d'une seconde à une centaine de millisecondes.

Module de la famille **Saito**, anciennement **Physio Cache** : voir [Venir de Physio Cache](#venir-de-physio-cache).

> Développé pour une boutique PrestaShop 1.7.7 dont les pages demandaient 450 à 1 100 requêtes SQL
> (≈ 1,2 à 1,6 s de calcul serveur), sans possibilité d'installer un module payant ni de modifier
> la configuration du serveur web.

📖 **Documentation et téléchargement : [lucas-troteseil.fr/saito/saito-cache](https://lucas-troteseil.fr/saito/saito-cache)** · étude de cas : [lucas-troteseil.fr/projects/saito-cache](https://lucas-troteseil.fr/projects/saito-cache)  
📝 Article : [Diviser par 15 le temps de réponse d'une boutique PrestaShop](https://lucas-troteseil.fr/blog/physio-cache-prestashop-temps-de-reponse)

## Résultats en production

Mesures sur la boutique d'origine (PrestaShop 1.7.7.5, PHP 7.3), visiteur anonyme, temps jusqu'au
premier octet reçu, aller-retour réseau compris :

| Page | Sans cache (MISS) | Avec cache (HIT) |
|---|---|---|
| Accueil | 1,1 – 1,5 s | ~ 0,10 s |
| Catégorie (24 produits) | 1,0 – 2,2 s | ~ 0,09 – 0,10 s |
| Catégorie, page 2 | 0,57 s | ~ 0,14 s |
| Fiche produit | 1,0 – 1,2 s | ~ 0,09 – 0,11 s |
| Page CMS | 0,65 – 0,85 s | ~ 0,09 – 0,10 s |

Soit **10 à 20 fois plus rapide** pour les visiteurs servis depuis le cache. Vérifié en production :
ajout au panier depuis une page en cache, contournement automatique dès que le panier contient un
produit, filtres / recherche / panier / connexion jamais mis en cache, aucune donnée personnelle ni
élément d'administration dans les pages enregistrées.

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

- **Deux hooks natifs** de PrestaShop (1.7 et 8) : `actionDispatcherBefore` (servir) et
  `actionOutputHTMLBefore` (enregistrer). Aucun override, aucune modification du cœur.
- **Stockage fichier** dans `var/cache/prod/saitocache/`, écriture atomique (fichier temporaire + `rename`).
- **Clé de cache** : boutique, domaine, chemin, paramètres autorisés, langue, devise, pays,
  type d'appareil (ordinateur / tablette / mobile).
- **Contrôle** : en-tête HTTP `X-Saito-Cache: HIT` ou `MISS`. En mode Test, une page non
  concernée renvoie `X-Saito-Cache: BYPASS (raison)` (panier non vide, paramètre d'URL, etc.).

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

1. Télécharger `saitocache.zip` depuis la page [Releases](https://github.com/Lucas-tsl/saito-cache-prestashop/releases).
2. Back-office > Modules > Gestionnaire de modules > **Installer un module** > envoyer le zip.
   Le module s'installe en mode **Désactivé**.
3. **Configurer** > mode **Test** > Enregistrer, puis « **Activer le mode test sur ce navigateur** » :
   seul ce navigateur utilise le cache.
4. Sur la boutique, déconnecté et panier vide : outils de développement > Réseau >
   `X-Saito-Cache` doit passer de `MISS` à `HIT` au rechargement.
5. Vérifier ajout au panier, connexion, filtres, formulaires, bandeau cookies, mobile,
   puis passer en mode **Actif**.

En mode **Actif**, un employé connecté au back-office n'est jamais servi depuis le cache
(`BYPASS (employe connecte au back-office)` avec le cookie de test) : pour constater le cache,
utiliser une fenêtre de navigation privée.

En cas de problème : **Désactiver** le module (le cache est vidé immédiatement).

## Menu Saito du back-office

Le module ajoute le menu **Personnaliser > Saito**, commun aux modules Saito pour PrestaShop
(Saito Navi, Saito AI Disclosure, Saito Cache, Saito Top Bar) :

- **Tableau de bord** : les modules Saito, installés ou non, avec leur version et un lien vers leurs réglages ;
- **Saito Cache** : ouvre la configuration du module ;
- **Documentation** : chaque module, sa description et un lien vers sa page sur lucas-troteseil.fr/saito.

Le menu est embarqué dans chaque module (dossier `saitohub/`, copie du dépôt
[saito-hub](https://github.com/Lucas-tsl/saito-hub)). Il reste en place tant qu'un module Saito
est installé : si le module qui le porte est désinstallé ou désactivé, un autre module Saito le reprend.

## Venir de Physio Cache

Saito Cache est le nouveau nom de Physio Cache (versions 1.0.x). Le nom technique change
(`physiocache` → `saitocache`) : PrestaShop le voit comme un nouveau module.

1. Installer Saito Cache **sans désinstaller Physio Cache**. À l'installation, Saito Cache
   reprend le mode, la durée de vie, les pages concernées et le secret du mode Test, puis passe
   Physio Cache en mode Désactivé : les deux caches ne servent jamais de pages en même temps.
2. Vérifier l'en-tête `X-Saito-Cache` (il remplace `X-Physio-Cache`).
3. Désinstaller Physio Cache (ses réglages et ses pages en cache sont supprimés).

Le cookie du mode Test change de nom (`saitocache_test`) : sur chaque navigateur de test,
cliquer à nouveau sur « Activer le mode test sur ce navigateur ».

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
exclusions, paramètres publicitaires, variantes mobile, modes, expiration, vidage), et 13
vérifications contrôlent l'installation et la reprise des réglages de Physio Cache.
Ils sont exécutés par GitHub Actions sur PHP 7.1 à 8.1 à chaque envoi.

## Crédits

Règles d'éligibilité et d'invalidation inspirées des pratiques du module open source
[LiteSpeed Cache for PrestaShop](https://github.com/litespeedtech/lscache_prestashop) (GPLv3) ;
aucun code n'en est repris. Développé par **Lucas Troteseil**.

## Licence

[MIT](LICENSE)

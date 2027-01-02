# Journal des versions

## 2.1.7

- Lien « Offrir un café » en bas de l'écran de configuration, pour soutenir le développement. Saito Hub 1.0.7.

## 2.1.6

- Module disponible en anglais (`en` et `gb`), menu Saito compris. Rien ne change en français. Saito Hub 1.0.6.

## 2.1.5 – 2027-01-01

- Nouvelle identité Saito : logo, icône du module et icône du menu. Saito Hub 1.0.5.

## 2.1.4 – 2026-12-27

- Tableau de bord Saito : sur PrestaShop 8, l'icône des boutons Réglages et Télécharger ne colle plus au texte. Saito Hub 1.0.4.

## 2.1.3 – 2026-12-27

- Icône et logo Saito en vert. Saito Hub 1.0.3.

## 2.1.2 – 2026-12-11

- Le menu **Saito** reste ouvert sur la configuration d'un module Saito, avec l'onglet du module actif (avant, le back-office ouvrait le menu Modules).
- Logo du menu aligné sur les icônes natives (même boîte, même hauteur de ligne). Saito Hub 1.0.2.
- Le menu Saito embarqué (`saitohub/`, contrôleurs `AdminSaito*`) est sous licence MIT (`saitohub/LICENSE`).
- Mise à jour : script `upgrade/upgrade-2.1.2.php` (hook `actionAdminMenuTabsModifier`).

## 2.1.1 – 2026-12-11

- Logo Saito du menu en blanc : il prend la couleur du menu comme les autres icônes du
  back-office (gris, blanc au survol ou menu ouvert). Saito Hub 1.0.1.

## 2.1.0 – 2026-12-11

- Menu **Personnaliser > Saito** du back-office, commun aux modules Saito pour PrestaShop
  (comme le menu Saito des plugins WordPress) : tableau de bord des modules Saito, onglet
  **Saito Cache** vers la configuration, documentation. Embarqué dans `saitohub/` (Saito Hub 1.0.0).
- Si Saito Cache porte le menu et qu'on le désinstalle ou le désactive, un autre module Saito
  installé le reprend.
- Mise à jour depuis 2.0.x : script `upgrade/upgrade-2.1.0.php`, réglages inchangés.

## 2.0.1 – 2026-12-10

- Logo de la gamme Saito (le même que les autres extensions Saito, WordPress et PrestaShop).

## 2.0.0 – 2026-12-10

Physio Cache devient **Saito Cache** et rejoint la famille Saito.

- Nom technique `saitocache` : classe `SaitoCache`, réglages `SAITOCACHE_*`, en-tête
  `X-Saito-Cache`, cookie de test `saitocache_test`, cache dans `var/cache/<env>/saitocache/`,
  zip `saitocache.zip`. Dépôt renommé `saito-cache-prestashop`.
- **Reprise de Physio Cache** : à l'installation, le mode, la durée de vie, les pages concernées
  et le secret du mode Test sont repris, et Physio Cache passe en mode Désactivé.
  Procédure dans le README (« Venir de Physio Cache »).
- 13 vérifications d'installation en plus des 38 scénarios.
- Testé sur PrestaShop 8.2.7 (PHP 8.1) : reprise des réglages, MISS puis HIT (0,47 s → 0,09 s),
  désinstallation de Physio Cache sans effet sur les réglages de Saito Cache, vidage à la mise
  à jour d'un produit.

Les versions ci-dessous ont été publiées sous le nom Physio Cache.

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

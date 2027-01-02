<?php
/**
 * Saito Cache - cache de pages complet pour PrestaShop 1.7 et 8 (anciennement Physio Cache)
 *
 * Principe :
 *  - hook actionDispatcherBefore : si la requête est éligible et qu'une copie fraîche
 *    existe, on renvoie directement le HTML enregistré (PrestaShop ne calcule rien).
 *  - hook actionOutputHTMLBefore : si la requête était éligible, on enregistre le HTML
 *    généré par PrestaShop pour les visiteurs suivants.
 *
 * Ne sont JAMAIS mis en cache : visiteurs connectés, paniers non vides, requêtes non GET,
 * AJAX, paramètres d'URL inconnus (filtres, recherche, aperçus), pages avec message
 * (erreur, confirmation), réponses autres que 200, boutique en maintenance, mode debug.
 *
 * Mode "test" : le cache ne fonctionne que pour le navigateur qui possède le cookie secret.
 *
 * Règles inspirées des pratiques du module open source LiteSpeed Cache for PrestaShop
 * (GPLv3, https://github.com/litespeedtech/lscache_prestashop) ; aucun code n'en est repris.
 *
 * Compatible PHP 7.1+.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/saitohub/load.php';

class SaitoCache extends Module
{
    const MODE_OFF = 0;
    const MODE_TEST = 1;
    const MODE_ON = 2;

    const TEST_COOKIE = 'saitocache_test';

    /** Paramètres d'URL autorisés : ils font partie de la clé du cache. */
    const ALLOWED_PARAMS = ['page', 'order', 'id_product_attribute'];

    /** Paramètres de suivi : ignorés pour la clé, mais une page vue avec eux n'est pas enregistrée. */
    const TRACKING_PARAMS = [
        'gclid', 'gbraid', 'wbraid', 'dclid', 'fbclid', 'msclkid', 'ttclid', 'twclid', 'li_fat_id',
        'mc_cid', 'mc_eid', '_ga', '_gl', 'srsltid', 'igshid', 'yclid', 'ref', 'aff', 'affilae',
    ];

    /** Classes d'objets dont la modification vide tout le cache. */
    const PURGE_CLASSES = [
        'Product', 'Category', 'CMS', 'CMSCategory', 'SpecificPrice', 'SpecificPriceRule',
        'Manufacturer', 'Supplier', 'Combination', 'Image', 'Meta', 'Feature', 'FeatureValue',
        'Attribute', 'AttributeGroup', 'Store', 'Currency', 'Tax', 'TaxRule', 'TaxRulesGroup',
    ];

    /** Préfixes de classes (modules) dont la modification vide aussi le cache. */
    const PURGE_CLASS_PREFIXES = ['CE', 'Hiblog', 'HiBlog'];

    /** @var string|null clé de la requête en cours si elle est candidate à l'enregistrement */
    protected static $candidateKey = null;
    /** @var bool la requête contient des paramètres de suivi : on sert mais on n'enregistre pas */
    protected static $hasTracking = false;
    /** @var string|null contrôleur détecté au moment du dispatch */
    protected static $candidateController = null;
    /** @var bool évite de vider plusieurs fois le cache dans la même requête */
    protected static $purgedThisRequest = false;
    /** @var string|null raison pour laquelle la requête n'utilise pas le cache (diagnostic) */
    protected static $bypassReason = null;

    public function __construct()
    {
        $this->name = 'saitocache';
        $this->tab = 'administration';
        $this->version = '2.1.7';
        $this->author = 'Lucas Troteseil';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.1.0', 'max' => '8.99.99'];

        parent::__construct();

        $this->displayName = $this->l('Saito Cache - cache de pages');
        $this->description = $this->l('Enregistre les pages catalogue pour les visiteurs non connectés au panier vide, afin de réduire fortement le temps de réponse du serveur.');
        $this->confirmUninstall = $this->l('Le cache sera vidé et le module supprimé. Continuer ?');
    }

    /* ------------------------------------------------------------------ */
    /* Installation                                                       */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        $hooks = [
            // Servir / enregistrer
            'actionDispatcherBefore',
            'actionOutputHTMLBefore',
            // Vider le cache
            'actionObjectAddAfter',
            'actionObjectUpdateAfter',
            'actionObjectDeleteAfter',
            'actionProductAdd',
            'actionProductUpdate',
            'actionProductDelete',
            'actionProductSave',
            'actionProductAttributeDelete',
            'actionCategoryAdd',
            'actionCategoryUpdate',
            'actionCategoryDelete',
            'actionUpdateQuantity',
            'actionClearCache',
            'actionClearCompileCache',
            'actionClearSf2Cache',
            'actionWatermark',
        ];

        $installed = parent::install()
            && $this->registerHook($hooks)
            && Configuration::updateValue('SAITOCACHE_MODE', (int) self::previousSetting('MODE', self::MODE_OFF))
            && Configuration::updateValue('SAITOCACHE_TTL', (int) self::previousSetting('TTL', 30))
            && Configuration::updateValue('SAITOCACHE_CONTROLLERS', (string) self::previousSetting('CONTROLLERS', 'index,category,product,cms'))
            && Configuration::updateValue('SAITOCACHE_SECRET', (string) self::previousSetting('SECRET', Tools::passwdGen(24)));

        // Deux caches ne doivent jamais servir de pages en même temps :
        // Physio Cache, s'il est encore installé, passe en mode Désactivé.
        if ($installed && false !== Configuration::get('PHYSIOCACHE_MODE')) {
            Configuration::updateValue('PHYSIOCACHE_MODE', self::MODE_OFF);
        }

        return $installed && $this->installSaitoMenu();
    }

    /**
     * Menu Saito du back-office (Personnaliser > Saito > Saito Cache), commun
     * aux modules Saito : voir saitohub/.
     *
     * @return bool
     */
    public function installSaitoMenu()
    {
        $hub = saito_hub();

        return $hub::install($this, ['AdminSaitoCache' => ['fr' => 'Saito Cache', 'en' => 'Saito Cache']]);
    }

    public function hookDisplayBackOfficeHeader()
    {
        $hub = saito_hub();

        return $hub::backOfficeHeader();
    }

    public function hookActionAdminMenuTabsModifier($params)
    {
        // Configuration du module : le menu Saito reste ouvert.
        $hub = saito_hub();
        $hub::menuTabs($params['tabs']);
    }

    /**
     * Réglage repris de Physio Cache (ancien nom du module) s'il est encore
     * installé, valeur par défaut sinon.
     *
     * @param string $key MODE, TTL, CONTROLLERS ou SECRET
     * @param mixed $default
     *
     * @return mixed
     */
    protected static function previousSetting($key, $default)
    {
        $value = Configuration::get('PHYSIOCACHE_' . $key);

        return false === $value || null === $value || '' === $value ? $default : $value;
    }

    public function uninstall()
    {
        $this->purgeAll();
        // Avant parent::uninstall() : le menu Saito passe à un autre module Saito.
        $hub = saito_hub();
        $hub::uninstall($this);

        return Configuration::deleteByName('SAITOCACHE_MODE')
            && Configuration::deleteByName('SAITOCACHE_TTL')
            && Configuration::deleteByName('SAITOCACHE_CONTROLLERS')
            && Configuration::deleteByName('SAITOCACHE_SECRET')
            && parent::uninstall();
    }

    public function enable($force_all = false)
    {
        if (!parent::enable($force_all)) {
            return false;
        }
        // Le menu Saito, masqué avec un module Saito désactivé, revient.
        $hub = saito_hub();

        return $hub::enable($this);
    }

    public function disable($force_all = false)
    {
        $this->purgeAll();
        // Avant parent::disable() (qui masque les onglets du module) : le
        // menu Saito passe à un autre module Saito actif, s'il y en a un.
        $hub = saito_hub();
        $hub::disable($this);

        return parent::disable($force_all);
    }

    /* ------------------------------------------------------------------ */
    /* Servir depuis le cache                                             */
    /* ------------------------------------------------------------------ */

    public function hookActionDispatcherBefore($params)
    {
        if (!isset($params['controller_type']) || (int) $params['controller_type'] !== (int) Dispatcher::FC_FRONT) {
            return;
        }

        $controller = (string) Dispatcher::getInstance()->getController();
        $key = $this->getRequestKey($controller);
        if ($key === null) {
            // Diagnostic réservé aux navigateurs de test : pourquoi la page n'utilise pas le cache.
            if (self::$bypassReason !== null && $this->hasTestCookie() && !headers_sent()) {
                header('X-Saito-Cache: BYPASS (' . self::$bypassReason . ')');
            }

            return;
        }

        $file = $this->getCacheFile($key);
        $ttl = max(1, (int) Configuration::get('SAITOCACHE_TTL')) * 60;

        if (is_file($file) && (time() - (int) @filemtime($file)) < $ttl) {
            $html = @file_get_contents($file);
            if ($html !== false && $html !== '') {
                // Comme FrontController::smartyOutputContent : on écrit le cookie avant d'envoyer la page.
                $context = Context::getContext();
                if (isset($context->cookie)) {
                    $context->cookie->write();
                }
                if (!headers_sent()) {
                    header('Content-Type: text/html; charset=utf-8');
                    header('Cache-Control: no-store, no-cache, must-revalidate');
                    header('X-Saito-Cache: HIT');
                }
                echo $html;
                exit;
            }
        }

        // Pas de copie fraîche : PrestaShop calcule la page, on l'enregistrera à la fin.
        self::$candidateKey = $key;
        self::$candidateController = $controller;
        if (!headers_sent()) {
            header('X-Saito-Cache: MISS');
        }
    }

    /* ------------------------------------------------------------------ */
    /* Enregistrer dans le cache                                          */
    /* ------------------------------------------------------------------ */

    public function hookActionOutputHTMLBefore($params)
    {
        if (self::$candidateKey === null || self::$hasTracking || !isset($params['html'])) {
            return;
        }

        $html = $params['html'];
        if (!is_string($html) || strlen($html) < 2000 || strlen($html) > 5 * 1024 * 1024) {
            return;
        }
        if (stripos($html, '<html') === false || strpos($html, 'prestashop_profiling') !== false) {
            return;
        }
        // Seules les réponses 200 sont enregistrées (404, redirections… exclues).
        $code = function_exists('http_response_code') ? http_response_code() : false;
        if ($code !== false && (int) $code !== 200) {
            return;
        }

        $context = Context::getContext();
        $controller = isset($context->controller) ? $context->controller : null;

        // Le contrôleur réellement exécuté doit être celui détecté au départ (pas de redirection interne).
        if (!$controller || !isset($controller->php_self) || $controller->php_self !== self::$candidateController) {
            return;
        }
        // Page avec un message (erreur, confirmation, info) : propre à ce visiteur.
        foreach (['errors', 'success', 'warning', 'info'] as $type) {
            if (!empty($controller->{$type})) {
                return;
            }
        }
        // Re-vérification : le visiteur ne s'est pas connecté et son panier est toujours vide.
        if (!$this->isAnonymousWithEmptyCart($context)) {
            return;
        }

        $this->writeCacheFile(self::$candidateKey, trim($html));
    }

    /* ------------------------------------------------------------------ */
    /* Éligibilité et clé                                                 */
    /* ------------------------------------------------------------------ */

    /**
     * Retourne la clé de cache de la requête courante, ou null si elle n'est pas éligible.
     */
    protected function getRequestKey($controller)
    {
        self::$bypassReason = null;

        $mode = (int) Configuration::get('SAITOCACHE_MODE');
        if ($mode === self::MODE_OFF) {
            return $this->bypass('module desactive');
        }
        if ($mode === self::MODE_TEST && !$this->hasTestCookie()) {
            return $this->bypass('mode test sans cookie');
        }

        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'GET') {
            return $this->bypass('requete non GET');
        }
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || isset($_GET['ajax']) || isset($_POST['ajax'])) {
            return $this->bypass('requete AJAX');
        }
        if ((defined('_PS_MODE_DEV_') && _PS_MODE_DEV_) || (defined('_PS_DEBUG_PROFILING_') && _PS_DEBUG_PROFILING_)) {
            return $this->bypass('mode debug ou profilage');
        }
        if (!(int) Configuration::get('PS_SHOP_ENABLE')) {
            return $this->bypass('boutique en maintenance');
        }

        $allowed = array_filter(array_map('trim', explode(',', (string) Configuration::get('SAITOCACHE_CONTROLLERS'))));
        if ($controller === '' || !in_array($controller, $allowed, true)) {
            return $this->bypass('page non concernee : ' . preg_replace('/[^a-z0-9_-]/i', '', $controller));
        }

        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $query = $this->normalizeQuery((string) parse_url($uri, PHP_URL_QUERY));
        if ($query === null) {
            return $this->bypass('parametre d\'URL non autorise');
        }

        $context = Context::getContext();
        if (!$this->isAnonymousWithEmptyCart($context)) {
            return $this->bypass('client connecte ou panier non vide');
        }
        // En mode Actif, un employé connecté au back-office n'utilise pas le cache (outils d'édition
        // visibles sur la boutique). En mode Test, seuls les navigateurs de test voient ces pages :
        // l'employé qui teste est traité comme un visiteur. Le cache est vidé au passage en mode Actif.
        if ($mode === self::MODE_ON && $this->isEmployee()) {
            return $this->bypass('employe connecte au back-office');
        }

        $path = (string) parse_url($uri, PHP_URL_PATH);
        $cookie = $context->cookie;

        $parts = [
            'v' => 1,
            'shop' => isset($context->shop->id) ? (int) $context->shop->id : 0,
            'host' => strtolower(isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : ''),
            'https' => Tools::usingSecureMode() ? 1 : 0,
            'path' => $path,
            'query' => $query,
            'lang' => isset($context->language->id) ? (int) $context->language->id : 0,
            'currency' => (isset($cookie->id_currency) && (int) $cookie->id_currency)
                ? (int) $cookie->id_currency : (int) Configuration::get('PS_CURRENCY_DEFAULT'),
            'country' => isset($context->country->id) ? (int) $context->country->id : 0,
            'geo' => isset($cookie->iso_code_country) ? (string) $cookie->iso_code_country : '',
            'device' => (int) $context->getDevice(),
        ];

        return sha1(json_encode($parts));
    }

    /**
     * Mémorise la raison du refus (affichée aux navigateurs de test) et retourne null.
     */
    protected function bypass($reason)
    {
        self::$bypassReason = $reason;

        return null;
    }

    /**
     * Garde les paramètres autorisés (triés), ignore les paramètres de suivi.
     * Retourne null si un paramètre inconnu est présent.
     */
    protected function normalizeQuery($queryString)
    {
        self::$hasTracking = false;
        if ($queryString === '') {
            return '';
        }

        $kept = [];
        foreach (explode('&', $queryString) as $pair) {
            if ($pair === '') {
                continue;
            }
            $bits = explode('=', $pair, 2);
            $name = strtolower(urldecode($bits[0]));
            $value = isset($bits[1]) ? urldecode($bits[1]) : '';

            if (strpos($name, 'utm_') === 0 || in_array($name, self::TRACKING_PARAMS, true)) {
                self::$hasTracking = true;
                continue;
            }
            if (!in_array($name, self::ALLOWED_PARAMS, true)) {
                return null;
            }
            // Valeurs simples uniquement (numéros de page, tri) : évite qu'on remplisse le cache de variantes.
            if (!preg_match('/^[A-Za-z0-9._\-]{0,64}$/', $value)) {
                return null;
            }
            $kept[$name] = $value;
        }
        ksort($kept);

        return http_build_query($kept);
    }

    protected function isAnonymousWithEmptyCart($context)
    {
        if (!isset($context->cookie)) {
            return false;
        }
        $cookie = $context->cookie;

        if (!empty($cookie->id_customer) || (isset($context->customer) && $context->customer->isLogged())) {
            return false;
        }

        $idCart = !empty($cookie->id_cart) ? (int) $cookie->id_cart : 0;
        if (!$idCart && isset($context->cart->id)) {
            $idCart = (int) $context->cart->id;
        }
        if ($idCart) {
            $qty = (int) Db::getInstance()->getValue(
                'SELECT COALESCE(SUM(`quantity`), 0) FROM `' . _DB_PREFIX_ . 'cart_product` WHERE `id_cart` = ' . (int) $idCart
            );
            if ($qty > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Un employé connecté au back-office peut voir des éléments d'édition sur la boutique :
     * on ne lui sert ni n'enregistre de page.
     */
    protected function isEmployee()
    {
        try {
            $cookie = new Cookie('psAdmin');

            return !empty($cookie->id_employee);
        } catch (Exception $e) {
            return false;
        }
    }

    protected function hasTestCookie()
    {
        $secret = (string) Configuration::get('SAITOCACHE_SECRET');

        return $secret !== ''
            && isset($_COOKIE[self::TEST_COOKIE])
            && hash_equals($secret, (string) $_COOKIE[self::TEST_COOKIE]);
    }

    /* ------------------------------------------------------------------ */
    /* Stockage                                                           */
    /* ------------------------------------------------------------------ */

    protected function getCacheDir()
    {
        return rtrim(_PS_CACHE_DIR_, '/') . '/saitocache/';
    }

    protected function getCacheFile($key)
    {
        return $this->getCacheDir() . substr($key, 0, 2) . '/' . $key . '.html';
    }

    protected function writeCacheFile($key, $html)
    {
        $file = $this->getCacheFile($key);
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
        // Écriture atomique : un visiteur ne lit jamais un fichier à moitié écrit.
        $tmp = $dir . '/.' . $key . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $html, LOCK_EX) === false) {
            return false;
        }

        return @rename($tmp, $file);
    }

    public function purgeAll()
    {
        if (self::$purgedThisRequest) {
            return true;
        }
        self::$purgedThisRequest = true;
        self::$candidateKey = null; // la page en cours a pu être calculée avant la modification

        $dir = rtrim($this->getCacheDir(), '/');
        if (!is_dir($dir)) {
            return true;
        }
        // On renomme d'abord (instantané), puis on supprime l'ancien dossier.
        $trash = $dir . '.old.' . getmypid() . '.' . time();
        if (@rename($dir, $trash)) {
            $this->deleteTree($trash);
        } else {
            $this->deleteTree($dir);
        }

        return true;
    }

    protected function deleteTree($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    protected function getStats()
    {
        $count = 0;
        $size = 0;
        $dir = $this->getCacheDir();
        if (is_dir($dir)) {
            $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($items as $item) {
                if ($item->isFile() && substr($item->getFilename(), -5) === '.html') {
                    ++$count;
                    $size += $item->getSize();
                }
            }
        }

        return ['count' => $count, 'size' => $size];
    }

    /* ------------------------------------------------------------------ */
    /* Vidage automatique                                                 */
    /* ------------------------------------------------------------------ */

    public function hookActionObjectAddAfter($params)
    {
        $this->purgeForObject($params);
    }

    public function hookActionObjectUpdateAfter($params)
    {
        $this->purgeForObject($params);
    }

    public function hookActionObjectDeleteAfter($params)
    {
        $this->purgeForObject($params);
    }

    protected function purgeForObject($params)
    {
        if (empty($params['object']) || !is_object($params['object'])) {
            return;
        }
        $class = get_class($params['object']);
        $base = preg_replace('/Core$/', '', $class);

        if (in_array($base, self::PURGE_CLASSES, true)) {
            $this->purgeAll();

            return;
        }
        foreach (self::PURGE_CLASS_PREFIXES as $prefix) {
            if (strpos($class, $prefix) === 0) {
                $this->purgeAll();

                return;
            }
        }
    }

    public function hookActionProductAdd($params)
    {
        $this->purgeAll();
    }

    public function hookActionProductUpdate($params)
    {
        $this->purgeAll();
    }

    public function hookActionProductDelete($params)
    {
        $this->purgeAll();
    }

    public function hookActionProductSave($params)
    {
        $this->purgeAll();
    }

    public function hookActionProductAttributeDelete($params)
    {
        $this->purgeAll();
    }

    public function hookActionCategoryAdd($params)
    {
        $this->purgeAll();
    }

    public function hookActionCategoryUpdate($params)
    {
        $this->purgeAll();
    }

    public function hookActionCategoryDelete($params)
    {
        $this->purgeAll();
    }

    /**
     * Le stock change à chaque commande : on ne vide que si un produit passe en rupture
     * (le retour en stock est rattrapé par la durée de vie du cache).
     */
    public function hookActionUpdateQuantity($params)
    {
        if (isset($params['quantity']) && (int) $params['quantity'] <= 0) {
            $this->purgeAll();
        }
    }

    public function hookActionClearCache($params)
    {
        $this->purgeAll();
    }

    public function hookActionClearCompileCache($params)
    {
        $this->purgeAll();
    }

    public function hookActionClearSf2Cache($params)
    {
        $this->purgeAll();
    }

    public function hookActionWatermark($params)
    {
        $this->purgeAll();
    }

    /* ------------------------------------------------------------------ */
    /* Configuration (back-office)                                        */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitSaitocachePurge')) {
            self::$purgedThisRequest = false;
            $this->purgeAll();
            $output .= $this->displayConfirmation($this->l('Cache vidé.'));
        }

        if (Tools::isSubmit('submitSaitocacheSettings')) {
            $mode = (int) Tools::getValue('SAITOCACHE_MODE');
            $ttl = (int) Tools::getValue('SAITOCACHE_TTL');
            $controllers = [];
            foreach (['index', 'category', 'product', 'cms'] as $c) {
                if (Tools::getValue('SAITOCACHE_CTRL_' . $c)) {
                    $controllers[] = $c;
                }
            }

            if (!in_array($mode, [self::MODE_OFF, self::MODE_TEST, self::MODE_ON], true)) {
                $output .= $this->displayError($this->l('Mode invalide.'));
            } elseif ($ttl < 1 || $ttl > 1440) {
                $output .= $this->displayError($this->l('La durée doit être comprise entre 1 et 1440 minutes.'));
            } else {
                Configuration::updateValue('SAITOCACHE_MODE', $mode);
                Configuration::updateValue('SAITOCACHE_TTL', $ttl);
                Configuration::updateValue('SAITOCACHE_CONTROLLERS', implode(',', $controllers));
                self::$purgedThisRequest = false;
                $this->purgeAll();
                $output .= $this->displayConfirmation($this->l('Réglages enregistrés, cache vidé.'));
            }
        }

        $hub = saito_hub();

        return $output . $this->renderInfo() . $this->renderForm() . $hub::supportLink();
    }

    protected function renderForm()
    {
        $fields = [
            'form' => [
                'legend' => ['title' => $this->l('Réglages'), 'icon' => 'icon-cogs'],
                'input' => [
                    [
                        'type' => 'select',
                        'label' => $this->l('Mode'),
                        'name' => 'SAITOCACHE_MODE',
                        'desc' => $this->l('Commencez par « Test » : seul un navigateur possédant le cookie de test utilise le cache.'),
                        'options' => [
                            'query' => [
                                ['id' => self::MODE_OFF, 'name' => $this->l('Désactivé')],
                                ['id' => self::MODE_TEST, 'name' => $this->l('Test (uniquement mon navigateur)')],
                                ['id' => self::MODE_ON, 'name' => $this->l('Actif pour tous les visiteurs')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Durée de vie d\'une page (minutes)'),
                        'name' => 'SAITOCACHE_TTL',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Une page est recalculée au plus tard après ce délai (promotions qui commencent ou finissent, retour en stock…). 30 minutes conseillé.'),
                    ],
                    [
                        'type' => 'checkbox',
                        'label' => $this->l('Pages mises en cache'),
                        'name' => 'SAITOCACHE_CTRL',
                        'values' => [
                            'query' => [
                                ['id' => 'index', 'name' => $this->l('Accueil')],
                                ['id' => 'category', 'name' => $this->l('Catégories')],
                                ['id' => 'product', 'name' => $this->l('Fiches produit')],
                                ['id' => 'cms', 'name' => $this->l('Pages de contenu (CMS)')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                ],
                'submit' => ['title' => $this->l('Enregistrer'), 'name' => 'submitSaitocacheSettings'],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->submit_action = 'submitSaitocacheSettings';

        $selected = explode(',', (string) Configuration::get('SAITOCACHE_CONTROLLERS'));
        $helper->fields_value = [
            'SAITOCACHE_MODE' => (int) Configuration::get('SAITOCACHE_MODE'),
            'SAITOCACHE_TTL' => (int) Configuration::get('SAITOCACHE_TTL'),
        ];
        foreach (['index', 'category', 'product', 'cms'] as $c) {
            $helper->fields_value['SAITOCACHE_CTRL_' . $c] = in_array($c, $selected, true);
        }

        return $helper->generateForm([$fields]);
    }

    protected function renderInfo()
    {
        $stats = $this->getStats();
        $mode = (int) Configuration::get('SAITOCACHE_MODE');
        $modeLabel = [
            self::MODE_OFF => $this->l('Désactivé'),
            self::MODE_TEST => $this->l('Test (uniquement les navigateurs avec le cookie de test)'),
            self::MODE_ON => $this->l('Actif pour tous les visiteurs'),
        ];
        $secret = (string) Configuration::get('SAITOCACHE_SECRET');
        $purgeUrl = AdminController::$currentIndex . '&configure=' . $this->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules');

        // Message affiché dans la page (pas de fenêtre d'alerte bloquante).
        $msgJs = 'var m=document.getElementById(\'saitocache-test-msg\');if(m){m.textContent=%s;m.style.display=\'block\';}';
        // « secure » seulement en https : en http (boutique locale) le navigateur refuserait le cookie.
        $secureJs = '(location.protocol===\'https:\'?\'; secure\':\'\')';
        $cookieJs = 'document.cookie=' . json_encode(self::TEST_COOKIE . '=' . $secret . '; path=/; max-age=2592000; samesite=Lax') . '+' . $secureJs . ';'
            . sprintf($msgJs, json_encode($this->l('Mode test activé sur ce navigateur. Sur la boutique, videz votre panier et déconnectez-vous de votre compte client pour voir le cache.')))
            . 'return false;';
        $removeJs = 'document.cookie=' . json_encode(self::TEST_COOKIE . '=; path=/; max-age=0; samesite=Lax') . '+' . $secureJs . ';'
            . sprintf($msgJs, json_encode($this->l('Mode test retiré de ce navigateur.')))
            . 'return false;';
        $hasCookie = $this->hasTestCookie();

        $html = '<div class="panel"><h3><i class="icon-bolt"></i> ' . $this->l('État du cache') . '</h3>';
        $html .= '<p><strong>' . $this->l('Mode :') . '</strong> ' . htmlspecialchars(isset($modeLabel[$mode]) ? $modeLabel[$mode] : '') . '</p>';
        $english = in_array(strtolower($this->context->language->iso_code), ['en', 'gb'], true);
        // Pas de l('Mo') : PrestaShop a son propre texte « Mo » (Monday, affiché « L. »).
        $size = number_format($stats['size'] / 1048576, 1, $english ? '.' : ',', $english ? ',' : ' ');
        $html .= '<p><strong>' . $this->l('Pages en cache :') . '</strong> ' . (int) $stats['count']
            . ' (' . $size . ' ' . ($english ? 'MB' : 'Mo') . ')</p>';
        $html .= '<form method="post" action="' . htmlspecialchars($purgeUrl) . '" style="display:inline-block;margin-right:10px">'
            . '<button type="submit" name="submitSaitocachePurge" class="btn btn-default"><i class="icon-trash"></i> '
            . $this->l('Vider le cache') . '</button></form>';
        $html .= '<a href="#" class="btn btn-default" onclick="' . htmlspecialchars($cookieJs) . '"><i class="icon-eye"></i> '
            . $this->l('Activer le mode test sur ce navigateur') . '</a> ';
        $html .= '<a href="#" class="btn btn-default" onclick="' . htmlspecialchars($removeJs) . '">'
            . $this->l('Retirer le mode test de ce navigateur') . '</a>';
        $html .= '<div id="saitocache-test-msg" class="alert alert-info" style="display:none;margin-top:10px"></div>';
        $html .= '<p style="margin-top:10px"><strong>' . $this->l('Ce navigateur :') . '</strong> '
            . ($hasCookie ? $this->l('mode test activé') : $this->l('mode test non activé')) . '</p>';
        $html .= '<hr><p>' . $this->l('Pour vérifier : ouvrez une page de la boutique, outils de développement (F12) > Réseau > cliquez sur la page > en-têtes de réponse. « X-Saito-Cache: MISS » = page calculée puis enregistrée ; « HIT » = page servie depuis le cache ; « BYPASS (raison) » = page non concernée, avec la raison (visible uniquement en mode test).') . '</p>';
        $html .= '<p>' . $this->l('Le cache n\'est jamais utilisé pour un visiteur connecté ou dont le panier contient un produit, ni pour les recherches, filtres, panier, commande et compte client. Il est vidé automatiquement à chaque modification d\'un produit, d\'une catégorie, d\'un prix, d\'une page ou d\'un contenu Creative Elements, et quand un produit passe en rupture de stock. Après un changement de réglages de la boutique ou de modules, cliquez sur « Vider le cache ».') . '</p>';
        $html .= '</div>';

        return $html;
    }
}

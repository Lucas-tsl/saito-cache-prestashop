<?php
/**
 * Environnement PrestaShop minimal (faux) pour tester physiocache.php sans boutique.
 * Chaque appel simule UNE requête HTTP : php tests/harness.php '<scénario JSON>'
 * Affiche la "génération" de la page renvoyée : si la page vient du cache, on voit
 * l'ancienne génération ; sinon la nouvelle.
 */
$s = json_decode($argv[1], true);
$work = getenv('PHYSIOCACHE_TEST_DIR') ?: sys_get_temp_dir() . '/physiocache-tests';

define('_PS_VERSION_', '1.7.7.5');
define('_PS_CACHE_DIR_', $work . '/cache/');
define('_DB_PREFIX_', 'ps_');
define('_PS_MODE_DEV_', false);
define('_PS_DEBUG_PROFILING_', !empty($s['profiling']));

$confFile = $work . '/conf.json';
$GLOBALS['CONF'] = (is_file($confFile) ? json_decode(file_get_contents($confFile), true) : []) + [
    'PHYSIOCACHE_MODE' => 2,
    'PHYSIOCACHE_TTL' => 30,
    'PHYSIOCACHE_CONTROLLERS' => 'index,category,product,cms',
    'PHYSIOCACHE_SECRET' => 'S3cr3tS3cr3tS3cr3tS3cr3t',
    'PS_SHOP_ENABLE' => 1,
    'PS_CURRENCY_DEFAULT' => 1,
    'PS_LANG_DEFAULT' => 1,
];

class Module
{
    public $name;
    public function __construct() {}
    public function l($s) { return $s; }
    public function registerHook($h) { return true; }
    public function install() { return true; }
    public function uninstall() { return true; }
    public function disable($f = false) { return true; }
}
class Configuration
{
    public static function get($k) { return isset($GLOBALS['CONF'][$k]) ? $GLOBALS['CONF'][$k] : false; }
    public static function updateValue($k, $v) { $GLOBALS['CONF'][$k] = $v; return true; }
    public static function deleteByName($k) { return true; }
}
class Tools
{
    public static function usingSecureMode() { return true; }
    public static function passwdGen($n) { return str_repeat('x', $n); }
}
class Dispatcher
{
    const FC_FRONT = 1;
    public static $c;
    public static function getInstance() { return new self(); }
    public function getController() { return self::$c; }
}
class Db
{
    public static function getInstance() { return new self(); }
    public function getValue($sql) { return $GLOBALS['CARTQTY']; }
}
class Cookie
{
    public $id_employee;
    public function __construct($n) { $this->id_employee = $GLOBALS['EMPLOYEE']; }
}
class Customer
{
    public $logged = false;
    public function isLogged() { return $this->logged; }
}
class FakeCookie
{
    public $id_customer = 0;
    public $id_cart = 0;
    public $id_currency = 1;
    public function write() {}
}
class Context
{
    public $cookie, $customer, $shop, $language, $country, $controller, $cart;
    public static $i;
    public static function getContext() { return self::$i; }
    public function getDevice() { return $GLOBALS['DEVICE']; }
}
class Product {}

$ctx = new Context();
$ctx->cookie = new FakeCookie();
$ctx->customer = new Customer();
$ctx->shop = (object) ['id' => 1];
$ctx->language = (object) ['id' => 1];
$ctx->country = (object) ['id' => 8];
$ctx->cookie->id_customer = isset($s['customer']) ? $s['customer'] : 0;
$ctx->customer->logged = !empty($s['customer']);
$ctx->cookie->id_cart = isset($s['cart']) ? $s['cart'] : 0;
$GLOBALS['CARTQTY'] = isset($s['cartqty']) ? $s['cartqty'] : 0;
$GLOBALS['EMPLOYEE'] = isset($s['employee']) ? $s['employee'] : null;
$GLOBALS['DEVICE'] = isset($s['device']) ? $s['device'] : 1;
Context::$i = $ctx;

$_SERVER['REQUEST_METHOD'] = isset($s['method']) ? $s['method'] : 'GET';
$_SERVER['REQUEST_URI'] = $s['uri'];
$_SERVER['HTTP_HOST'] = 'shop.example.com';
if (!empty($s['xhr'])) {
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
}
if (!empty($s['testcookie'])) {
    $_COOKIE['physiocache_test'] = $s['testcookie'];
}
Dispatcher::$c = $s['controller'];

require __DIR__ . '/../physiocache.php';
$m = new Physiocache();

ob_start();
register_shutdown_function(function () {
    $o = '';
    while (ob_get_level()) {
        $o = ob_get_clean() . $o;
    }
    preg_match('/gen=(\w+)/', $o, $mm);
    fwrite(STDOUT, isset($mm[1]) ? $mm[1] : 'none');
});

// 1. Début de requête : le module sert la page s'il l'a en cache (et s'arrête là).
$m->hookActionDispatcherBefore(['controller_type' => 1]);

// 2. Sinon "PrestaShop" calcule la page…
$ctx->controller = (object) [
    'php_self' => isset($s['ran']) ? $s['ran'] : $s['controller'],
    'errors' => isset($s['errors']) ? $s['errors'] : [],
    'success' => [], 'warning' => [], 'info' => [],
];
if (isset($s['code'])) {
    http_response_code($s['code']);
}
$html = '<!doctype html><html><body>PAGE ' . $s['uri'] . ' gen=' . (isset($s['gen']) ? $s['gen'] : 'A')
    . str_repeat(' ', 3000) . '</body></html>';
$p = ['html' => &$html];
if (!empty($s['purgeBeforeOutput'])) {
    $m->hookActionObjectUpdateAfter(['object' => new Product()]);
}

// 3. …et le module l'enregistre si elle est éligible.
$m->hookActionOutputHTMLBefore($p);
echo $html;

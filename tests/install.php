<?php
/**
 * Installation de Saito Cache : reprise des réglages de Physio Cache (ancien
 * nom du module) et mise hors service de l'ancien cache. Sans PrestaShop.
 * php tests/install.php  → affiche « ok … » ou « FAIL … », code 1 si échec.
 */
define('_PS_VERSION_', '8.2.7');
define('_PS_CACHE_DIR_', sys_get_temp_dir() . '/saitocache-install-' . getmypid() . '/');

class Module
{
    public $name;
    public function __construct() {}
    public function l($s) { return $s; }
    public function registerHook($h) { return true; }
    public function install() { return true; }
    public function uninstall() { return true; }
}
class Configuration
{
    public static function get($k) { return isset($GLOBALS['CONF'][$k]) ? $GLOBALS['CONF'][$k] : false; }
    public static function updateValue($k, $v) { $GLOBALS['CONF'][$k] = $v; return true; }
    public static function deleteByName($k) { unset($GLOBALS['CONF'][$k]); return true; }
}
class Tools
{
    public static function passwdGen($n) { return str_repeat('n', $n); }
}

require __DIR__ . '/../saitocache.php';

$fail = 0;
function check($label, $expected, $got)
{
    global $fail;
    if ($expected === $got) {
        echo "  ok   $label\n";
    } else {
        ++$fail;
        echo "  FAIL $label (attendu " . var_export($expected, true) . ', obtenu ' . var_export($got, true) . ")\n";
    }
}

echo "Installation sans Physio Cache\n";
$GLOBALS['CONF'] = [];
(new SaitoCache())->install();
check('mode Désactivé par défaut', 0, (int) Configuration::get('SAITOCACHE_MODE'));
check('durée de vie 30 min', 30, (int) Configuration::get('SAITOCACHE_TTL'));
check('pages par défaut', 'index,category,product,cms', Configuration::get('SAITOCACHE_CONTROLLERS'));
check('nouveau secret', str_repeat('n', 24), Configuration::get('SAITOCACHE_SECRET'));
check('aucune clé Physio Cache créée', false, Configuration::get('PHYSIOCACHE_MODE'));

echo "Installation avec Physio Cache actif\n";
$GLOBALS['CONF'] = [
    'PHYSIOCACHE_MODE' => '2',
    'PHYSIOCACHE_TTL' => '45',
    'PHYSIOCACHE_CONTROLLERS' => 'index,product',
    'PHYSIOCACHE_SECRET' => 'AncienSecretAncienSecret',
];
(new SaitoCache())->install();
check('mode Actif repris', 2, (int) Configuration::get('SAITOCACHE_MODE'));
check('durée de vie reprise', 45, (int) Configuration::get('SAITOCACHE_TTL'));
check('pages reprises', 'index,product', Configuration::get('SAITOCACHE_CONTROLLERS'));
check('secret repris', 'AncienSecretAncienSecret', Configuration::get('SAITOCACHE_SECRET'));
check('Physio Cache passé en mode Désactivé', 0, (int) Configuration::get('PHYSIOCACHE_MODE'));

echo "Installation avec Physio Cache désactivé (mode 0)\n";
$GLOBALS['CONF'] = ['PHYSIOCACHE_MODE' => '0', 'PHYSIOCACHE_TTL' => '10'];
(new SaitoCache())->install();
check('mode 0 repris tel quel', 0, (int) Configuration::get('SAITOCACHE_MODE'));
check('durée de vie reprise', 10, (int) Configuration::get('SAITOCACHE_TTL'));
check('pages par défaut si absentes', 'index,category,product,cms', Configuration::get('SAITOCACHE_CONTROLLERS'));

echo "\n" . ($fail ? "$fail échec(s)" : 'installation : tout est conforme') . "\n";
exit($fail ? 1 : 0);

<?php
/**
 * 2.1.2 : le menu Saito reste ouvert sur la configuration du module
 * (hook actionAdminMenuTabsModifier), logo aligné sur les icônes natives.
 *
 * @license   https://opensource.org/licenses/MIT MIT
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * @param SaitoCache $module
 *
 * @return bool
 */
function upgrade_module_2_1_2($module)
{
    return $module->installSaitoMenu();
}

<?php
/**
 * Saito Cache 2.1.0 : menu Saito du back-office (Personnaliser > Saito).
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
function upgrade_module_2_1_0($module)
{
    return $module->installSaitoMenu();
}

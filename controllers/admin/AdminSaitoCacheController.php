<?php
/**
 * Saito > Saito Cache : ouvre la configuration du module.
 *
 * @license   https://opensource.org/licenses/MIT MIT
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminSaitoCacheController extends ModuleAdminController
{
    public function initContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules', true, [], ['configure' => 'saitocache']));
    }
}

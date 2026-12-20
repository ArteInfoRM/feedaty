<?php
/**
 * Local Feedaty changes by Tecnoacquisti.com.
 *
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Preserve existing queue entries and settings when upgrading from Feedaty 8.3.12. */
function upgrade_module_8_4_0(Feedaty $module): bool
{
    return $module->installDeliveryStorage();
}

<?php
/**
 * Copyright 2026 Tecnoacquisti.com
 *
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Preserve queued deliveries and all shop settings during the compatibility upgrade. */
function upgrade_module_8_5_0(Feedaty $module): bool
{
    return $module->checkCompliancy();
}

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

/** Advance the installed version without overriding inherited shop preferences. */
function upgrade_module_8_4_1(Feedaty $module): bool
{
    return is_file(__DIR__ . '/../lib/FeedatyConsentWidget.php')
        && is_file(__DIR__ . '/../views/js/feedaty-consent.js')
        && is_file(__DIR__ . '/../views/templates/hook/feedaty-consent.tpl');
}

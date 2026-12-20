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

/** Extract inert widget settings without forwarding vendor HTML into the page. */
final class FeedatyConsentWidget
{
    private const ATTRIBUTES = [
        'data-ver', 'data-id', 'data-type', 'data-variant', 'data-lang',
        'data-gui', 'data-snippets', 'data-location', 'data-sku',
    ];

    /** Only the fixed attribute names below may reach the Smarty template. */
    public static function attributes(string $markup): array
    {
        if ($markup === '' || strlen($markup) > 65536 || strpos($markup, "\0") !== false
            || !class_exists(DOMDocument::class)) {
            return [];
        }

        $document = new DOMDocument();
        if (!$document->loadHTML($markup, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return [];
        }

        foreach ($document->getElementsByTagName('div') as $node) {
            if (!preg_match('/(?:^|\s)feedaty_widget(?:\s|$)/', $node->getAttribute('class'))) {
                continue;
            }

            $attributes = [];
            foreach (self::ATTRIBUTES as $name) {
                if (!$node->hasAttribute($name)) {
                    continue;
                }
                $value = $node->getAttribute($name);
                if (!preg_match('/^[a-zA-Z0-9._: -]{0,128}$/D', $value)) {
                    return [];
                }
                $attributes[$name] = $value;
            }

            if (empty($attributes['data-type']) || empty($attributes['data-variant'])) {
                return [];
            }

            return $attributes;
        }

        return [];
    }
}

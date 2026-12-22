<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Utility;

/**
 * Icon identifier the Core shows for a page without custom icon, from
 * $GLOBALS['TCA']['pages']['ctrl']['typeicon_classes'].
 *
 * Page types of other extensions may not register "<doktype>-hideinmenu" or "<doktype>-root",
 * and the Core has no "255-root": every key falls back to the next one, down to "default".
 * See https://docs.typo3.org/m/typo3/reference-coreapi/13.4/en-us/ApiOverview/PageTypes/CreateNewPageType.html#page-types-example
 */
final class DefaultPageIcon
{
    private const FALLBACK = 'apps-pagetree-page-default';

    public static function identifier(int $doktype, bool $navHide, bool $isSiteroot): string
    {
        $typeIcons = $GLOBALS['TCA']['pages']['ctrl']['typeicon_classes'] ?? [];
        $icon = (string)($typeIcons[$doktype] ?? $typeIcons['default'] ?? self::FALLBACK);
        if ($navHide && isset($typeIcons[$doktype . '-hideinmenu'])) {
            $icon = (string)$typeIcons[$doktype . '-hideinmenu'];
        }
        if ($isSiteroot && isset($typeIcons[$doktype . '-root'])) {
            $icon = (string)$typeIcons[$doktype . '-root'];
        }
        return $icon;
    }
}

<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Utility;

use TYPO3\CMS\Core\Domain\Repository\PageRepository;

/**
 * Variants of the page icons (values of pages.module): "-s" for shortcut pages, "-h" for pages hidden in menu.
 */
final class PageIconVariants
{
    private const SHORTCUT = '-s';
    private const HIDDEN_IN_MENU = '-h';

    /**
     * TCA items of pages.module, by value
     *
     * @return array<string, array<string, mixed>>
     */
    public static function items(): array
    {
        return array_column($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] ?? [], null, 'value');
    }

    public static function isVariant(string $value): bool
    {
        return self::isShortcut($value) || str_ends_with($value, self::HIDDEN_IN_MENU);
    }

    public static function isShortcut(string $value): bool
    {
        return str_ends_with($value, self::SHORTCUT);
    }

    /**
     * Value without its variant suffix; a value whose plain icon is not declared stays as it is
     *
     * @param array<string, mixed> $items result of items()
     */
    public static function base(string $value, array $items): string
    {
        $base = self::isVariant($value) ? substr($value, 0, -2) : $value;
        return isset($items[$base]) ? $base : $value;
    }

    /**
     * The values, each followed by its possible variants
     *
     * @param string[] $values values without variant suffix
     * @return string[]
     */
    public static function withVariants(array $values): array
    {
        $result = [];
        foreach ($values as $value) {
            array_push($result, $value, $value . self::SHORTCUT, $value . self::HIDDEN_IN_MENU);
        }
        return $result;
    }

    /**
     * Value matching the page: shortcut variant first, then hidden in menu variant, when they are declared
     *
     * @param array<string, mixed> $items result of items()
     */
    public static function forPage(string $value, int $doktype, bool $navHide, array $items): string
    {
        if ($value === '') {
            return '';
        }
        $base = self::base($value, $items);
        if ($doktype === PageRepository::DOKTYPE_SHORTCUT && isset($items[$base . self::SHORTCUT])) {
            return $base . self::SHORTCUT;
        }
        if ($navHide && isset($items[$base . self::HIDDEN_IN_MENU])) {
            return $base . self::HIDDEN_IN_MENU;
        }
        return $base;
    }
}

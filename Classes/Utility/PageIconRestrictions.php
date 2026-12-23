<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Utility;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Icons left by the page TSconfig TCEFORM.pages.module.keepItems and removeItems. The variants ("-h", "-s")
 * follow their icon and the default icon ('') is always allowed.
 * See https://docs.typo3.org/m/typo3/reference-typoscript/14.3/en-us/PageTsconfig/TceForm.html
 */
final readonly class PageIconRestrictions
{
    /**
     * @param string[]|null $keepItems null: every icon is kept
     * @param string[] $removeItems
     */
    private function __construct(private ?array $keepItems, private array $removeItems) {}

    public static function forPage(int $pageId, int $doktype): self
    {
        $config = $pageId > 0
            ? (BackendUtility::getPagesTSconfig($pageId)['TCEFORM.']['pages.']['module.'] ?? [])
            : [];
        // Settings of the page type override the general ones
        return self::fromConfig(array_replace($config, $config['types.'][$doktype . '.'] ?? []));
    }

    /**
     * @param array<string, mixed> $config TCEFORM.pages.module, with the settings of the page type merged
     */
    public static function fromConfig(array $config): self
    {
        $items = PageIconVariants::items();
        $keepItems = is_string($config['keepItems'] ?? null)
            ? array_map(
                static fn(string $value): string => PageIconVariants::base($value, $items),
                GeneralUtility::trimExplode(',', $config['keepItems'], true)
            )
            : null;
        // A variant cannot be removed alone: the page would lose its icon when it is hidden in menu
        $removeItems = is_string($config['removeItems'] ?? null)
            ? array_filter(
                GeneralUtility::trimExplode(',', $config['removeItems'], true),
                static fn(string $value): bool => PageIconVariants::base($value, $items) === $value
            )
            : [];
        return new self($keepItems, array_values($removeItems));
    }

    /**
     * @param string $icon value without variant suffix; '' (default icon of the page type) is always allowed
     */
    public function allows(string $icon): bool
    {
        return $icon === ''
            || (($this->keepItems === null || in_array($icon, $this->keepItems, true)) && !in_array($icon, $this->removeItems, true));
    }

    /**
     * Same settings for the select box of the page properties, where the Core compares every value separately
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function applyTo(array $config): array
    {
        if ($this->keepItems !== null) {
            // Leading comma: the default icon ('')
            $config['keepItems'] = ',' . implode(',', PageIconVariants::withVariants($this->keepItems));
        }
        if (isset($config['removeItems'])) {
            $config['removeItems'] = implode(',', PageIconVariants::withVariants($this->removeItems));
        }
        return $config;
    }
}

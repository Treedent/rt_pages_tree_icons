<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Hooks;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\MathUtility;

/**
 * Keeps the page icon (pages.module) in step with "Page hidden in menu" (pages.nav_hide),
 * whatever the page is saved with (page properties, list module, Page Tree Icons module...):
 * - hidden in menu: the "-h" variant of the icon is used when it exists;
 * - shown in menu: the "-h" suffix is removed.
 * The Core shows the "contains-<module>" icon for any page with a module value and ignores nav_hide.
 * See https://docs.typo3.org/m/typo3/reference-coreapi/13.4/en-us/ApiOverview/Hooks/DataHandler/Index.html
 */
final class HiddenInMenuIconHook
{
    private const SUFFIX = '-h';

    /**
     * @param array<string, mixed> $incomingFieldArray
     * @param int|string $id
     */
    public function processDatamap_preProcessFieldArray(array &$incomingFieldArray, string $table, $id, DataHandler $dataHandler): void
    {
        if ($table !== 'pages'
            || (!array_key_exists('module', $incomingFieldArray) && !array_key_exists('nav_hide', $incomingFieldArray))
        ) {
            return;
        }

        // Current values of the page, in the workspace of the user (live record otherwise)
        $record = MathUtility::canBeInterpretedAsInteger($id)
            ? (BackendUtility::getRecordWSOL('pages', (int)$id, 'module,nav_hide') ?? [])
            : [];
        $module = (string)($incomingFieldArray['module'] ?? $record['module'] ?? '');
        if ($module === '') {
            return;
        }
        $navHide = (bool)($incomingFieldArray['nav_hide'] ?? $record['nav_hide'] ?? false);

        $base = str_ends_with($module, self::SUFFIX) ? substr($module, 0, -strlen(self::SUFFIX)) : $module;
        $wanted = $navHide && $this->isDeclared($base . self::SUFFIX) ? $base . self::SUFFIX : $base;
        if (!$navHide && !$this->isDeclared($base)) {
            // An "-h" value without a plain variant stays as it is
            $wanted = $module;
        }
        if ($wanted !== $module) {
            $incomingFieldArray['module'] = $wanted;
        }
    }

    private function isDeclared(string $value): bool
    {
        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] ?? [] as $item) {
            if ((string)($item['value'] ?? '') === $value) {
                return true;
            }
        }
        return false;
    }
}

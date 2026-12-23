<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Hooks;

use Syradev\RtPagesTreeIcons\Utility\PageIconVariants;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\MathUtility;

/**
 * Keeps the page icon (pages.module) in step with "Page hidden in menu" (pages.nav_hide) and the page type,
 * whatever the page is saved with (page properties, list module, Page Tree Icons module...):
 * - hidden in menu: the "-h" variant of the icon is used when it exists;
 * - shortcut page: the "-s" variant of the icon is used when it exists;
 * - otherwise: the suffix is removed.
 * The Core shows the "contains-<module>" icon for any page with a module value and ignores nav_hide.
 * See https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/Events/Hooks/Index.html
 */
final class HiddenInMenuIconHook
{
    /**
     * Runs before the Core copies the fields shared by all languages ("module" is one of them) to the
     * translations, so these get the variant of the page in the default language.
     */
    public function processDatamap_beforeStart(DataHandler $dataHandler): void
    {
        foreach ($dataHandler->datamap['pages'] ?? [] as $id => $fields) {
            if (is_array($fields)) {
                $dataHandler->datamap['pages'][$id] = $this->withIconVariant($id, $fields);
            }
        }
    }

    /**
     * Runs after the Core has checked the fields: sets the variant for the users who may hide a page in menu or
     * change its type but not edit its icon (the Core has then removed "module" from the fields), and for the
     * new pages that get their icon from TCAdefaults.
     *
     * @param array<string, mixed> $fieldArray
     */
    public function processDatamap_postProcessFieldArray(string $status, string $table, int|string $id, array &$fieldArray, DataHandler $dataHandler): void
    {
        if ($table !== 'pages') {
            return;
        }
        $record = $status === 'new' ? [] : (BackendUtility::getRecord('pages', (int)$id, 'module,nav_hide,doktype,l10n_parent', '', false) ?? []);
        $parent = (int)($fieldArray['l10n_parent'] ?? $record['l10n_parent'] ?? 0);
        if ($parent === 0) {
            $fieldArray = $this->withIconVariant($id, $fieldArray, $record);
        } elseif ($status !== 'new' && !$dataHandler->BE_USER->check('non_exclude_fields', 'pages:module')) {
            // The page in the default language is saved first
            $module = (string)(BackendUtility::getRecordWSOL('pages', $parent, 'module')['module'] ?? '');
            if ($module !== (string)($record['module'] ?? '')) {
                $fieldArray['module'] = $module;
            }
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, mixed>|null $record current values of the page, read when null
     * @return array<string, mixed>
     */
    private function withIconVariant(int|string $id, array $fields, ?array $record = null): array
    {
        if (array_intersect_key($fields, ['module' => 1, 'nav_hide' => 1, 'doktype' => 1]) === []) {
            return $fields;
        }

        // Current values of the page, in the workspace of the user (live record otherwise)
        $record ??= MathUtility::canBeInterpretedAsInteger($id)
            ? (BackendUtility::getRecordWSOL('pages', (int)$id, 'module,nav_hide,doktype,l10n_parent') ?? [])
            : [];
        if ((int)($fields['l10n_parent'] ?? $record['l10n_parent'] ?? 0) > 0) {
            // Translation: its icon is the one of the page in the default language
            return $fields;
        }
        $module = (string)($fields['module'] ?? $record['module'] ?? '');
        if ($module === '') {
            return $fields;
        }
        $wanted = PageIconVariants::forPage(
            $module,
            (int)($fields['doktype'] ?? $record['doktype'] ?? PageRepository::DOKTYPE_DEFAULT),
            (bool)($fields['nav_hide'] ?? $record['nav_hide'] ?? false),
            PageIconVariants::items()
        );
        if ($wanted !== $module) {
            $fields['module'] = $wanted;
        }
        return $fields;
    }
}

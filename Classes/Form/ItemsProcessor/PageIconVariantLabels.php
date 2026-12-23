<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Form\ItemsProcessor;

use Syradev\RtPagesTreeIcons\Utility\PageIconVariants;
use TYPO3\CMS\Core\DataHandling\ItemsProcessorContext;
use TYPO3\CMS\Core\DataHandling\ItemsProcessorInterface;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Schema\Struct\SelectItemCollection;

/**
 * "Contains Plugin" select box: tells the "-h" and "-s" variants from their icon, which has the same label.
 * See https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/14.0/Feature-107889-IntroduceTCAOptionItemsProcessors.html
 */
final class PageIconVariantLabels implements ItemsProcessorInterface
{
    private const LANGUAGE_FILE = 'LLL:EXT:rt_pages_tree_icons/Resources/Private/Language/locallang.xlf:';

    public function processItems(SelectItemCollection $items, ItemsProcessorContext $context): SelectItemCollection
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        if (!$languageService instanceof LanguageService) {
            return $items;
        }
        $declaredItems = PageIconVariants::items();
        $result = new SelectItemCollection();
        foreach ($items as $item) {
            $value = (string)$item->getValue();
            // Values of other extensions that only look like a variant are left alone
            if (PageIconVariants::base($value, $declaredItems) !== $value) {
                $suffix = PageIconVariants::isShortcut($value) ? 'variant.shortcut' : 'variant.hiddenInMenu';
                $item = $item->withLabel(
                    $languageService->sL($item->getLabel()) . ' ' . $languageService->sL(self::LANGUAGE_FILE . $suffix)
                );
            }
            $result->add($item);
        }
        return $result;
    }
}

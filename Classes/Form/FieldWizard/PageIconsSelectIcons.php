<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Form\FieldWizard;

use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Backend\Form\Utility\FormEngineUtility;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Icon list of the "Contains Plugin" page field (pages.module), shown in
 * Page properties > Behaviour > Use as Container.
 *
 * Same output as the Core "selectIcons" field wizard, without the "-h" (hidden in menu) and
 * "-s" (shortcut) items: they are variants of other icons and stay available in the select box.
 * The item counter still counts every item, so data-select-index keeps pointing at the right option.
 * Registered icons are shown at the medium size (32px) instead of the Core small size (16px).
 */
final class PageIconsSelectIcons extends AbstractNode
{
    public const RENDER_TYPE = 'rtPagesTreeIconsSelectIcons';

    /**
     * Value suffixes of the icon variants left out of the list
     */
    private const HIDDEN_SUFFIXES = ['-h', '-s'];

    /**
     * @return array<string, mixed>
     */
    public function render(): array
    {
        $result = $this->initializeResultArray();
        $fieldValue = (string)($this->data['databaseRow'][$this->data['fieldName']][0] ?? '');

        $iconRegistry = GeneralUtility::makeInstance(IconRegistry::class);
        $iconFactory = GeneralUtility::makeInstance(IconFactory::class);

        $html = [];
        $selectItemCounter = 0;
        foreach ($this->data['parameterArray']['fieldConf']['config']['items'] ?? [] as $item) {
            $value = (string)($item['value'] ?? '');
            if ($value === '--div--') {
                continue;
            }
            $label = (string)($item['label'] ?? '');
            $icon = '';
            if (!empty($item['icon']) && !$this->isVariant($value)) {
                $icon = $iconRegistry->isRegistered((string)$item['icon'])
                    ? $iconFactory->getIcon((string)$item['icon'], IconSize::MEDIUM)->setTitle($label)->render()
                    : FormEngineUtility::getIconHtml($item['icon'], $label, $label);
            }
            if ($icon !== '') {
                $html[] = '<div class="form-wizard-icon-list-item">';
                $html[] = '<button type="button" class="' . ($fieldValue === $value ? ' active' : '') . '"'
                    . ' title="' . htmlspecialchars($label, ENT_COMPAT, 'UTF-8', false) . '"'
                    . ' data-select-index="' . $selectItemCounter . '">';
                $html[] = $icon;
                $html[] = '</button>';
                $html[] = '</div>';
            }
            $selectItemCounter++;
        }

        if ($html !== []) {
            $result['html'] = '<div class="t3js-forms-select-single-icons form-wizard-icon-list">'
                . LF . implode(LF, $html) . LF . '</div>';
        }
        return $result;
    }

    private function isVariant(string $value): bool
    {
        foreach (self::HIDDEN_SUFFIXES as $suffix) {
            if (str_ends_with($value, $suffix)) {
                return true;
            }
        }
        return false;
    }
}

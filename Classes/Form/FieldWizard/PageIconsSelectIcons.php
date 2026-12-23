<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Form\FieldWizard;

use Syradev\RtPagesTreeIcons\Utility\PageIconVariants;
use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\SystemResource\Exception\SystemResourceException;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;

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

    public function __construct(
        private readonly IconRegistry $iconRegistry,
        private readonly IconFactory $iconFactory,
        private readonly SystemResourceFactory $resourceFactory,
        private readonly SystemResourcePublisherInterface $resourcePublisher,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function render(): array
    {
        $result = $this->initializeResultArray();
        // The icon of a page using a variant is the selected one
        $fieldValue = PageIconVariants::base(
            (string)($this->data['databaseRow'][$this->data['fieldName']][0] ?? ''),
            PageIconVariants::items()
        );

        $html = [];
        $selectItemCounter = 0;
        foreach ($this->data['parameterArray']['fieldConf']['config']['items'] ?? [] as $item) {
            $value = (string)($item['value'] ?? '');
            if ($value === '--div--') {
                continue;
            }
            $label = (string)($item['label'] ?? '');
            $icon = '';
            if (!empty($item['icon']) && !PageIconVariants::isVariant($value)) {
                $icon = $this->renderIcon((string)$item['icon'], $label);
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

    /**
     * Registered icon, or image file (items of other extensions)
     */
    private function renderIcon(string $icon, string $label): string
    {
        if (!$this->iconRegistry->isRegistered($icon)) {
            try {
                $uri = $this->resourcePublisher->generateUri($this->resourceFactory->createPublicResource($icon), null);
                return '<img loading="lazy" src="' . htmlspecialchars((string)$uri) . '" alt="' . htmlspecialchars($label) . '">';
            } catch (SystemResourceException) {
                // Neither an icon nor a file: the Core "not found" icon is shown
            }
        }
        return $this->iconFactory->getIcon($icon, IconSize::MEDIUM)->setTitle($label)->render();
    }
}

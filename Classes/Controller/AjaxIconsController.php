<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use Syradev\RtPagesTreeIcons\Utility\DefaultPageIcon;
use Syradev\RtPagesTreeIcons\Utility\PageIconRestrictions;
use Syradev\RtPagesTreeIcons\Utility\PageIconVariants;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Fluid\View\FluidViewAdapter;

/***************************************************************
 *
 *  Copyright notice
 *
 *  (c) 2026 Regis TEDONE <syradev@proton.me>, Syradev
 *
 *  All rights reserved
 *
 *  This script is part of the TYPO3 project. The TYPO3 project is
 *  free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 ***************************************************************/


/**
 * Ajax Icons Controller (targets of Configuration/Backend/AjaxRoutes.php, where the routes
 * inherit the access rights of the "Page Tree Icons" module)
 */
final class AjaxIconsController
{
    /**
     * Tabs of the extension (groups of the TCA items), in their order
     */
    private const GROUPS = ['default', 'page', 'folder', 'symbol', 'app', 'ai', 'social', 'alphanum'];

    public function __construct(
        private readonly ViewFactoryInterface $viewFactory,
        private readonly IconRegistry $iconRegistry,
    ) {}

    /**
     * Ajax function to render All icons listed by category
     *
     * @param ServerRequestInterface $request
     * @return ResponseInterface
     */
    public function getAllIconsAction(ServerRequestInterface $request): ResponseInterface
    {
        $postVars = (array)$request->getParsedBody();
        $pageModule = (string)($postVars['pageModule'] ?? '');
        $restrictions = PageIconRestrictions::forPage((int)($postVars['pageId'] ?? 0), (int)($postVars['pageDoktype'] ?? 1));
        $icons = $this->availableIcons($restrictions);

        if (isset($postVars['action']) && $postVars['action'] === 'iconsHelper') {
            $pageModule = $pageModule ?: PageIconsController::HELPER_INITIAL_ICON;
        } else {
            $defaultPageIcon = DefaultPageIcon::identifier(
                (int)($postVars['pageDoktype'] ?? 1),
                (bool)($postVars['pageNavHide'] ?? false),
                (bool)($postVars['pageIsSiteroot'] ?? false)
            );
            // Set first icon : default page type
            array_unshift($icons, [
                (string)LocalizationUtility::translate('defaultPageType', 'rt_pages_tree_icons'),
                '',
                $defaultPageIcon,
                'default',
                'svg'
            ]);
        }

        $items = PageIconVariants::items();
        $isDeclared = $pageModule !== '' && isset($items[$pageModule]);
        $tabs = $this->tabs($icons);
        $activeTab = $isDeclared ? ((string)($items[$pageModule]['group'] ?? '') ?: 'default') : 'default';
        if (!isset($tabs[$activeTab])) {
            // The icon of the page, or its whole category, is not available
            $activeTab = (string)array_key_first($tabs);
        }

        return new HtmlResponse($this->getPartialTemplate('PageIcons/AllIcons', [
            'tabs' => $tabs,
            'activeTab' => $activeTab,
            'selectedIcon' => $isDeclared ? PageIconVariants::base($pageModule, $items) : '',
        ]));
    }

    /**
     * Icons offered by the module, with their translated label: neither the variants (applied automatically)
     * nor the icons removed by page TSconfig
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: mixed}>
     */
    private function availableIcons(PageIconRestrictions $restrictions): array
    {
        $icons = [];
        foreach (PageIconVariants::items() as $item) {
            $icon = self::itemAsList($item);
            if ($icon[0] === '' || $icon[1] === 'fe_users' || PageIconVariants::isVariant($icon[1]) || !$restrictions->allows($icon[1])) {
                continue;
            }
            // Label of any form: LLL:EXT:..., TYPO3 v14 translation domain, or plain text
            $icon[0] = $this->getLanguageService()->sL($icon[0]);
            $icon[3] = $icon[3] ?: 'default';
            // Some default icons have no description
            $icon[4] ??= 'svg';
            $icons[] = $icon;
        }
        return $icons;
    }

    /**
     * Icons by tab: the groups of the TCA field ("itemGroups"), then the groups other extensions use without
     * declaring them. Groups without icon have no tab.
     *
     * @param list<array{0: string, 1: string, 2: string, 3: string, 4: mixed}> $icons
     * @return array<string, array{id: string, label: string, icons: list<array{0: string, 1: string, 2: string, 3: string, 4: mixed}>}>
     */
    private function tabs(array $icons): array
    {
        $iconsByGroup = [];
        foreach ($icons as $icon) {
            $iconsByGroup[$icon[3]][] = $icon;
        }
        $groups = $GLOBALS['TCA']['pages']['columns']['module']['config']['itemGroups'] ?? [];
        // Own tabs first and in their order, whatever extension declared its groups before
        $groups = array_replace(array_flip(self::GROUPS), $groups);
        $tabs = [];
        foreach ($groups + array_combine(array_keys($iconsByGroup), array_keys($iconsByGroup)) as $group => $label) {
            if (isset($iconsByGroup[$group])) {
                $tabs[$group] = [
                    'id' => 'tab-' . preg_replace('/[^a-z0-9_-]/i', '-', (string)$group),
                    'label' => $this->getLanguageService()->sL((string)$label),
                    'icons' => $iconsByGroup[$group],
                ];
            }
        }
        return $tabs;
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }

    /**
     * Returns a TCA select item as the list used by the templates:
     * [0 => label, 1 => value, 2 => icon, 3 => group, 4 => description].
     *
     * @param array<string, mixed> $item
     * @return array{0: string, 1: string, 2: string, 3: string, 4: mixed}
     */
    private static function itemAsList(array $item): array
    {
        return [
            (string)($item['label'] ?? ''),
            (string)($item['value'] ?? ''),
            (string)($item['icon'] ?? ''),
            (string)($item['group'] ?? ''),
            $item['description'] ?? null,
        ];
    }

    /**
     * Get partial template html from its name
     *
     * @param string $partialName
     * @param array<string, mixed> $variables
     * @return string
     */
    private function getPartialTemplate(string $partialName, array $variables = []): string
    {
        // StandaloneView is deprecated since TYPO3 v13.3, views are created by the ViewFactory
        $view = $this->viewFactory->create(new ViewFactoryData(
            partialRootPaths: ['EXT:rt_pages_tree_icons/Resources/Private/Partials'],
            format: 'html',
        ));
        if (!$view instanceof FluidViewAdapter) {
            throw new \RuntimeException('A Fluid view is needed to render partials', 1766300000);
        }
        // null: the whole partial ('' would be read as the name of a section)
        return (string)$view->renderPartial($partialName, null, $variables);
    }

    /**
     * Ajax function to search icons
     *
     * @param ServerRequestInterface $request
     * @return ResponseInterface
     * @noinspection PhpUnused
     */
    public function searchIconsAction(ServerRequestInterface $request): ResponseInterface
    {
        $postVars = (array)$request->getParsedBody();
        $words = GeneralUtility::trimExplode(' ', (string)($postVars['searchWords'] ?? ''), true);
        $icons = [];
        $restrictions = PageIconRestrictions::forPage((int)($postVars['pageId'] ?? 0), (int)($postVars['pageDoktype'] ?? 1));
        if ($words === []) {
            return new HtmlResponse($this->getPartialTemplate('PageIcons/FindIcons', ['icons' => []]));
        }
        foreach ($this->availableIcons($restrictions) as $icon) {
            // Searched text: label, value and colour words of the description. The icon identifier
            // (apps-pagetree-...) and the "svg" marker are left out: every icon would match them.
            $iconInfos = $icon[0] . ' ' . $icon[1] . ' ' . preg_replace('/\bsvg\b/i', '', (string)$icon[4]);
            foreach ($words as $word) {
                if (mb_stripos($iconInfos, $word) === false) {
                    continue 2;
                }
            }
            $icons[] = $icon;
        }
        $iconsVars = [
            'icons' => $icons,
            'selectedIcon' => (string)($postVars['selectedIcon'] ?? ''),
        ];
        return new HtmlResponse($this->getPartialTemplate('PageIcons/FindIcons', $iconsVars));
    }

    /**
     * Ajax function to render Selected helper icon
     *
     * @param ServerRequestInterface $request
     * @return ResponseInterface
     * @noinspection PhpUnused
     */
    public function setNewIconAction(ServerRequestInterface $request): ResponseInterface
    {
        $postVars = (array)$request->getParsedBody();
        $newIconName = (string)($postVars['newIconName'] ?? '');
        $newIconSize = (string)($postVars['newIconSize'] ?? 'large');
        if (!in_array($newIconSize, ['default', 'small', 'medium', 'large', 'mega'], true)) {
            $newIconSize = 'large';
        }
        $semiTransparent = (string)($postVars['semiTransparent'] ?? 'false');

        $newIcon = [];

        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] as $declared_icons) {
            $declared_icons = self::itemAsList($declared_icons);
            if ($declared_icons[1] === $newIconName) {
                $newIcon = [
                    'icon' => $declared_icons[2],
                    'iconSize' => $newIconSize
                ];
                // Semi-transparent variant, only for the icons that have one
                if ($semiTransparent === 'true' && $this->iconRegistry->isRegistered($newIcon['icon'] . '-h')) {
                    $newIcon['icon'] .= '-h';
                }
                break;
            }
        }
        if ($newIcon === []) {
            return new JsonResponse(['error' => 'Unknown icon'], 400);
        }
        $newIconInfos = [
            'partialView' => $this->getPartialTemplate('PageIcons/NewIcon', $newIcon),
            'icon' => $newIcon['icon']
        ];
        return new JsonResponse(['newIconInfos' => $newIconInfos]);
    }
}
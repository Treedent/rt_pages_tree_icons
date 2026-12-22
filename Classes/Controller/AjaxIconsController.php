<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use Syradev\RtPagesTreeIcons\Utility\DefaultPageIcon;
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
 *  the Free Software Foundation; either version 3 of the License, or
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
 * Ajax Icons Controller (targets of Configuration/Backend/AjaxRoutes.php)
 */
final class AjaxIconsController
{
    public function __construct(
        private readonly ViewFactoryInterface $viewFactory,
        private readonly ModuleProvider $moduleProvider,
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
        if (!$this->hasModuleAccess()) {
            return new HtmlResponse('', 403);
        }
        $postVars = (array)$request->getParsedBody();
        $pageModule = $selectedIcon = '';
        $tab = 'default';
        $icons = [];

        if (isset($postVars['action']) && $postVars['action'] === 'iconsHelper') {
            $tab = 'symbol';
            $selectedIcon = PageIconsController::HELPER_INITIAL_ICON;
        } else {
            $pageModule = (string)($postVars['pageModule'] ?? '');
            $pageDoktype = (int)($postVars['pageDoktype'] ?? 1);
            $pageNavHide = (bool)($postVars['pageNavHide'] ?? false);
            $pageIsSiteroot = (bool)($postVars['pageIsSiteroot'] ?? false);
            $defaultPageIcon = DefaultPageIcon::identifier($pageDoktype, $pageNavHide, $pageIsSiteroot);
            // Set first icon : default page type
            $icons[0] = [
                LocalizationUtility::translate('defaultPageType', 'rt_pages_tree_icons'),
                '',
                $defaultPageIcon,
                'default',
                'svg'
            ];
        }

        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] as $declared_icons) {

            $declared_icons = self::itemAsList($declared_icons);

            if ($declared_icons[1] === 'fe_users') {
                continue;
            }

            if (empty($declared_icons[3])) {
                $declared_icons[3] = 'default';
            }

            if (empty($declared_icons[0])) {
                continue;
            }

            //Get Page icon class
            if (!empty($pageModule) && $declared_icons[1] === $pageModule) {
                $selectedIcon = $pageModule;
                if (str_ends_with($pageModule, '-s') || str_ends_with($pageModule, '-h')) {
                    $selectedIcon = substr($pageModule, 0, -2);
                }
                // Set tab
                $tab = $declared_icons[3];
            }

            //Remove Shortcut and Semi-transparent Icons
            if (str_ends_with($declared_icons[1], '-s') || str_ends_with($declared_icons[1], '-h')) {
                continue;
            }

            // Some default icons have no description
            if (!isset($declared_icons[4])) {
                $declared_icons[4] = 'svg';
            }

            // Get icons label
            if (str_starts_with($declared_icons[0], 'LLL')) {
                $declared_icons[0] = LocalizationUtility::translate($declared_icons[0], 'rt_pages_tree_icons');
            }
            $icons[] = $declared_icons;
        }

        $iconsVars = [
            'icons' => $icons,
            'tab' => $tab,
            'selectedIcon' => $selectedIcon
        ];
        return new HtmlResponse($this->getPartialTemplate('PageIcons/AllIcons', $iconsVars));
    }

    /**
     * The AJAX routes serve the "Page Tree Icons" module only: the user needs access to it
     * (same check as the Core module routing: module access rights and workspace restrictions)
     */
    private function hasModuleAccess(): bool
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        return $backendUser instanceof BackendUserAuthentication
            && $this->moduleProvider->accessGranted('web_RtPagesTreeIconsRtptim1', $backendUser);
    }

    /**
     * Returns a TCA select item as the list used by the templates:
     * [0 => label, 1 => value, 2 => icon, 3 => group, 4 => description].
     * Items are read by their keys (associative TCA items, TYPO3 v12.3+, required in v13),
     * see https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/12.3/Deprecation-99739-IndexedArrayKeysForTCAItems.html
     *
     * @param array<int|string, mixed> $item
     * @return array{0: string, 1: string, 2: string, 3: string, 4: mixed}
     */
    private static function itemAsList(array $item): array
    {
        return [
            (string)($item['label'] ?? $item[0] ?? ''),
            (string)($item['value'] ?? $item[1] ?? ''),
            (string)($item['icon'] ?? $item[2] ?? ''),
            (string)($item['group'] ?? $item[3] ?? ''),
            $item['description'] ?? $item[4] ?? null,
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
        if (!$this->hasModuleAccess()) {
            return new HtmlResponse('', 403);
        }
        $postVars = (array)$request->getParsedBody();
        $words = GeneralUtility::trimExplode(' ', (string)($postVars['searchWords'] ?? ''), true);
        $icons = [];
        if ($words === []) {
            return new HtmlResponse($this->getPartialTemplate('PageIcons/FindIcons', ['icons' => []]));
        }
        // Search words are matched literally: regex characters such as "(" must not break the pattern
        $searchWords = '/' . implode('|', array_map(static fn(string $word): string => preg_quote($word, '/'), $words)) . '/i';

        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] as $declared_icons) {
            $declared_icons = self::itemAsList($declared_icons);
            if ($declared_icons[1] === 'fe_users') {
                continue;
            }
            if (empty($declared_icons[3])) {
                $declared_icons[3] = 'default';
            }
            if (empty($declared_icons[0])) {
                continue;
            }

            // Get icons label
            if (str_starts_with($declared_icons[0], 'LLL')) {
                $declared_icons[0] = LocalizationUtility::translate($declared_icons[0], 'rt_pages_tree_icons');
            }

            // Some default icons have no description
            if (!isset($declared_icons[4])) {
                $declared_icons[4] = 'svg';
            }

            // Searched text: label, value and colour words of the description. The icon identifier
            // (apps-pagetree-...) and the "svg" marker are left out: every icon would match them.
            $iconInfos = $declared_icons[0] . ' ' . $declared_icons[1] . ' '
                . preg_replace('/\bsvg\b/i', '', (string)$declared_icons[4]);

            //Remove Shortcut and Semi-transparent Icons
            if (str_ends_with($declared_icons[1], '-s') || str_ends_with($declared_icons[1], '-h')) {
                continue;
            }

            //Search comparison
            if (preg_match($searchWords, $iconInfos)) {
                $icons[] = $declared_icons;
            }
        }
        $iconsVars = [
            'icons' => $icons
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
        if (!$this->hasModuleAccess()) {
            return new JsonResponse(['error' => 'Access denied'], 403);
        }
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
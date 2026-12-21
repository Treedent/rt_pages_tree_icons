<?php

/** @noinspection PhpDeprecationInspection */

/** @noinspection DuplicatedCode */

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

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Controller;

use Psr\Http\Message\ResponseInterface;
use Syradev\RtPagesTreeIcons\Components\Search\SearchComponent;
use Syradev\RtPagesTreeIcons\Utility\DefaultPageIcon;
use TYPO3\CMS\Backend\Routing\Exception\RouteNotFoundException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Imaging\Icon;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Package\Exception as T3Exception;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Page Icons Controller
 */
final class PageIconsController extends ActionController
{

    /**
     * @var ModuleTemplateFactory The module template factory
     */
    private ModuleTemplateFactory $moduleTemplateFactory;

    /**
     * @var IconFactory The icon factory
     */
    private IconFactory $iconFactory;

    /**
     * @var ModuleTemplate The module template
     */
    private ModuleTemplate $moduleTemplate;

    /**
     * Page Icons Module Constructor
     * @param ModuleTemplateFactory $moduleTemplateFactory
     * @param IconFactory $iconFactory
     */
    public function __construct(ModuleTemplateFactory $moduleTemplateFactory, IconFactory $iconFactory)
    {
        $this->moduleTemplateFactory = $moduleTemplateFactory;
        $this->iconFactory = $iconFactory;
    }

    /**
     * action list
     *
     * @return ResponseInterface display
     * @throws T3Exception
     * @noinspection PhpUnused
     */
    public function listAction(): ResponseInterface
    {

        $version = ExtensionManagementUtility::getExtensionVersion('rt_pages_tree_icons');
        if (str_starts_with($version, 'v')) {
            $version = substr($version, 1);
        }
        $pageId = 0;
        if (isset($this->request->getQueryParams()['id']) && $this->request->getQueryParams()['id'] !== null) {
            $pageId = (int)$this->request->getQueryParams()['id'];
        }
        $perms_clause = $this->getBackendUser()->getPagePermsClause(Permission::PAGE_SHOW);
        $pageAcess = $pageId > 0 ? (BackendUtility::readPageAccess($pageId, $perms_clause) ?: []) : [];
        if ($pageId > 0 && $pageAcess === []) {
            // No read access (or no such page): show nothing about it
            $this->addErrorMessage('error.pageNoAccess');
            $pageId = 0;
        }
        $page0 = $pageId === 0;

        //Get Page Icon
        if (!$page0) {

            // Get page information
            $pageInfos = $this->getPageInfos($pageId);

            // Get page type label from the TCA (also covers page types of other extensions)
            $pageInfos['pageTypeLabel'] = BackendUtility::getLabelFromItemlist('pages', 'doktype', (string)$pageInfos['doktype'])
                ?: 'LLL:EXT:core/Resources/Private/Language/locallang_tca.xlf:doktype.I.0';

            // Get page real icon name
            $pageInfos['pageIcon'] = $pageInfos['module'] !== '' ? $this->getPageIcon($pageInfos['module']) : '';
            if ($pageInfos['pageIcon'] === '') {
                // Default icon of the page type
                $pageInfos['pageIcon'] = DefaultPageIcon::identifier($pageInfos['doktype'], $pageInfos['nav_hide'], $pageInfos['is_siteroot']);
            }
            // Name of the icon, shown under it
            $pageInfos['pageIconLabel'] = $pageInfos['module'] !== '' ? $this->getPageIconLabel($pageInfos['module']) : '';
            if ($pageInfos['pageIconLabel'] === '') {
                $pageInfos['pageIconLabel'] = (string)LocalizationUtility::translate('defaultPageType', 'rt_pages_tree_icons');
            }

            $searchWarningTitle = LocalizationUtility::translate('actionmenu.list', 'rt_pages_tree_icons');
            $searchWarningMessage = LocalizationUtility::translate('search.warning', 'rt_pages_tree_icons');

            // Send page infos to view
            $this->moduleTemplate->assignMultiple([
                'version' => $version,
                'pageId' => $pageId,
                'page0' => false,
                'pageInfos' => $pageInfos,
                'searchWarningTitle' => $searchWarningTitle,
                'searchWarningMessage' => $searchWarningMessage
            ]);

        } else {
            $this->moduleTemplate->assignMultiple([
                'version' => $version,
                'page0' => true
            ]);
        }

        if ($pageAcess !== []) {
            $this->moduleTemplate->getDocHeaderComponent()->setMetaInformation($pageAcess);
        }

        $moduleTitle = LocalizationUtility::translate('module_title', 'rt_pages_tree_icons') . ' V' . $version;
        $this->moduleTemplate->setTitle($moduleTitle);
        return $this->renderModule('PageIcons/List');
    }

    /**
     * Utils: get Page Information
     * @param int $pageId
     * @return array
     */
    private function getPageInfos(int $pageId): array
    {
        $page = BackendUtility::getRecord('pages', $pageId) ?? [];
        return [
            'module' => (string)($page['module'] ?? ''),
            'title' => (string)($page['title'] ?? ''),
            'doktype' => (int)($page['doktype'] ?? 0),
            'nav_hide' => (int)($page['nav_hide'] ?? 0) === 1,
            'hidden' => (int)($page['hidden'] ?? 0) === 1,
            'limited' => (int)($page['starttime'] ?? 0) > 0 || (int)($page['endtime'] ?? 0) > 0,
            'fe_group' => (string)($page['fe_group'] ?? ''),
            'is_siteroot' => (int)($page['is_siteroot'] ?? 0) === 1,
        ];
    }

    /**
     * Get page real icon name
     * @param string $module
     * @return string
     */
    private function getPageIcon(string $module): string
    {
        $pageIcon = '';
        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] ?? [] as $item) {
            if ((string)($item['value'] ?? '') === $module) {
                $pageIcon = (string)($item['icon'] ?? '');
                break;
            }
        }
        return $pageIcon;
    }

    /**
     * Translated label of the icon declared for a "module" value ('' if the value is not declared)
     */
    private function getPageIconLabel(string $module): string
    {
        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] ?? [] as $item) {
            if ((string)($item['value'] ?? '') === $module) {
                return $this->getLanguageService()->sL((string)($item['label'] ?? ''));
            }
        }
        return '';
    }

    /**
     * Utils: Returns an instance of BackendUserAuthentication
     * @return BackendUserAuthentication
     */
    protected function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }

    /**
     * action icons helper
     *
     * @return ResponseInterface display
     * @noinspection PhpUnused
     */
    public function iconsHelperAction(): ResponseInterface
    {
        $iconSizes = ['default' => 'Default - 1em', 'small' => 'Small - 16px', 'medium' => 'Medium - 32px', 'large' => 'Large - 48px', 'mega' => 'Mega - 64px'];
        $moduleTitle = $copySuccessTitle = $searchWarningTitle = LocalizationUtility::translate('actionmenu.iconsHelper', 'rt_pages_tree_icons');
        $copySuccessMessage = LocalizationUtility::translate('copy.success', 'rt_pages_tree_icons');
        $searchWarningMessage = LocalizationUtility::translate('search.warning', 'rt_pages_tree_icons');
        $this->moduleTemplate->assignMultiple([
            'iconSizes' => $iconSizes,
            'copySuccessTitle' => $copySuccessTitle,
            'copySuccessMessage' => $copySuccessMessage,
            'searchWarningTitle' => $searchWarningTitle,
            'searchWarningMessage' => $searchWarningMessage
        ]);
        $this->moduleTemplate->setTitle($moduleTitle);
        return $this->renderModule('PageIcons/IconsHelper');
    }

    /**
     * Renders a template of Resources/Private/Templates/ with the Core "Module" layout
     * (ModuleTemplate API of TYPO3 v12), showing the Extbase flash messages of this module.
     * See https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/12.0/Feature-96730-SimplifiedExtbackendModuleTemplateAPI.html
     */
    private function renderModule(string $templateName): ResponseInterface
    {
        $this->moduleTemplate->setFlashMessageQueue($this->getFlashMessageQueue());
        return $this->moduleTemplate->renderResponse($templateName);
    }

    /**
     * Action: change Page Icon
     * @return ResponseInterface redirect to the list view (POST, then redirect, then GET)
     * @noinspection PhpUnused
     */
    public function changePageIconAction(): ResponseInterface
    {
        $postVars = (array)$this->request->getParsedBody();
        $pageId = (int)($postVars['pageId'] ?? 0);
        $newIcon = (string)($postVars['newIcon'] ?? '');

        if ($pageId > 0 && $this->isAllowedIcon($newIcon)) {
            $this->updatePagesIcon([$pageId], $newIcon);
        } else {
            $this->addErrorMessage('error.invalidIcon');
        }
        return $this->redirectToList($pageId);
    }

    /**
     * Action: change Subpages Icons
     * @return ResponseInterface redirect to the list view (POST, then redirect, then GET)
     * @noinspection PhpUnused
     */
    public function changeSubpagesIconsAction(): ResponseInterface
    {
        $postVars = (array)$this->request->getParsedBody();
        $newSubIcon = (string)($postVars['newSubIcon'] ?? '');
        $pagePid = (int)($postVars['pagePid'] ?? 0);

        if ($pagePid > 0 && $this->isAllowedIcon($newSubIcon)) {
            $this->updatePagesIcon($this->getSubpages($pagePid), $newSubIcon);
        } else {
            $this->addErrorMessage('error.invalidIcon');
        }
        return $this->redirectToList($pagePid);
    }

    private function redirectToList(int $pageId): ResponseInterface
    {
        $uri = (string)GeneralUtility::makeInstance(UriBuilder::class)
            ->buildUriFromRoute('web_RtPagesTreeIconsRtptim1', ['id' => $pageId]);
        return new RedirectResponse($uri, 303);
    }

    /**
     * Sets the icon of the given pages through the DataHandler, so page permissions,
     * the "module" field access, history and cache clearing are handled by the Core.
     * Pages the user may not edit are skipped and reported.
     * @param int[] $pageIds
     * @param string $icon icon value declared in the "module" TCA items ('' = default page type icon)
     */
    private function updatePagesIcon(array $pageIds, string $icon): void
    {
        $data = [];
        $skipped = 0;
        foreach ($pageIds as $pageId) {
            $pageId = (int)$pageId;
            if (!$this->canEditPageIcon($pageId)) {
                $skipped++;
                continue;
            }
            $pageInfos = $this->getPageInfos($pageId);
            $module = $icon;
            // Force Shortcut Icon on certain icons
            if ($module !== '' && $pageInfos['doktype'] === 4
                && (str_starts_with($module, 'page') || str_starts_with($module, 'rpage') || str_starts_with($module, 'symbearth'))
            ) {
                $module .= '-s';
            }
            // Force Hidden in menu Icon if exists
            if ($module !== '' && $pageInfos['nav_hide'] && $this->getIconHiddenMenuState($module)) {
                $module .= '-h';
            }
            $data['pages'][$pageId]['module'] = $module;
        }

        if ($data !== []) {
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start($data, []);
            $dataHandler->process_datamap();
            if ($dataHandler->errorLog !== []) {
                $this->addFlashMessage(implode(LF, $dataHandler->errorLog), '', ContextualFeedbackSeverity::ERROR);
            } else {
                BackendUtility::setUpdateSignal('updatePageTree');
            }
        }
        if ($skipped > 0) {
            $this->addErrorMessage('error.noAccess');
        }
    }

    /**
     * Whether the current user may edit the page and its "module" field
     */
    private function canEditPageIcon(int $pageId): bool
    {
        $page = BackendUtility::getRecord('pages', $pageId);
        if ($page === null) {
            return false;
        }
        $backendUser = $this->getBackendUser();
        return $backendUser->doesUserHaveAccess($page, Permission::PAGE_EDIT)
            && ($backendUser->isAdmin() || $backendUser->check('non_exclude_fields', 'pages:module'));
    }

    /**
     * Whether the icon value is declared in the "module" TCA items ('' resets to the default icon)
     */
    private function isAllowedIcon(string $icon): bool
    {
        if ($icon === '') {
            return true;
        }
        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] ?? [] as $item) {
            if ((string)($item['value'] ?? '') === $icon) {
                return true;
            }
        }
        return false;
    }

    private function addErrorMessage(string $key): void
    {
        $this->addFlashMessage(
            (string)LocalizationUtility::translate($key, 'rt_pages_tree_icons'),
            '',
            ContextualFeedbackSeverity::ERROR
        );
    }

    /**
     * Find if an icon has a hide menu state
     * @param string $newIcon
     * @return bool
     */
    protected function getIconHiddenMenuState(string $newIcon): bool
    {
        foreach ($GLOBALS['TCA']['pages']['columns']['module']['config']['items'] as $declared_icons) {
            if ((string)($declared_icons['value'] ?? '') === $newIcon . '-h') {
                return true;
            }
        }
        return false;
    }

    /**
     * Utils: uids of the direct subpages of a page (default language, live, not deleted)
     * @param int $pagePid parent page uid
     * @param int $limit maximum number of uids, 0 for all
     * @return int[]
     */
    private function getSubpages(int $pagePid, int $limit = 0): array
    {
        // Direct children only (default language), without loading the whole subtree
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class))
            ->add(GeneralUtility::makeInstance(WorkspaceRestriction::class, 0));
        $queryBuilder
            ->select('uid')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pagePid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT))
            )
            ->orderBy('sorting');
        if ($limit > 0) {
            $queryBuilder->setMaxResults($limit);
        }
        return array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * Initialize List Action
     * @return void
     * @throws RouteNotFoundException
     * @throws T3Exception
     * @noinspection PhpUnused
     */
    protected function initializeListAction(): void
    {
        $this->moduleTemplate = $this->moduleTemplateFactory->create($this->request);
        $this->addMenu();
        $this->addListButtons();
    }

    /**
     * @return void
     */
    private function addMenu(): void
    {
        $menuRegistry = $this->moduleTemplate->getDocHeaderComponent()->getMenuRegistry();
        $menu = $menuRegistry->makeMenu();
        $menu->setIdentifier('actionmenu');

        $menuItems = ['list', 'iconsHelper'];
        foreach ($menuItems as $action) {
            $uri = $this->uriBuilder->reset()->uriFor($action, [], 'PageIcons');
            $isActive = $this->request->getControllerActionName() === $action;
            $title = LocalizationUtility::translate('actionmenu.' . $action, 'rt_pages_tree_icons');
            $menuItem = $menu->makeMenuItem()
                ->setTitle($title)
                ->setHref($uri)
                ->setActive($isActive);
            $menu->addMenuItem($menuItem);
        }
        $menuRegistry->addMenu($menu);
    }

    /**
     * Add the Buttons into the docheader for List View
     * @throws RouteNotFoundException
     * @throws T3Exception
     */
    private function addListButtons(): void
    {
        $buttonBar = $this->moduleTemplate->getDocHeaderComponent()->getButtonBar();
        $uriBuilder = GeneralUtility::makeInstance(UriBuilder::class);
        $pageId = (int)($this->request->getQueryParams()['id'] ?? 0);
        $permsClause = $this->getBackendUser()->getPagePermsClause(Permission::PAGE_SHOW);
        if ($pageId > 0 && !BackendUtility::readPageAccess($pageId, $permsClause)) {
            // No buttons acting on a page the user may not see
            $pageId = 0;
        }

        $moduleTitle = LocalizationUtility::translate('module_title', 'rt_pages_tree_icons');
        $version = ExtensionManagementUtility::getExtensionVersion('rt_pages_tree_icons');
        if (str_starts_with($version, 'v')) {
            $version = substr($version, 1);
        }

        // Save icon buttons
        if ($pageId > 0) {
            $saveButtonDropdown = $buttonBar->makeSplitButton();

            // Apply on current page
            $saveTitle = LocalizationUtility::translate('apply_current_page', 'rt_pages_tree_icons');
            $saveButton = $buttonBar->makeInputButton()
                ->setForm('setPageIconForm')
                ->setName('_setcurrentpage')
                ->setValue('1')
                ->setShowLabelText(true)
                ->setIcon($this->iconFactory->getIcon('actions-save', Icon::SIZE_SMALL))
                ->setTitle($saveTitle);
            $saveButtonDropdown->addItem($saveButton);

            // Apply on subpages
            if ($this->getSubpages($pageId, 1) !== []) {
                $saveSubTitle = LocalizationUtility::translate('apply_subpages', 'rt_pages_tree_icons');
                $saveSubButton = $buttonBar->makeInputButton()
                    ->setForm('setSubpagesIconsForm')
                    ->setName('_setsubpages')
                    ->setValue('2')
                    ->setShowLabelText(true)
                    ->setIcon($this->iconFactory->getIcon('actions-arrow-right-down-alt', Icon::SIZE_SMALL))
                    ->setTitle($saveSubTitle);
                $saveButtonDropdown->addItem($saveSubButton);
                $buttonBar->addButton($saveButtonDropdown);
            } else {
                $buttonBar->addButton($saveButton);
            }

            // Search bar
            $searchIcon = $this->iconFactory->getIcon('actions-search', Icon::SIZE_SMALL);
            $searchTitle = LocalizationUtility::translate('search.icon', 'rt_pages_tree_icons');
            $searchBar = GeneralUtility::makeInstance(SearchComponent::class)
                ->setTitle($searchTitle)
                ->setIcon($searchIcon);
            $buttonBar->addButton($searchBar, ButtonBar::BUTTON_POSITION_LEFT, 2);
        }

        // Module infos fake button
        $infosLabel = $moduleTitle . ' - V' . $version . ' - SYRADEV © ' . date('Y');
        $infosButton = $buttonBar->makeLinkButton()
            ->setHref('#')
            ->setTitle($infosLabel)
            ->setIcon($this->iconFactory->getIcon('actions-pagetree-change-page-icon', Icon::SIZE_SMALL))
            ->setShowLabelText(True)
            ->setClasses('btn-warning')
            ->setDisabled(true);
        $buttonBar->addButton($infosButton, ButtonBar::BUTTON_POSITION_LEFT, 3);

        // Edit page button
        if ($pageId > 0) {
            $sReturnUrl = (string)$uriBuilder->buildUriFromRoute('web_RtPagesTreeIconsRtptim1', ['id' => $pageId]);
            $urlEditPage = (string)$uriBuilder->buildUriFromRoute('record_edit', [
                'edit[pages][' . $pageId . ']' => 'edit',
                'returnUrl' => $sReturnUrl
            ]);
            $editPageTitle = $this->getLanguageService()->sL('LLL:EXT:backend/Resources/Private/Language/locallang_layout.xlf:editPageProperties');
            $editPageButton = $buttonBar->makeLinkButton()
                ->setHref($urlEditPage)
                ->setTitle($editPageTitle)
                ->setIcon($this->iconFactory->getIcon('actions-file-edit', Icon::SIZE_SMALL));
            $buttonBar->addButton($editPageButton, ButtonBar::BUTTON_POSITION_RIGHT, 3);
        }

        // Reload button
        $reloadTitle = $this->getLanguageService()->sL('LLL:EXT:core/Resources/Private/Language/locallang_common.xlf:reload');
        $reloadIcon = $this->iconFactory->getIcon('actions-refresh', Icon::SIZE_SMALL);
        $moduleUrl = (string)$uriBuilder->buildUriFromRoute('web_RtPagesTreeIconsRtptim1', ['id' => $pageId]);
        $reloadButton = $buttonBar->makeLinkButton()
            ->setHref($moduleUrl)
            ->setTitle($reloadTitle)
            ->setIcon($reloadIcon);
        $buttonBar->addButton($reloadButton, ButtonBar::BUTTON_POSITION_RIGHT, 4);

        // Shortcut button
        $shortcutButton = $buttonBar->makeShortcutButton()
            ->setRouteIdentifier('web_RtPagesTreeIconsRtptim1.PageIcons_list')
            ->setDisplayName($moduleTitle);
        $buttonBar->addButton($shortcutButton, ButtonBar::BUTTON_POSITION_RIGHT, 5);
    }

    /**
     * Utils: Returns an instance of LanguageService
     * @return LanguageService
     */
    protected function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }

    /**
     * Initialize Icons Helper Action
     * @return void
     * @throws T3Exception
     * @noinspection PhpUnused
     */
    protected function initializeIconsHelperAction(): void
    {
        $this->moduleTemplate = $this->moduleTemplateFactory->create($this->request);
        $this->addMenu();
        $this->addHelperButtons();
    }

    /**
     * Add the Buttons into the docheader for Icons helper View
     * @return void
     * @throws T3Exception
     */
    private function addHelperButtons(): void
    {
        $buttonBar = $this->moduleTemplate->getDocHeaderComponent()->getButtonBar();
        $moduleTitle = LocalizationUtility::translate('actionmenu.iconsHelper', 'rt_pages_tree_icons');
        $version = ExtensionManagementUtility::getExtensionVersion('rt_pages_tree_icons');
        if (str_starts_with($version, 'v')) {
            $version = substr($version, 1);
        }

        // Search bar
        $searchIcon = $this->iconFactory->getIcon('actions-search', Icon::SIZE_SMALL);
        $searchTitle = LocalizationUtility::translate('search.icon', 'rt_pages_tree_icons');
        $searchBar = GeneralUtility::makeInstance(SearchComponent::class)
            ->setTitle($searchTitle)
            ->setIcon($searchIcon);
        $buttonBar->addButton($searchBar);

        // Module infos fake button
        $infosLabel = $moduleTitle . ' - V' . $version . ' - SYRADEV © ' . date('Y');
        $infosButton = $buttonBar->makeLinkButton()
            ->setHref('#')
            ->setTitle($infosLabel)
            ->setIcon($this->iconFactory->getIcon('actions-pagetree-change-page-icon', Icon::SIZE_SMALL))
            ->setShowLabelText(True)
            ->setClasses('btn-warning')
            ->setDisabled(true);
        $buttonBar->addButton($infosButton, ButtonBar::BUTTON_POSITION_LEFT, 2);

        // Reload button
        $reloadTitle = $this->getLanguageService()->sL('LLL:EXT:core/Resources/Private/Language/locallang_common.xlf:reload');
        $reloadIcon = $this->iconFactory->getIcon('actions-refresh', Icon::SIZE_SMALL);
        $moduleUrl = $this->uriBuilder->reset()->uriFor('iconsHelper', [], 'PageIcons');
        $reloadButton = $buttonBar->makeLinkButton()
            ->setHref($moduleUrl)
            ->setTitle($reloadTitle)
            ->setIcon($reloadIcon);
        $buttonBar->addButton($reloadButton, ButtonBar::BUTTON_POSITION_RIGHT, 3);

        // Shortcut button
        $shortcutButton = $buttonBar->makeShortcutButton()
            ->setRouteIdentifier('web_RtPagesTreeIconsRtptim1.PageIcons_iconsHelper')
            ->setDisplayName($moduleTitle);
        $buttonBar->addButton($shortcutButton, ButtonBar::BUTTON_POSITION_RIGHT, 4);
    }
}
<?php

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

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Controller;

use Psr\Http\Message\ResponseInterface;
use Syradev\RtPagesTreeIcons\Components\Search\SearchComponent;
use Syradev\RtPagesTreeIcons\Utility\DefaultPageIcon;
use Syradev\RtPagesTreeIcons\Utility\PageIconRestrictions;
use Syradev\RtPagesTreeIcons\Utility\PageIconVariants;
use TYPO3\CMS\Backend\Routing\Exception\RouteNotFoundException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\AllowedMethodsTrait;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageQueue;
use TYPO3\CMS\Core\Package\Exception as T3Exception;
use TYPO3\CMS\Core\Schema\SchemaLabelResolver;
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
    use AllowedMethodsTrait;

    /**
     * Icon value selected when the icons usage helper opens
     */
    public const HELPER_INITIAL_ICON = 'symbcocotier';

    private ModuleTemplate $moduleTemplate;

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly IconFactory $iconFactory,
        private readonly ComponentFactory $componentFactory,
        private readonly SchemaLabelResolver $schemaLabelResolver,
        private readonly UriBuilder $backendUriBuilder,
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * action list
     *
     * @return ResponseInterface display
     * @throws T3Exception
     * @noinspection PhpUnused
     */
    public function listAction(): ResponseInterface
    {

        $version = $this->getExtensionVersion();
        $pageId = 0;
        if (isset($this->request->getQueryParams()['id'])) {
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
            $pageInfos['pageTypeLabel'] = $this->getLanguageService()->sL(
                $this->schemaLabelResolver->getLabelForFieldValue('pages', 'doktype', (string)$pageInfos['doktype'])
                    ?: 'core.db.pages:doktype.default'
            );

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

            $searchWarningTitle = (string)LocalizationUtility::translate('actionmenu.list', 'rt_pages_tree_icons');
            $searchWarningMessage = LocalizationUtility::translate('search.warning', 'rt_pages_tree_icons');

            // Icon applied when no other icon is chosen: the current one, without its "-h" (hidden in
            // menu) or "-s" (shortcut) suffix, which HiddenInMenuIconHook adds again when needed
            $selectedIcon = PageIconVariants::base($pageInfos['module'], PageIconVariants::items());

            // Send page infos to view
            $this->moduleTemplate->assignMultiple([
                'version' => $version,
                'pageId' => $pageId,
                'page0' => false,
                'pageInfos' => $pageInfos,
                'selectedIcon' => $selectedIcon,
                'editable' => $this->canEditPageIcon($pageId),
                // Texts of the "Apply to subpages" confirmation (data-* attributes of its form)
                'confirmSubpages' => [
                    'confirm-title' => LocalizationUtility::translate('apply_subpages', 'rt_pages_tree_icons'),
                    'confirm-message' => LocalizationUtility::translate(
                        'confirm.subpages',
                        'rt_pages_tree_icons',
                        [$this->countSubpages($pageId), $pageInfos['title']]
                    ),
                    'confirm-cancel' => $this->getLanguageService()->sL('LLL:EXT:core/Resources/Private/Language/locallang_common.xlf:cancel'),
                    'confirm-apply' => LocalizationUtility::translate('apply_subpages', 'rt_pages_tree_icons'),
                ],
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
            $this->moduleTemplate->getDocHeaderComponent()->setPageBreadcrumb($pageAcess);
        }

        $moduleTitle = (string)LocalizationUtility::translate('module_title', 'rt_pages_tree_icons') . ' V' . $version;
        $this->moduleTemplate->setTitle($moduleTitle);
        return $this->renderModule('PageIcons/List');
    }

    /**
     * Utils: get Page Information
     * @param int $pageId
     * @return array{module: string, title: string, doktype: int, nav_hide: bool, hidden: bool, limited: bool, fe_group: string, is_siteroot: bool, contentFromPage: bool}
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
            // The Core then shows its own icon in the page tree, whatever icon is chosen
            'contentFromPage' => (int)($page['content_from_pid'] ?? 0) > 0,
        ];
    }

    /**
     * Get page real icon name
     * @param string $module
     * @return string
     */
    private function getPageIcon(string $module): string
    {
        return (string)(PageIconVariants::items()[$module]['icon'] ?? '');
    }

    /**
     * Translated label of the icon declared for a "module" value ('' if the value is not declared)
     */
    private function getPageIconLabel(string $module): string
    {
        $label = (string)(PageIconVariants::items()[$module]['label'] ?? '');
        return $label !== '' ? $this->getLanguageService()->sL($label) : '';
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
     * Version of the extension shown in the module. In Composer mode the package version can be
     * a branch name such as "dev-master" (path or VCS repository): the ext_emconf.php version is used then.
     * @throws T3Exception
     */
    private function getExtensionVersion(): string
    {
        $version = ltrim(ExtensionManagementUtility::getExtensionVersion('rt_pages_tree_icons'), 'v');
        if (preg_match('/^\d+\.\d+/', $version) !== 1) {
            $emconfFile = ExtensionManagementUtility::extPath('rt_pages_tree_icons', 'ext_emconf.php');
            if (is_file($emconfFile)) {
                $_EXTKEY = 'rt_pages_tree_icons';
                $EM_CONF = [];
                include $emconfFile;
                $version = (string)($EM_CONF[$_EXTKEY]['version'] ?? $version);
            }
        }
        return $version;
    }

    /**
     * action icons helper
     *
     * @return ResponseInterface display
     * @noinspection PhpUnused
     */
    public function iconsHelperAction(): ResponseInterface
    {
        $iconSizes = [];
        foreach (['default', 'small', 'medium', 'large', 'mega'] as $size) {
            $iconSizes[$size] = LocalizationUtility::translate('iconSize.' . $size, 'rt_pages_tree_icons');
        }
        $moduleTitle = $searchWarningTitle = (string)LocalizationUtility::translate('actionmenu.iconsHelper', 'rt_pages_tree_icons');
        $searchWarningMessage = LocalizationUtility::translate('search.warning', 'rt_pages_tree_icons');
        $this->moduleTemplate->assignMultiple([
            'iconSizes' => $iconSizes,
            // Icon selected when the helper opens: its preview and code are shown at once
            'initialIconName' => self::HELPER_INITIAL_ICON,
            'initialIcon' => $this->getPageIcon(self::HELPER_INITIAL_ICON) ?: 'actions-pagetree-change-page-icon',
            'searchWarningTitle' => $searchWarningTitle,
            'searchWarningMessage' => $searchWarningMessage
        ]);
        $this->moduleTemplate->setTitle($moduleTitle);
        return $this->renderModule('PageIcons/IconsHelper');
    }

    /**
     * Renders a template of Resources/Private/Templates/ with the Core "Module" layout
     * (ModuleTemplate API of TYPO3 v12+), showing the Extbase flash messages of this module.
     * See https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/12.0/Feature-96730-SimplifiedExtbackendModuleTemplateAPI.html
     */
    private function renderModule(string $templateName): ResponseInterface
    {
        $this->moduleTemplate->setFlashMessageQueue($this->getFlashMessageQueue());
        return $this->moduleTemplate->renderResponse($templateName);
    }

    protected function initializeChangePageIconAction(): void
    {
        $this->assertAllowedHttpMethod($this->request, 'POST');
    }

    protected function initializeChangeSubpagesIconsAction(): void
    {
        $this->assertAllowedHttpMethod($this->request, 'POST');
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
        $uri = (string)$this->backendUriBuilder->buildUriFromRoute('web_RtPagesTreeIconsRtptim1', ['id' => $pageId]);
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
        $restricted = 0;
        foreach ($pageIds as $pageId) {
            $pageId = (int)$pageId;
            if (!$this->canEditPageIcon($pageId)) {
                $skipped++;
                continue;
            }
            if (!$this->isIconAvailable($pageId, $icon)) {
                $restricted++;
                continue;
            }
            // HiddenInMenuIconHook applies the "-s" (shortcut) or "-h" (hidden in menu) variant
            $data['pages'][$pageId]['module'] = $icon;
        }

        if ($data !== []) {
            $pagesWithIcon = array_filter(array_keys($data['pages']), fn(int $pageId): bool => $this->hasIcon($pageId, $icon));
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start($data, []);
            $dataHandler->process_datamap();
            // The Core can refuse some pages only: both results are reported. After an error, a page
            // that already had the icon is not counted, as it may be a refused one.
            $saved = array_values(array_filter(
                array_keys($data['pages']),
                fn(int $pageId): bool => $this->hasIcon($pageId, $icon)
                    && ($dataHandler->errorLog === [] || !in_array($pageId, $pagesWithIcon, true))
            ));
            if ($saved !== []) {
                BackendUtility::setUpdateSignal('updatePageTree');
                $this->addSuccessNotification($saved);
            }
            if ($dataHandler->errorLog !== []) {
                $this->addFlashMessage(
                    implode(LF, $dataHandler->errorLog),
                    (string)LocalizationUtility::translate('error.refused', 'rt_pages_tree_icons'),
                    ContextualFeedbackSeverity::ERROR
                );
            }
        }
        if ($skipped > 0) {
            $this->addErrorMessage('error.noAccess');
        }
        if ($restricted > 0) {
            $this->addErrorMessage('error.iconRestricted');
        }
    }

    /**
     * Whether the page now has the icon, or its variant
     */
    private function hasIcon(int $pageId, string $icon): bool
    {
        $items = PageIconVariants::items();
        $module = (string)(BackendUtility::getRecord('pages', $pageId, 'module')['module'] ?? '');
        return PageIconVariants::base($module, $items) === PageIconVariants::base($icon, $items);
    }

    /**
     * Whether the current user may edit the page ("Restrict editing by non-Admins" included) and its "module" field
     */
    private function canEditPageIcon(int $pageId): bool
    {
        $page = BackendUtility::getRecord('pages', $pageId);
        if ($page === null) {
            return false;
        }
        $backendUser = $this->getBackendUser();
        if ($backendUser->isAdmin()) {
            return true;
        }
        return (int)($page['editlock'] ?? 0) === 0
            && $backendUser->doesUserHaveAccess($page, Permission::PAGE_EDIT)
            && $this->canEditIconField();
    }

    /**
     * Whether the page TSconfig of the page allows the icon ('' = default icon)
     */
    private function isIconAvailable(int $pageId, string $icon): bool
    {
        $doktype = (int)(BackendUtility::getRecord('pages', $pageId, 'doktype')['doktype'] ?? 0);
        return PageIconRestrictions::forPage($pageId, $doktype)
            ->allows(PageIconVariants::base($icon, PageIconVariants::items()));
    }

    private function canEditIconField(): bool
    {
        return $this->getBackendUser()->isAdmin() || $this->getBackendUser()->check('non_exclude_fields', 'pages:module');
    }

    /**
     * Whether the icon value is declared in the "module" TCA items ('' resets to the default icon)
     */
    private function isAllowedIcon(string $icon): bool
    {
        return $icon === '' || isset(PageIconVariants::items()[$icon]);
    }

    /**
     * Floating message that disappears by itself, shown by the Core after the redirect.
     * The errors stay in the module, so there is time to read them.
     * @param int[] $pageIds pages that got the icon: a single page is named, several ones are counted
     */
    private function addSuccessNotification(array $pageIds): void
    {
        $title = count($pageIds) === 1
            ? LocalizationUtility::translate('success.icon', 'rt_pages_tree_icons', [
                BackendUtility::getRecordTitle('pages', BackendUtility::getRecord('pages', $pageIds[0]) ?? []),
            ])
            : LocalizationUtility::translate('success.icons', 'rt_pages_tree_icons', [count($pageIds)]);
        $this->getFlashMessageQueue(FlashMessageQueue::NOTIFICATION_QUEUE)->enqueue(
            GeneralUtility::makeInstance(FlashMessage::class, '', (string)$title, ContextualFeedbackSeverity::OK, true)
        );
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
     * Uids of the direct subpages of a page (default language, live, not deleted)
     * @return int[]
     */
    private function getSubpages(int $pagePid): array
    {
        return array_map(
            'intval',
            $this->subpagesQuery($pagePid)->select('uid')->orderBy('sorting')->executeQuery()->fetchFirstColumn()
        );
    }

    private function countSubpages(int $pagePid): int
    {
        return (int)$this->subpagesQuery($pagePid)->count('uid')->executeQuery()->fetchOne();
    }

    private function subpagesQuery(int $pagePid): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class))
            ->add(GeneralUtility::makeInstance(WorkspaceRestriction::class, 0));
        return $queryBuilder
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pagePid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT))
            );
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
        $menu = $this->componentFactory->createMenu();
        $menu->setIdentifier('actionmenu');

        $menuItems = ['list', 'iconsHelper'];
        foreach ($menuItems as $action) {
            $uri = $this->uriBuilder->reset()->uriFor($action, [], 'PageIcons');
            $isActive = $this->request->getControllerActionName() === $action;
            $title = (string)LocalizationUtility::translate('actionmenu.' . $action, 'rt_pages_tree_icons');
            $menuItem = $this->componentFactory->createMenuItem()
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
        $pageId = (int)($this->request->getQueryParams()['id'] ?? 0);
        $permsClause = $this->getBackendUser()->getPagePermsClause(Permission::PAGE_SHOW);
        if ($pageId > 0 && !BackendUtility::readPageAccess($pageId, $permsClause)) {
            // No buttons acting on a page the user may not see
            $pageId = 0;
        }

        $moduleTitle = (string)LocalizationUtility::translate('module_title', 'rt_pages_tree_icons');
        $version = $this->getExtensionVersion();

        // Save icon buttons
        if ($pageId > 0) {
            // Apply on current page
            $saveTitle = (string)LocalizationUtility::translate('apply_current_page', 'rt_pages_tree_icons');
            $saveButton = $this->componentFactory->createInputButton()
                ->setForm('setPageIconForm')
                ->setName('_setcurrentpage')
                ->setValue('1')
                ->setShowLabelText(true)
                ->setIcon($this->iconFactory->getIcon('actions-save', IconSize::SMALL))
                ->setTitle($saveTitle);
            $saveButtons = $this->canEditPageIcon($pageId) ? [$saveButton] : [];

            // Apply on subpages: each of them has its own rights
            if ($this->canEditIconField() && $this->countSubpages($pageId) > 0) {
                $saveSubTitle = (string)LocalizationUtility::translate('apply_subpages', 'rt_pages_tree_icons');
                $saveSubButton = $this->componentFactory->createInputButton()
                    ->setForm('setSubpagesIconsForm')
                    ->setName('_setsubpages')
                    ->setValue('2')
                    ->setShowLabelText(true)
                    ->setIcon($this->iconFactory->getIcon('actions-arrow-right-down-alt', IconSize::SMALL))
                    ->setTitle($saveSubTitle);
                $saveButtons[] = $saveSubButton;
            }
            if (count($saveButtons) > 1) {
                $saveButtonDropdown = $this->componentFactory->createSplitButton();
                foreach ($saveButtons as $button) {
                    $saveButtonDropdown->addItem($button);
                }
                $buttonBar->addButton($saveButtonDropdown);
            } elseif ($saveButtons !== []) {
                $buttonBar->addButton($saveButtons[0]);
            }

            // Search bar
            $searchIcon = $this->iconFactory->getIcon('actions-search', IconSize::SMALL);
            $searchTitle = (string)LocalizationUtility::translate('search.icon', 'rt_pages_tree_icons');
            $searchBar = GeneralUtility::makeInstance(SearchComponent::class)
                ->setTitle($searchTitle)
                ->setIcon($searchIcon);
            $buttonBar->addButton($searchBar, ButtonBar::BUTTON_POSITION_LEFT, 2);
        }

        // Module infos fake button
        $infosLabel = $moduleTitle . ' - V' . $version . ' - SYRADEV © ' . date('Y');
        $infosButton = $this->componentFactory->createLinkButton()
            ->setHref('#')
            ->setTitle($infosLabel)
            ->setIcon($this->iconFactory->getIcon('actions-pagetree-change-page-icon', IconSize::SMALL))
            ->setShowLabelText(True)
            ->setClasses('btn-warning')
            ->setDisabled(true);
        $buttonBar->addButton($infosButton, ButtonBar::BUTTON_POSITION_LEFT, 3);

        // Edit page button
        if ($pageId > 0) {
            $sReturnUrl = (string)$this->backendUriBuilder->buildUriFromRoute('web_RtPagesTreeIconsRtptim1', ['id' => $pageId]);
            $urlEditPage = (string)$this->backendUriBuilder->buildUriFromRoute('record_edit', [
                'edit[pages][' . $pageId . ']' => 'edit',
                'returnUrl' => $sReturnUrl
            ]);
            $editPageTitle = $this->getLanguageService()->sL('LLL:EXT:backend/Resources/Private/Language/locallang_layout.xlf:editPageProperties');
            $editPageButton = $this->componentFactory->createLinkButton()
                ->setHref($urlEditPage)
                ->setTitle($editPageTitle)
                ->setIcon($this->iconFactory->getIcon('actions-file-edit', IconSize::SMALL));
            $buttonBar->addButton($editPageButton, ButtonBar::BUTTON_POSITION_RIGHT, 3);
        }

        // Shortcut button (the reload button is added by the Core)
        $this->moduleTemplate->getDocHeaderComponent()->setShortcutContext(
            'web_RtPagesTreeIconsRtptim1.PageIcons_list',
            $moduleTitle,
            $pageId > 0 ? ['id' => $pageId] : []
        );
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
        $moduleTitle = (string)LocalizationUtility::translate('actionmenu.iconsHelper', 'rt_pages_tree_icons');
        $version = $this->getExtensionVersion();

        // Search bar
        $searchIcon = $this->iconFactory->getIcon('actions-search', IconSize::SMALL);
        $searchTitle = (string)LocalizationUtility::translate('search.icon', 'rt_pages_tree_icons');
        $searchBar = GeneralUtility::makeInstance(SearchComponent::class)
            ->setTitle($searchTitle)
            ->setIcon($searchIcon);
        $buttonBar->addButton($searchBar);

        // Module infos fake button
        $infosLabel = $moduleTitle . ' - V' . $version . ' - SYRADEV © ' . date('Y');
        $infosButton = $this->componentFactory->createLinkButton()
            ->setHref('#')
            ->setTitle($infosLabel)
            ->setIcon($this->iconFactory->getIcon('actions-pagetree-change-page-icon', IconSize::SMALL))
            ->setShowLabelText(True)
            ->setClasses('btn-warning')
            ->setDisabled(true);
        $buttonBar->addButton($infosButton, ButtonBar::BUTTON_POSITION_LEFT, 2);

        // Shortcut button (the reload button is added by the Core)
        $this->moduleTemplate->getDocHeaderComponent()->setShortcutContext(
            'web_RtPagesTreeIconsRtptim1.PageIcons_iconsHelper',
            $moduleTitle
        );
    }
}
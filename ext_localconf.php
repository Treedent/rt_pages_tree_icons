<?php

declare(strict_types=1);

defined('TYPO3') or die();

use Syradev\RtPagesTreeIcons\Form\FieldWizard\PageIconsSelectIcons;
use Syradev\RtPagesTreeIcons\Form\FormDataProvider\PageIconRestrictionsProvider;
use Syradev\RtPagesTreeIcons\Hooks\HiddenInMenuIconHook;
use TYPO3\CMS\Backend\Form\FormDataProvider\PageTsConfigMerged;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaSelectItems;

(static function (): void {
    // Icons are registered in Configuration/Icons.php.
    // Module templates are found by the ModuleTemplate API in Resources/Private/Templates/ (no TypoScript needed).
    // The module stylesheet (iconStyle.css) is loaded by the module templates only,
    // so it does not restyle the other backend modules.

    // TYPO3 v14 dark theme: light plate behind the dark icons with several colours (logos), in every
    // backend document (page tree, modules, page properties).
    $GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['rt_pages_tree_icons_dark_icons']
        = 'EXT:rt_pages_tree_icons/Resources/Public/Css/darkIcons.css';

    // Icon list of the "Contains Plugin" page field, without the "-h" (hidden in menu) and "-s" (shortcut) variants
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1797870000] = [
        'nodeName' => PageIconsSelectIcons::RENDER_TYPE,
        'priority' => 40,
        'class' => PageIconsSelectIcons::class,
    ];

    // Icons restricted by page TSconfig: the default icon and the variants of the allowed icons stay available
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['formDataGroup']['tcaDatabaseRecord'][PageIconRestrictionsProvider::class] = [
        'depends' => [PageTsConfigMerged::class],
        'before' => [TcaSelectItems::class],
    ];

    // Page icon follows "Page hidden in menu": "-h" variant when hidden, plain icon when shown
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['rt_pages_tree_icons']
        = HiddenInMenuIconHook::class;
})();

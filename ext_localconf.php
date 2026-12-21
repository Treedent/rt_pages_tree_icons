<?php

declare(strict_types=1);

defined('TYPO3') or die();

use Syradev\RtPagesTreeIcons\Backend\LoginStyleGenerator;
use Syradev\RtPagesTreeIcons\Form\FieldWizard\PageIconsSelectIcons;
use Syradev\RtPagesTreeIcons\Hooks\HiddenInMenuIconHook;

(static function (): void {
    // Icons are registered in Configuration/Icons.php.
    // Module templates are found by the ModuleTemplate API in Resources/Private/Templates/ (no TypoScript needed).
    // The module stylesheet (iconStyle.css) is loaded by the module templates only,
    // so it does not restyle the other backend modules.

    // White background for the icon list of the "Contains Plugin" page field, also in dark mode.
    // The stylesheet only targets that field.
    $GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['rt_pages_tree_icons_formengine']
        = 'EXT:rt_pages_tree_icons/Resources/Public/Css/formEngine.css';

    // Icon list of the "Contains Plugin" page field, without the "-h" (hidden in menu) and "-s" (shortcut) variants
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1797870000] = [
        'nodeName' => PageIconsSelectIcons::RENDER_TYPE,
        'priority' => 40,
        'class' => PageIconsSelectIcons::class,
    ];

    // Page icon follows "Page hidden in menu": "-h" variant when hidden, plain icon when shown
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['rt_pages_tree_icons']
        = HiddenInMenuIconHook::class;

    // Backend login customisation (transparent form, random background image)
    LoginStyleGenerator::register();
})();

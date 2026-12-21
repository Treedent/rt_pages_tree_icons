.. include:: /Includes.rst.txt

.. _changelog:

===========
Changelog
===========

- V6.2.0 for TYPO3 V12 only.
    - TYPO3 V11 support removed, PHP 8.1 to 8.3.
    - Security: page icons are changed through the DataHandler, with page and field permission checks.
    - Security: the module shows no information about pages the user may not view.
    - Security: the AJAX routes require access to the module.
    - JavaScript migrated from RequireJS to ES6 modules, no inline script (Content-Security-Policy).
    - Icons registered in Configuration/Icons.php.
    - Login stylesheet generated in typo3temp/assets, random image host allowed in the backend Content-Security-Policy.
    - Dark theme styles removed from the page tree and the module.
    - Page properties: white background for the "Contains Plugin" icon list, also when the system is in dark mode.
    - Page properties: the "Contains Plugin" icon list no longer shows the "-h" (hidden in menu) and "-s" (shortcut) variants, which stay in the select box; icons are shown at 32px.
    - Module: the name of the current page icon is shown under it.
    - Documentation: templates are overridden with TSconfig (TypoScript no longer applies to backend templates), new screenshots.
    - The page icon follows "Page hidden in menu" on every save: "-h" variant when hidden (if it exists), plain icon when shown.
    - Icon search accepts any character.
    - Redirect after saving, "Apply to subpages" no longer loads the whole page tree.
    - Avatars are no longer copied on activation: use the icons:avatarsinstall command.
    - Module rendered with the TYPO3 V12 ModuleTemplate API (no module TypoScript any more).
    - Files Initilisation correction for V12 legacy installation.
    - Fixes with composer installation.
    - Add 'composer exec typo3 icons:avatarsinstall' to copy avatars to fileadmin.
    - Change random background image url.
    - New application icons: Claude, Claude Code, Copilot, DeepSeek, Gemini, Grok, Kimi, Meta, Mistral, OpenCode, Perplexity, Qwen, Threads.
    - New symbol icons: Checked, Christmas tree, Eye, Filter, Headphones, Hockey, Leaf, Orders, Printer, Quote, Ranking, Santa Claus, Shop, Timeline, Trophy.


- V6.1.0 for TYPO3 V11 & V12.
    - Search for icons functionnality added.
    - More new icons added.
    - Bug correction on embedded icons.



- V6.0.1 for TYPO3 V11 & V12.
    - JavaScript bug correction and optimization.
    - Adjusted github tag for composer install.
    - Online documentation render correction.



- V6.0.0 for TYPO3 V11 & V12.
    - Complete revamping for TYPO3 V12.
    - Apply Icon to 1st level supbpages of selected page.
    - More than 100 new icons added.
    - Icons usage helper for frontend and backend Fluid Template added.
    - Documentation updated.



- V5.0.0 for TYPO3 V11.
    - Added Support for TYPO3 V11LTS AND V12.
    - Removed support for TYPO3 V9LTS AND V10LTS, use version 4.1.2 instead.
    - Documentation remastered for sphinx engine.



- V4.1.2 for TYPO3 V8, V9 & V10.
    - Added Support for TYPO3 V10 LTS.
    - Removed support for TYPO3 V7 LTS, use version 3.5.2 instead.



- V3.5.2 for TYPO3 V7, V8 & V9.
    -Add Composer Support.



- V3.5.1
    - Documentation updated.



- V3.5.0
    - Update note from previous versions :
        - Deactivate extension,
        - Flush TYPO3 and PHP cache,
        - Dump autoload,
        - Update extension,
        - Activate extension.
    - New features :
        - Compatibility for TYPO3 V9LTS,
        - Tabs icons reorganization,
        - Add support for shortcuts pages icons,
        - Add support for hide in menu icons,
        - Add random login background images from Unspalsh,
        - Documentation update,
        - Add Spanish and Italian translations,
        - Few icons added.



- V3.1.0
    - Compatibility for TYPO3 V9.3.X,
    - Documentation update,
    - Few icons added.



- V3.0.2
    - Documentation update,
    - Few icons added.



- V3.0.1
    - Compatibility with TYPO3 from 7.6.X to V9.2.X,
    - Shortcut page icon automatic replacement,
    - Few icons added.



- V2.0.1
    - Compatibility With TYPO3 V8.7.X,
    - Few icons added.



- V1.2.2
    - Minor Optimisations update (TCA). Thanks to Josef Glatz,
    - Few icons added.



- V1.2.1
    - Documentation remastered.



- V1.2.0
    - Compatibility with TYPO3 from V7.2.X to V8.5.X,
    - Access rights Backend Users Bug correction,
    - All svg icons have been optimized for loading performance,
    - Few icons added.



- V1.1.0
    - German translation updated. Thanks to Olaf Döring.



- V1.0.3
    - German translation added,
    - Few icons added.



- V1.0.2
    - Documentation updated,
    - Few icons added.



- V1.0.1
    - First upload of the extension.

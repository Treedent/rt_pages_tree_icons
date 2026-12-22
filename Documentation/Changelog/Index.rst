.. include:: /Includes.rst.txt

.. _changelog:

===========
Changelog
===========

- V7.0.0 for TYPO3 V13 only.
    - TYPO3 V12 support removed, PHP 8.2 to 8.4.
    - AJAX partials rendered with the TYPO3 V13 ViewFactory (StandaloneView is deprecated).
    - Icon sizes given with the IconSize enum (Icon::SIZE_* constants are deprecated).
    - Fluid templates: the "core" namespace points to the Core ViewHelpers.
    - Module: the page icon and its name no longer overlap the page title (TYPO3 V13 grid layout of .media).
    - Login: without "Login form border", the card shadow of TYPO3 V13 is removed too.
    - TYPO3 V13 dark theme: the module follows the light and dark themes (light-dark() with the TYPO3 colour tokens).
    - Dark theme: the 231 monochrome and two-tone icons (symbols, many logos) are drawn with currentColor and rendered from an SVG sprite by the Core SvgSpriteIconProvider, like the TYPO3 Core icons: they take the text colour, dark in the light theme and light in the dark theme.
    - Dark theme: the other dark icons keep their colours in the page tree, the module and the page properties: coloured ones (folders, pages, dark blue, brown, purple...) get a thin light halo along their outline, logos with black or grey details a light plate. This replaces the white background forced on the page properties icon list.
    - Icons laptop, image, mail, sports, filter and symfony: white shapes drawn over the black ones replaced by real holes (fill-rule evenodd), so they follow the text colour too.
    - Icon earth: the globe follows the text colour (currentColor), the continents keep their green. Icon live keeps its colours, readable on a dark background, without plate.
    - Icons kimi, aws and opencode: their black or grey parts follow the text colour, the blue dot of Kimi and the orange smile of AWS keep their colours. Bootstrap and TikTok keep their colours with the light halo.
    - Icons highlighter-h, qr-code-h and shortcut-h: the embedded style that followed the operating system (prefers-color-scheme) replaced by currentColor, so they follow the TYPO3 colour scheme like their icon.
    - Dark theme: the "-h" and "-s" variants get the treatment of their icon.
    - Documentation and README: screenshots taken in TYPO3 13.4 (the Icons Usage Helper one in dark mode); Avatars page corrected (TYPO3 copies the avatars to /fileadmin/rt_pages_tree_icons/ when the extension is set up).
    - Code review for TYPO3 13.4:
        - The icons are registered even when the extension configuration cannot be read (the TCA override stopped before registering them).
        - The module shows the version of ext_emconf.php when Composer gives a branch name (dev-master).
        - Page properties: the icon groups of the "Contains Plugin" select get their names (itemGroups) instead of their keys.
        - AJAX routes: module access checked with the ModuleProvider, as the Core module routing.
        - Login stylesheet added by a PSR-14 listener (ModifyPageLayoutOnLoginProviderSelectionEvent) on the login page only, instead of ext_localconf.php on every request.
        - Page properties: the icons of the list are buttons, as in the TYPO3 13 Core.
        - The shortcut of the Page icon changer keeps the selected page.
        - Icons Usage Helper: the semi-transparent option keeps the icon when it has no semi-transparent variant.
        - icons:avatarsinstall copies the avatars to the default file storage through the File Abstraction Layer (files indexed, existing files kept).
    - Code review for TYPO3 13.4, fourth pass:
        - "Apply to subpages" asks for a confirmation showing the number of subpages, and a message confirms each change with the number of pages updated.
        - Icon search: only the label, the value and the colour words are searched ("page" no longer finds almost every icon through the internal icon names).
        - Icons usage helper: the icon sizes are translated; the copy button uses the TYPO3 copy function (works without HTTPS, reports failures).
        - AJAX responses are no longer minified (the HTML regexes could alter the text).
    - Code review for TYPO3 13.4, third pass:
        - Amazon Web Services and Apache HTTP switch to their semi-transparent icon when the page is hidden in menu (their "hidden in menu" values did not match: appmsaws-h and appapachehttp-h).
        - Upgrade wizard rtPagesTreeIconsLegacyValues: gives the pages that use a value no longer offered (appthreads, appthreads-h, appaws-h, appachehttp-h) the current value.
        - Documentation: Settings.cfg migrated to guides.xml (PHP-based rendering of docs.typo3.org), links to the TYPO3 13.4 documentation, genindex.rst removed.
        - PHP: array types described (PHPStan level 6), login card colour kept in one variable.
        - .gitattributes: Build/, .editorconfig and .gitignore left out of the downloads; the unused SVG files and the public/ folder left by an old composer install removed.
        - Module: the animated arrow of the "no page selected" view no longer overflows on narrow screens.
    - Code review for TYPO3 13.4, second pass:
        - Page icon changer: "Apply" without choosing an icon keeps the current icon (it reset the page, or all its subpages, to the default icon).
        - The icons of the module can be chosen with the keyboard (Tab, then Enter or Space), with a visible focus.
        - The avatars moved from Initialisation/Files to Resources/Private/Avatars: TYPO3 no longer copies them to /fileadmin/rt_pages_tree_icons/ at each extension setup; icons:avatarsinstall copies them to /fileadmin/Avatars/.
        - "Page hidden in menu" icon: the hook reads the page in the workspace of the user.
        - composer.json: replace (typo3-ter), minimum-stability, prefer-stable and config removed (not used in an extension).
        - Login screen: under 50% opacity, the card keeps the TYPO3 colour scheme.
    - Login screen: the card follows the light or dark colour scheme that suits its background colour, so the labels and fields stay readable in the TYPO3 dark mode.
    - Icons Usage Helper: the Fluid code keeps its light orange colour, the TYPO3 13 code colour being set with !important.
    - Threads removed from the Applications category: it is in the Social networks category. Pages using the old value still show the Threads icon until the upgrade wizard gives them the new value.
    - Build/build-icons.py (needs rsvg-convert) converts the monochrome icons, generates the sprite, Configuration/MonochromeIcons.php and Resources/Public/Css/darkIcons.css.
    - Module: icons use the TYPO3 grey on hover; in the dark theme the page card, the version button and the selected icon are grey instead of dark yellow or orange.
    - Module: the search button uses the TYPO3 "btn-default" style, which follows the dark theme.
    - Extension configuration: "Login form background color" is a text field (#rrggbb). The TYPO3 V13 color picker opens outside the settings modal and cannot get the focus.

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

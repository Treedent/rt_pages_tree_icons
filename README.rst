|LatestStableVersion|_ |TYPO3V14|_ |Php|_ |TotalDownloads|_ |MonthlyDownloads|_ |Licence|_ |Localized|_

.. |LatestStableVersion| image:: https://poser.pugx.org/syradev/rt_pages_tree_icons/v
   :alt: Latest Stable Version
.. _LatestStableVersion: https://packagist.org/packages/syradev/rt_pages_tree_icons

.. |TYPO3V14| image:: https://img.shields.io/badge/TYPO3-14-orange.svg?logo=typo3
   :alt: TYPO3 V14
.. _TYPO3V14: https://get.typo3.org/version/14

.. |Php| image:: https://img.shields.io/packagist/dependency-v/syradev/rt_pages_tree_icons/php?logo=php&color=%237a86b8
   :alt: PHP Version Required
.. _Php: https://www.php.net/

.. |TotalDownloads| image:: https://poser.pugx.org/syradev/rt_pages_tree_icons/d/total
   :alt: Total Downloads
.. _TotalDownloads: https://packagist.org/packages/syradev/rt_pages_tree_icons

.. |MonthlyDownloads| image:: https://poser.pugx.org/syradev/rt_pages_tree_icons/d/monthly
   :alt: Monthly Downloads
.. _MonthlyDownloads: https://packagist.org/packages/syradev/rt_pages_tree_icons

.. |Licence| image:: https://poser.pugx.org/syradev/rt_pages_tree_icons/license
   :alt: Licence
.. _Licence: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html#SEC1

.. |Localized| image:: https://badges.crowdin.net/typo3-rtpagestreeicons/localized.svg
   :alt: Localized
.. _Localized: https://crowdin.com/project/typo3-rtpagestreeicons


========================================
TYPO3 Extension ``rt_pages_tree_icons``
========================================

    - TYPO3 module to manage Pages treeview SVG icons.
    - You can also use the icons of this extension in your Fluid frontend or backend templates using the Icons usage helper submodule.
    - This extension comes with translations in French, English, German, Italian and Spanish.
    - Requires TYPO3 14.3 LTS and PHP 8.2 to 8.5.


:Repository: https://github.com/Treedent/rt_pages_tree_icons
:Read online: https://docs.typo3.org/p/syradev/rt_pages_tree_icons/main/en-us/
:TER: https://extensions.typo3.org/extension/rt_pages_tree_icons
:Bug Tracker: https://github.com/Treedent/rt_pages_tree_icons/issues
:Packagist: https://packagist.org/packages/syradev/rt_pages_tree_icons

.. image:: https://github.com/Treedent/rt_pages_tree_icons/blob/master/Documentation/Images/BackendView.jpg?raw=true
   :width: 700px
   :alt: Pages Tree Icons
   :class: with-shadow
   :target: https://github.com/Treedent/rt_pages_tree_icons/blob/master/Documentation/Images/BackendView.jpg?raw=true

|

.. image:: https://github.com/Treedent/rt_pages_tree_icons/blob/master/Documentation/Images/BackendView2.jpg?raw=true
   :width: 700px
   :alt: Icons Usage Helper (TYPO3 v14 dark mode)
   :class: with-shadow
   :target: https://github.com/Treedent/rt_pages_tree_icons/blob/master/Documentation/Images/BackendView2.jpg?raw=true

|

What's new in 8.0
=================

- TYPO3 14.3 LTS only (TYPO3 13 support removed), PHP 8.2 to 8.5.
- Module rebuilt on the TYPO3 14 backend components (tabs, buttons, breadcrumb), in the "Content" main module.
- The backend login screen options were removed: use the dedicated extension `id_be_login <https://extensions.typo3.org/extension/id_be_login>`__ (``composer require ideative/t3-be-login``).
- 72 new icons: AI symbols and applications, web tools, accessibility, copyright, Bluesky, Mastodon...
- The avatars are copied to fileadmin/Avatars/ automatically after ``composer require``.
- The shortcut and "hidden in menu" variants of an icon follow the page on every save, in every language.
- The icons offered to the editors can be restricted with page TSconfig, in the page properties and in the module.

|

What's new in 7.0
=================

- TYPO3 13.4 LTS only (TYPO3 12 support removed), PHP 8.2 to 8.4.
- Built on the TYPO3 13 APIs: Fluid views created by the ViewFactory, icon sizes given by the IconSize enum.
- Follows the TYPO3 13 dark theme: monochrome icons take the text colour like the Core icons, other dark icons get a light plate.

|

What's new in 6.2
=================

- TYPO3 12.4 LTS only, rebuilt on the TYPO3 12 APIs (ES6 JavaScript modules, Content-Security-Policy, DataHandler with permission checks).
- New application icons (Claude, Claude Code, Copilot, DeepSeek, Gemini, Grok, Kimi, Meta, Mistral, OpenCode, Perplexity, Qwen, Threads) and new symbols.
- The name of the current page icon is shown under it in the module.
- A page hidden in menu automatically gets the semi-transparent variant of its icon, whatever the way it is saved.
- Page properties: the icon list shows each icon once (no hidden in menu or shortcut variants), at 32px, on a white background.

|

Syradev © (c) 2026

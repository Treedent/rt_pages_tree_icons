..  include:: /Includes.rst.txt
..  index:: Configuration
..  _enable_features:

=====================
Enable Features
=====================

- :guilabel:`System > Settings > Extension Configuration > rt_pages_tree_icons`.

Enable changing pages tree icons when editing page properties in behavior tab > Use as Container.

The icon list under the "Contains Plugin" field shows each icon once, at 32px.
It follows the TYPO3 colour scheme: in dark mode, the black symbols turn light
like the TYPO3 icons, and the other dark icons get a light outline. The hidden
in menu (``-h``) and shortcut (``-s``) variants are not in the list: they stay
available in the select box, with "(hidden in menu)" or "(shortcut)" after their name, and the variant matching the page is applied
automatically when it is saved ("Page hidden in menu" option, shortcut page type).

..  figure:: /Images/SettingsConfiguratioFeatures.jpg
    :class: with-shadow
    :alt: Enable features
    :width: 700px

    Enable features

..  figure:: /Images/PageBehavior.jpg
    :class: with-shadow
    :alt: Page Behavior: Use as container
    :width: 700px

    :guilabel:`Content > Layout > Edit page properties > Behaviour > Use as Container`

|
|

..  confval:: PHP - Enable Features

    Enable changing pages tree icons when editing page properties::

       <?php
       // config/system/settings.php

       return [
          'EXTENSIONS' => [
             'rt_pages_tree_icons' => [
               'diplayIconsInBehaviourTab' => '1',
            ],
         ],
      ];

..  _restrict_icons:

Restrict the icons
==================

The page TSconfig options `removeItems <https://docs.typo3.org/m/typo3/reference-typoscript/14.3/en-us/PageTsconfig/TceForm.html#confval-tceform-removeitems>`__
and `keepItems <https://docs.typo3.org/m/typo3/reference-typoscript/14.3/en-us/PageTsconfig/TceForm.html#confval-tceform-keepitems>`__
of the "Contains Plugin" field apply to the page properties and to the "Pages icons" module (list, search and
saving), also for one page type only:

..  code-block:: typoscript

    # Icons not offered
    TCEFORM.pages.module.removeItems = pager

    # Folders (page type 254): these icons only
    TCEFORM.pages.module.types.254.keepItems = folderb, folderg

Give the icons without suffix: their ``-h`` and ``-s`` variants follow them, and the default icon of the page
type is always available. A page that uses an icon removed this way gets the default icon the next time its
properties are saved. The Icons Usage Helper always shows every icon.

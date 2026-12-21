..  include:: /Includes.rst.txt
..  index:: Configuration
..  _enable_features:

=====================
Enable Features
=====================

- Admin Tools > Settings module > Configure extension > rt_pages_tree_icons.

Enable changing pages tree icons when editing page properties in behavior tab > Use as Container.

The icon list under the "Contains Plugin" field shows each icon once, at 32px,
on a white background (also when the operating system is in dark mode). The hidden
in menu (``-h``) and shortcut (``-s``) variants are not in the list: they stay
available in the select box, and the hidden in menu variant is applied
automatically when the page is saved with "Page hidden in menu" enabled.

..  figure:: /Images/SettingsConfiguratioFeatures.jpg
    :class: with-shadow
    :alt: Enable features
    :width: 700px

    Enable features

..  figure:: /Images/PageBehavior.jpg
    :class: with-shadow
    :alt: Page Behavior: Use as container
    :width: 700px

    Page Module > Edit Page properties > Behavior > Use as container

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

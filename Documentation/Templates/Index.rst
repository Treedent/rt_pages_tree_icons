..  include:: /Includes.rst.txt
..  index:: Templates
..  _templates:

====================
Overriding templates
====================

EXT:rt_pages_tree_icons is using Fluid as template engine.

This documentation won't bring you all information about Fluid but only the
most important things you need for using it. You can get
more information in the section :ref:`Fluid templates of the Sitepackage tutorial
<t3sitepackage:fluid-templates>`. A complete reference of Fluid ViewHelpers
provided by TYPO3 can be found in the  :ref:`ViewHelper Reference <t3viewhelper:start>`


..  index:: Templates; TSconfig

Change the templates using TSconfig
-----------------------------------

The module uses the TYPO3 12+ backend template API: its templates, partials and
layouts are in the directory :file:`Resources/Private/` of the extension, and
TypoScript can no longer override backend templates.

They are overridden with page TSconfig (or user TSconfig, prefixed with
``page.``), as any TYPO3 12+ backend module. The value is the Composer name of
the package holding your templates, followed by the path of a directory
containing the subdirectories :file:`Templates/`, :file:`Partials/` and
:file:`Layouts/`.

We suggest that you use a sitepackage extension. Learn how to
:ref:`Create a sitepackage extension <t3sitepackage:start>`.

..  code-block:: typoscript
    :caption: EXT:my_sitepackage/Configuration/page.tsconfig

    templates.syradev/rt_pages_tree_icons.1700000000 = my-vendor/my-sitepackage:Resources/Private/TemplateOverrides/RtPagesTreeIcons

Copy only the files you want to change, for example
:file:`Resources/Private/TemplateOverrides/RtPagesTreeIcons/Templates/PageIcons/List.html`.

..  note::

    The icon lists of the module (all icons and search results) are loaded with
    AJAX and always use the partials of the extension.

See `Feature: #96812 - Override backend templates with TSconfig
<https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/12.0/Feature-96812-OverrideBackendTemplatesWithTSconfig.html>`__
in the TYPO3 changelog.

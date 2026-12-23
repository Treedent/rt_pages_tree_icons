..  include:: /Includes.rst.txt
..  index:: Configuration
..  _login_options:

=====================
Backend login screen
=====================

Since version 8.0.0, this extension no longer changes the appearance of the TYPO3 backend login
screen. This is now the job of a dedicated extension: **id_be_login**.

:Extension key:
    id_be_login

:Package name:
    ideative/t3-be-login

:TER:
    https://extensions.typo3.org/extension/id_be_login

:Packagist:
    https://packagist.org/packages/ideative/t3-be-login

:Requirements:
    TYPO3 14.3 LTS and PHP 8.4 or later

Install it with composer::

   composer require ideative/t3-be-login

Its backend module, :guilabel:`System > Login appearance` (administrators only), configures the
background image (file, random image of a folder or remote random image), the logo, the colors,
the footnote, and the position, opacity and corner radius of the login box.

..  _login_options_migration:

Upgrading from version 7 or older
=================================

The former login settings of rt_pages_tree_icons are ignored and are not transferred to
id_be_login. Set them again in its module:

- Background color, opacity and border radius of the login form
  (backLoginBackColor, backLoginFormTransparent, backLoginFormOpacity, backLoginBorderRadius).
- Random background image (backLoginRandomImage, randomImageUrl).

These keys, and backLoginFormBorder, can be removed from
:php:`$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['rt_pages_tree_icons']` in
:file:`config/system/settings.php`.

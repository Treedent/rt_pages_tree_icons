..  include:: /Includes.rst.txt

..  _installation:

============
Installation
============

*   How is the extension installed?

..  confval:: Using composer

    Example::

       composer require syradev/rt_pages_tree_icons

    The avatar SVGs are then copied automatically to /fileadmin/Avatars/, see :ref:`avatars`.




..  confval:: Using Extension Manager

    Where to download Extension zip?::

       https://extensions.typo3.org/extension/rt_pages_tree_icons

    Without Composer, the avatars are not copied automatically: run the command
    icons:avatarsinstall, see :ref:`avatars`.



..  confval:: Upgrading from an older version

    Run the upgrade wizard "Pages Tree Icons: replace the page icon values no longer
    offered" in :guilabel:`System > Upgrade > Upgrade Wizard`, or::

       vendor/bin/typo3 upgrade:run rtPagesTreeIconsLegacyValues

    It gives the pages that use an icon value no longer offered (Threads of the
    Applications category, "hidden in menu" Amazon Web Services and Apache HTTP)
    the current value. Until then, these pages keep their icon.

..  attention::
   Are there any dependencies that need to be resolved?

   This version requires TYPO3 V14LTS (14.3) and PHP 8.2 to 8.5.

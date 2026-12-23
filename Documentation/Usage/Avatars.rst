..  include:: /Includes.rst.txt
..  index:: Usage
..  _avatars:

=====================
Avatars
=====================

The extension ships a large number of SVGs which can be used as avatars for your backend user accounts.
They are copied to the **/fileadmin/Avatars/** folder automatically, once, after
``composer require syradev/rt_pages_tree_icons``. If TYPO3 is not set up yet or its database is not
reachable at that moment, Composer displays a message and its next run tries again.

Avatars deleted afterwards are not copied again by Composer. To copy them again, for example after an
update or after removing and reinstalling the extension, or without Composer, run the command::

   vendor/bin/typo3 icons:avatarsinstall

The command copies them to the "Avatars" folder of the default file storage (fileadmin in a standard
installation); the files already there are kept.

..  note::
    Up to version 7.0.0 the avatars were in the Initialisation/Files folder, which TYPO3 copies to
    **/fileadmin/rt_pages_tree_icons/** when the extension is set up. This folder can be deleted if
    the avatars are not used from it.

..  figure:: /Images/Avatars.jpg
    :class: with-shadow
    :alt: Fileadmin Avatars SVGs
    :width: 700px

    Fileadmin Avatars SVGs

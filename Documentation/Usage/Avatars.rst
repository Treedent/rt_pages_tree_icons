..  include:: /Includes.rst.txt
..  index:: Usage
..  _avatars:

=====================
Avatars
=====================

The extension ships a large number of SVGs which can be used as avatars for your backend user accounts.
Copy them to the **/fileadmin/Avatars/** folder with the command::

   vendor/bin/typo3 icons:avatarsinstall

The command copies them to the "Avatars" folder of the default file storage (fileadmin in a standard
installation); the files already there are kept. The files are not copied automatically when the
extension is set up.

..  note::
    Up to version 7.0.0 the avatars were in the Initialisation/Files folder, which TYPO3 copies to
    **/fileadmin/rt_pages_tree_icons/** when the extension is set up. This folder can be deleted if
    the avatars are not used from it.

..  figure:: /Images/Avatars.jpg
    :class: with-shadow
    :alt: Fileadmin Avatars SVGs
    :width: 700px

    Fileadmin Avatars SVGs

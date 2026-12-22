..  include:: /Includes.rst.txt
..  index:: Configuration
..  _login_options:

=====================
Login Options
=====================

You can adust backend login interface appearance by configuring the global extension.

- Admin Tools > Settings module > Configure extensions > rt_pages_tree_icons.

..  figure:: /Images/SettingsConfiguratioLoginOptions.jpg
    :class: with-shadow
    :alt: TYPO3 Login Screen Options
    :width: 700px

    TYPO3 Login Screen Options

|
|

With this configuration, you can:

- Enable changing opacity of the TYPO3 backend login form background:
   - backLoginFormTransparent [boolean]
- Change the opacity value of the TYPO3 backend login form background:
   - backLoginFormOpacity [options]
- Display the border of the TYPO3 backend login form:
   - backLoginFormBorder [boolean]
- Change the border radius value of the TYPO3 backend login form:
   - backLoginBorderRadius [string]
- Change the background color value of the TYPO3 backend login form:
   - backLoginBackColor [string, #rrggbb]
- Enable use of random images from external URL
   - backLoginRandomImage [boolean]
- Change the Random image URL with your own
   - randomImageUrl [https://picsum.photos/1440/900/]

The texts and fields of the login card follow the colour scheme that suits its background colour:
dark texts on a light colour, light texts on a dark colour, whatever the TYPO3 colour scheme is.
Under 50% opacity, the background image shows more than the colour: the card keeps the TYPO3 colour scheme.

The login stylesheet is generated from these settings into
**public/typo3temp/assets/css/rt_pages_tree_icons/**, under a new file name whenever they change.

When the random image is enabled, the host of randomImageUrl and its subdomains are allowed as image
sources in the backend Content-Security-Policy (Configuration/ContentSecurityPolicies.php).
Flush the caches after changing randomImageUrl.

|
|

..  confval:: PHP - Login Options

    Adjust backend login interface appearance::

       <?php
       // config/system/settings.php

       return [
          'EXTENSIONS' => [
             'rt_pages_tree_icons' => [
             'backLoginBackColor' => '#f0b81f',
             'backLoginBorderRadius' => '6',
             'backLoginFormBorder' => '1',
             'backLoginFormOpacity' => '0.5',
             'backLoginFormTransparent' => '1',
             'backLoginRandomImage' => '1',
             'randomImageUrl' => 'https://picsum.photos/1440/900/',
            ],
         ],
      ];

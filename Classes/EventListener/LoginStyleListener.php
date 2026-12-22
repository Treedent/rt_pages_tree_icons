<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\EventListener;

use Syradev\RtPagesTreeIcons\Backend\LoginStyleGenerator;
use TYPO3\CMS\Backend\LoginProvider\Event\ModifyPageLayoutOnLoginProviderSelectionEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\PathUtility;

/**
 * Adds the login stylesheet of the extension configuration (transparent form, colour, radius,
 * random background image) to the backend login page, and only there.
 * See https://docs.typo3.org/m/typo3/reference-coreapi/13.4/en-us/ApiOverview/Events/Events/Backend/ModifyPageLayoutOnLoginProviderSelectionEvent.html
 */
#[AsEventListener(identifier: 'rt-pages-tree-icons/login-style')]
final class LoginStyleListener
{
    public function __invoke(ModifyPageLayoutOnLoginProviderSelectionEvent $event): void
    {
        $file = LoginStyleGenerator::stylesheet();
        if ($file !== null) {
            $event->getPageRenderer()->addCssFile(
                PathUtility::getAbsoluteWebPath(Environment::getPublicPath() . '/' . $file)
            );
        }
    }
}

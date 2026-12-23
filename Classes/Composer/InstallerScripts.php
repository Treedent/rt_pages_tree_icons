<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Composer;

use Composer\Script\Event;
use TYPO3\CMS\Composer\Plugin\Core\InstallerScriptsRegistration;
use TYPO3\CMS\Composer\Plugin\Core\ScriptDispatcher;

/**
 * Found by typo3/cms-composer-installers by its name (<PSR-4 namespace>Composer\InstallerScripts)
 * and called at the end of composer require, install, update and dump-autoload.
 */
final class InstallerScripts implements InstallerScriptsRegistration
{
    public static function register(Event $event, ScriptDispatcher $scriptDispatcher): void
    {
        // After the scripts of the Core (priority 50), which write the package list TYPO3 boots with
        $scriptDispatcher->addInstallerScript(new InstallAvatars(), 10);
    }
}

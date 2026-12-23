<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Composer;

use Composer\Script\Event;
use Composer\Util\ProcessExecutor;
use Symfony\Component\Process\PhpExecutableFinder;
use TYPO3\CMS\Composer\Plugin\Core\InstallerScript;

/**
 * Runs "typo3 icons:avatarsinstall --once" in its own process. Never makes Composer fail: without
 * a TYPO3 set up or a reachable database (first installation, build server), it says so and the
 * next Composer run tries again.
 */
final class InstallAvatars implements InstallerScript
{
    private const TIMEOUT = 60;

    public function run(Event $event): bool
    {
        $io = $event->getIO();
        $timeout = ProcessExecutor::getTimeout();
        try {
            ProcessExecutor::setTimeout(self::TIMEOUT);
            $process = new ProcessExecutor($io);
            $exitCode = $process->execute([
                (new PhpExecutableFinder())->find(false) ?: 'php',
                $event->getComposer()->getConfig()->get('bin-dir') . '/typo3',
                'icons:avatarsinstall',
                '--once',
            ], $output);
            $error = $process->getErrorOutput();
        } catch (\Throwable $e) {
            [$exitCode, $output, $error] = [1, '', $e->getMessage()];
        } finally {
            ProcessExecutor::setTimeout($timeout);
        }

        if ($exitCode === 0) {
            if (trim((string)$output) !== '') {
                $io->writeError('<info>rt_pages_tree_icons:</info> ' . trim($output));
            }
            return true;
        }
        $io->writeError(
            '<comment>rt_pages_tree_icons: avatars not copied, normal if TYPO3 is not set up yet or its database is not reachable. '
            . 'The next Composer run tries again (-v shows the error), or run: vendor/bin/typo3 icons:avatarsinstall</comment>'
        );
        $io->writeError(trim($output . "\n" . $error), true, $io::VERBOSE);
        return true;
    }
}

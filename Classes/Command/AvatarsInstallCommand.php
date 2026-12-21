<?php

namespace Syradev\RtPagesTreeIcons\Command;

use Symfony\Component\Console\Command\Command;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class AvatarsInstallCommand extends Command
{
    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->setHelp('Copy a set of user avatars to fileadmin directory.');
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sourcePath = ExtensionManagementUtility::extPath('rt_pages_tree_icons') . 'Initialisation/Files/';
        $avatarsPath = '/fileadmin/Avatars/';
        $targetPath = Environment::getPublicPath() . $avatarsPath;
        if (!is_dir($targetPath)) {
            GeneralUtility::mkdir_deep($targetPath);
        }
        GeneralUtility::copyDirectory($sourcePath, $targetPath);
        $output->writeln('The avatars have been successfully copied into: ' . $avatarsPath);
        return Command::SUCCESS;
    }
}
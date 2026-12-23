<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Copies the avatars shipped in Resources/Private/Avatars/ to the "Avatars" folder of the default
 * file storage (fileadmin/Avatars/ in a standard installation), through the File Abstraction
 * Layer: the files are indexed and existing files are kept. Not in Initialisation/Files/, which
 * TYPO3 copies to fileadmin/rt_pages_tree_icons/ whenever the extension is set up.
 *
 * Run with --once by Composer (Classes/Composer/InstallAvatars.php): avatars deleted afterwards do
 * not come back at the next Composer run.
 *
 * Registered in Configuration/Services.yaml (not with #[AsCommand]): only the tag can make the
 * command non-schedulable.
 */
final class AvatarsInstallCommand extends Command
{
    private const FOLDER = 'Avatars';

    public function __construct(
        private readonly StorageRepository $storageRepository,
        private readonly Registry $registry,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setHelp('Copy a set of user avatars to the "Avatars" folder of the default file storage (fileadmin/Avatars/).');
        $this->addOption('once', null, InputOption::VALUE_NONE, 'Do nothing if the avatars were already copied once');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('once') && $this->registry->get('rt_pages_tree_icons', 'avatarsInstalled')) {
            return Command::SUCCESS;
        }

        // Storage permissions are checked against the backend user (_cli_ on the command line)
        Bootstrap::initializeBackendAuthentication();

        $storage = $this->storageRepository->getDefaultStorage();
        if ($storage === null) {
            $output->writeln('<error>No default file storage is configured.</error>');
            return Command::FAILURE;
        }
        $folder = $storage->hasFolder(self::FOLDER)
            ? $storage->getFolder(self::FOLDER)
            : $storage->createFolder(self::FOLDER);

        $sourcePath = ExtensionManagementUtility::extPath('rt_pages_tree_icons', 'Resources/Private/Avatars/');
        $copied = $skipped = 0;
        foreach (glob($sourcePath . '*.svg') ?: [] as $file) {
            $fileName = basename($file);
            if ($folder->hasFile($fileName)) {
                $skipped++;
                continue;
            }
            // Copy (not move) the file of the extension
            $storage->addFile($file, $folder, $fileName, DuplicationBehavior::CANCEL, false);
            $copied++;
        }
        $this->registry->set('rt_pages_tree_icons', 'avatarsInstalled', true);

        $output->writeln(sprintf(
            '%d avatars copied into %s (%d already there).',
            $copied,
            $folder->getPublicUrl() ?? $folder->getCombinedIdentifier(),
            $skipped
        ));
        return Command::SUCCESS;
    }
}

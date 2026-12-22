<?php

declare(strict_types=1);

namespace Syradev\RtPagesTreeIcons\Updates;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Install\Attribute\UpgradeWizard;
use TYPO3\CMS\Install\Updates\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Install\Updates\UpgradeWizardInterface;

/**
 * Replaces the page icon values ("Contains Plugin" field, pages.module) that the extension no longer
 * offers by their current values.
 * See https://docs.typo3.org/m/typo3/reference-coreapi/13.4/en-us/ExtensionArchitecture/HowTo/UpdateExtensions/UpdateWizards/Creation.html
 */
#[UpgradeWizard('rtPagesTreeIconsLegacyValues')]
final class LegacyIconValuesUpgradeWizard implements UpgradeWizardInterface
{
    /**
     * Old value => current value. Also read by Configuration/TCA/Overrides/pages.php, so that pages
     * keep their icon until the wizard has run.
     */
    public const LEGACY_VALUES = [
        // Threads: in the Social networks category only (7.0.0)
        'appthreads' => 'socialthread',
        'appthreads-h' => 'socialthread-h',
        // "Hidden in menu" values that did not match their icon (before 7.0.0)
        'appaws-h' => 'appmsaws-h',
        'appachehttp-h' => 'appapachehttp-h',
    ];

    public function __construct(private readonly ConnectionPool $connectionPool) {}

    public function getTitle(): string
    {
        return 'Pages Tree Icons: replace the page icon values no longer offered';
    }

    public function getDescription(): string
    {
        return 'Pages using the Threads icon of the Applications category get the Threads icon of the Social networks category, '
            . 'and the "hidden in menu" icon values of Amazon Web Services and Apache HTTP get their corrected names.';
    }

    public function updateNecessary(): bool
    {
        return $this->countLegacyPages() > 0;
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable('pages');
        foreach (self::LEGACY_VALUES as $legacyValue => $newValue) {
            // All versions of the page (languages, workspaces, deleted records) keep the same icon
            $connection->update('pages', ['module' => $newValue], ['module' => $legacyValue]);
        }
        return true;
    }

    /**
     * @return string[]
     */
    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    private function countLegacyPages(): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        // Every record counts, deleted and workspace records included
        $queryBuilder->getRestrictions()->removeAll();
        return (int)$queryBuilder
            ->count('uid')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->in(
                    'module',
                    $queryBuilder->createNamedParameter(array_keys(self::LEGACY_VALUES), Connection::PARAM_STR_ARRAY)
                )
            )
            ->executeQuery()
            ->fetchOne();
    }
}

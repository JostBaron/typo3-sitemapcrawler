<?php

declare(strict_types=1);

namespace Jbaron\Sitemapcrawler\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\Tca\TcaMigration;
use TYPO3\CMS\Core\Database\Schema\SchemaMigrator;
use TYPO3\CMS\Core\Database\Schema\SqlReader;
use TYPO3\CMS\Core\DataHandling\PageDoktypeRegistry;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class ConfigurationTest extends AbstractFunctionalTestCase
{
    #[Test]
    public function tableIsAllowedOnStandardPages(): void
    {
        self::assertTrue(
            GeneralUtility::makeInstance(PageDoktypeRegistry::class)
                ->isRecordTypeAllowedForDoktype(self::TABLE, PageRepository::DOKTYPE_DEFAULT)
        );
    }

    /**
     * TYPO3 migrates outdated TCA on the fly and only logs it, so outdated settings
     * would otherwise go unnoticed.
     */
    #[Test]
    public function tcaNeedsNoMigration(): void
    {
        $tca = require __DIR__ . '/../../Configuration/TCA/' . self::TABLE . '.php';
        self::assertIsArray($tca);

        $migration = new TcaMigration();
        $result = $migration->migrate([self::TABLE => $tca]);
        // TYPO3 13 returns the TCA and keeps the messages, TYPO3 14 returns both in an object.
        $messages = \is_array($result) ? $migration->getMessages() : $result->getMessages();

        self::assertSame([], $messages);
    }

    /**
     * Guards against definitions in ext_tables.sql that the database reports differently
     * than TYPO3 expects: the schema update would offer the same change again and again.
     */
    #[Test]
    public function createdTableNeedsNoSchemaUpdate(): void
    {
        $sqlReader = GeneralUtility::makeInstance(SqlReader::class);
        $suggestions = GeneralUtility::makeInstance(SchemaMigrator::class)->getUpdateSuggestions(
            $sqlReader->getCreateTableStatementArray($sqlReader->getTablesDefinitionString())
        );

        self::assertStringNotContainsString(self::TABLE, \json_encode($suggestions, JSON_THROW_ON_ERROR));
    }
}

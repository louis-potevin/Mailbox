<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The language the words of a special event were written in.
 */
final class Version20261203105527 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The language of the words of a special event';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_event ADD COLUMN locale VARCHAR(8) DEFAULT \'\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_event DROP COLUMN locale');
    }
}

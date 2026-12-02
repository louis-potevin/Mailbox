<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202094441 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Follow-ups of sent messages.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE follow_up (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(290) NOT NULL, message_id VARCHAR(255) NOT NULL, due DATETIME NOT NULL)');
        $this->addSql('CREATE INDEX IDX_7BBC5A9CCF60E67CDF0FA28A ON follow_up (owner, due)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE follow_up');
    }
}

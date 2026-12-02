<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202092542 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Templates to put into messages.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE reply_template (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(254) NOT NULL, name VARCHAR(80) NOT NULL, subject VARCHAR(300) DEFAULT \'\' NOT NULL, html CLOB NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE INDEX IDX_E2170276CF60E67C ON reply_template (owner)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE reply_template');
    }
}

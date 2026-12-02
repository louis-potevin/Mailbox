<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202102004 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A signature per address';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE alias ADD COLUMN signature CLOB DEFAULT \'\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__alias AS SELECT id, created_at, owner, address, note FROM alias');
        $this->addSql('DROP TABLE alias');
        $this->addSql('CREATE TABLE alias (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, created_at DATETIME NOT NULL, owner VARCHAR(254) NOT NULL, address VARCHAR(254) NOT NULL, note VARCHAR(80) NOT NULL)');
        $this->addSql('INSERT INTO alias (id, created_at, owner, address, note) SELECT id, created_at, owner, address, note FROM __temp__alias');
        $this->addSql('DROP TABLE __temp__alias');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E16C6B94D4E6F81 ON alias (address)');
        $this->addSql('CREATE INDEX IDX_E16C6B94CF60E67C ON alias (owner)');
    }
}

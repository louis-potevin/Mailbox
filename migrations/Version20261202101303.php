<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202101303 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Contact groups';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contact ADD COLUMN contact_groups CLOB DEFAULT \'[]\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__contact AS SELECT id, owner, address, name, organization, phone, notes, favorite, times_contacted, last_contacted FROM contact');
        $this->addSql('DROP TABLE contact');
        $this->addSql('CREATE TABLE contact (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(254) NOT NULL, address VARCHAR(254) NOT NULL, name VARCHAR(120) NOT NULL, organization VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL, notes CLOB NOT NULL, favorite BOOLEAN NOT NULL, times_contacted INTEGER NOT NULL, last_contacted DATETIME DEFAULT NULL)');
        $this->addSql('INSERT INTO contact (id, owner, address, name, organization, phone, notes, favorite, times_contacted, last_contacted) SELECT id, owner, address, name, organization, phone, notes, favorite, times_contacted, last_contacted FROM __temp__contact');
        $this->addSql('DROP TABLE __temp__contact');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_4C62E638CF60E67CD4E6F81 ON contact (owner, address)');
    }
}

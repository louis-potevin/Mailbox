<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130124855 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE passkey (id VARCHAR(24) NOT NULL, digest VARCHAR(64) NOT NULL, owner VARCHAR(254) NOT NULL, handle VARCHAR(64) NOT NULL, name VARCHAR(80) NOT NULL, record CLOB NOT NULL, sealed CLOB NOT NULL, created_at DATETIME NOT NULL, used_at DATETIME DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_85347CD12A0B2 ON passkey (digest)');
        $this->addSql('CREATE INDEX IDX_85347CCF60E67C ON passkey (owner)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE passkey');
    }
}

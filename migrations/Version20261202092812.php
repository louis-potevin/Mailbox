<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202092812 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Where the inbox of a transferred mailbox arrives.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE transfer_job ADD COLUMN inbox VARCHAR(200) DEFAULT \'INBOX\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__transfer_job AS SELECT id, owner, source_id, address, continuous, since, keyword, status, total, seen, copied, skipped, folder, error, failures, progress, source_secret, target_secret, created_at, next_run_at, last_run_at FROM transfer_job');
        $this->addSql('DROP TABLE transfer_job');
        $this->addSql('CREATE TABLE transfer_job (id VARCHAR(24) NOT NULL, owner VARCHAR(254) NOT NULL, source_id VARCHAR(16) NOT NULL, address VARCHAR(254) NOT NULL, continuous BOOLEAN NOT NULL, since DATE DEFAULT NULL, keyword VARCHAR(20) DEFAULT NULL, status VARCHAR(12) NOT NULL, total INTEGER NOT NULL, seen INTEGER NOT NULL, copied INTEGER NOT NULL, skipped INTEGER NOT NULL, folder VARCHAR(200) NOT NULL, error VARCHAR(300) NOT NULL, failures INTEGER NOT NULL, progress CLOB NOT NULL, source_secret CLOB NOT NULL, target_secret CLOB NOT NULL, created_at DATETIME NOT NULL, next_run_at DATETIME NOT NULL, last_run_at DATETIME DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO transfer_job (id, owner, source_id, address, continuous, since, keyword, status, total, seen, copied, skipped, folder, error, failures, progress, source_secret, target_secret, created_at, next_run_at, last_run_at) SELECT id, owner, source_id, address, continuous, since, keyword, status, total, seen, copied, skipped, folder, error, failures, progress, source_secret, target_secret, created_at, next_run_at, last_run_at FROM __temp__transfer_job');
        $this->addSql('DROP TABLE __temp__transfer_job');
        $this->addSql('CREATE INDEX IDX_D636465A7B00651C8586114 ON transfer_job (status, next_run_at)');
    }
}

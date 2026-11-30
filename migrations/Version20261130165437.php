<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130165437 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE alias (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, created_at DATETIME NOT NULL, owner VARCHAR(254) NOT NULL, address VARCHAR(254) NOT NULL, note VARCHAR(80) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E16C6B94D4E6F81 ON alias (address)');
        $this->addSql('CREATE INDEX IDX_E16C6B94CF60E67C ON alias (owner)');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN receive_minutes INTEGER DEFAULT 5 NOT NULL');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN aliases INTEGER DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN filters INTEGER DEFAULT 50 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE alias');
        $this->addSql('CREATE TEMPORARY TABLE __temp__plan AS SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM "plan"');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, transfers INTEGER DEFAULT 1 NOT NULL, api_per_hour INTEGER DEFAULT 500 NOT NULL, api_per_day INTEGER DEFAULT 5000 NOT NULL, api_per_month INTEGER DEFAULT 50000 NOT NULL, beta BOOLEAN DEFAULT 0 NOT NULL, send_per_hour INTEGER DEFAULT 100 NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('INSERT INTO "plan" (id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at) SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM __temp__plan');
        $this->addSql('DROP TABLE __temp__plan');
    }
}

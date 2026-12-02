<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202214027 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Notifications from the administration; earlier versions of plans kept for the accounts that have them.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE notification (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, recipient VARCHAR(254) NOT NULL, batch VARCHAR(16) NOT NULL, kind VARCHAR(16) NOT NULL, level VARCHAR(12) NOT NULL, title VARCHAR(120) NOT NULL, body CLOB NOT NULL, link VARCHAR(500) NOT NULL, sender VARCHAR(254) NOT NULL, created_at DATETIME NOT NULL, read_at DATETIME DEFAULT NULL, answer VARCHAR(12) NOT NULL, answered_at DATETIME DEFAULT NULL, previous_id INTEGER DEFAULT NULL, CONSTRAINT FK_BF5476CA2DE62210 FOREIGN KEY (previous_id) REFERENCES "plan" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX notification_recipient ON notification (recipient, read_at)');
        $this->addSql('CREATE INDEX notification_batch ON notification (batch)');
        $this->addSql('CREATE INDEX IDX_BF5476CA2DE62210 ON notification (previous_id)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__plan AS SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, send_per_hour, transfers, api_per_hour, api_per_day, api_per_month, beta, receive_minutes, aliases, filters FROM "plan"');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, send_per_hour INTEGER DEFAULT 100 NOT NULL, transfers INTEGER DEFAULT 1 NOT NULL, api_per_hour INTEGER DEFAULT 500 NOT NULL, api_per_day INTEGER DEFAULT 5000 NOT NULL, api_per_month INTEGER DEFAULT 50000 NOT NULL, beta BOOLEAN DEFAULT 0 NOT NULL, receive_minutes INTEGER DEFAULT 5 NOT NULL, aliases INTEGER DEFAULT 0 NOT NULL, filters INTEGER DEFAULT 50 NOT NULL, version INTEGER DEFAULT 1 NOT NULL, successor_id INTEGER DEFAULT NULL, CONSTRAINT FK_DD5A5B7D7323E667 FOREIGN KEY (successor_id) REFERENCES "plan" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO "plan" (id, name, tagline, monthly, yearly, quota_mb, spaces, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, send_per_hour, transfers, api_per_hour, api_per_day, api_per_month, beta, receive_minutes, aliases, filters) SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, send_per_hour, transfers, api_per_hour, api_per_day, api_per_month, beta, receive_minutes, aliases, filters FROM __temp__plan');
        $this->addSql('DROP TABLE __temp__plan');
        $this->addSql('CREATE INDEX IDX_DD5A5B7D7323E667 ON "plan" (successor_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE notification');
        $this->addSql('CREATE TEMPORARY TABLE __temp__plan AS SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, receive_minutes, aliases, filters, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM "plan"');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, transfers INTEGER DEFAULT 1 NOT NULL, api_per_hour INTEGER DEFAULT 500 NOT NULL, api_per_day INTEGER DEFAULT 5000 NOT NULL, api_per_month INTEGER DEFAULT 50000 NOT NULL, receive_minutes INTEGER DEFAULT 5 NOT NULL, aliases INTEGER DEFAULT 0 NOT NULL, filters INTEGER DEFAULT 50 NOT NULL, beta BOOLEAN DEFAULT 0 NOT NULL, send_per_hour INTEGER DEFAULT 100 NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('INSERT INTO "plan" (id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, receive_minutes, aliases, filters, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at) SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, receive_minutes, aliases, filters, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM __temp__plan');
        $this->addSql('DROP TABLE __temp__plan');
    }
}

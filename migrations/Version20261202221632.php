<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202221632 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Occasional discounts on plans, kept by those who subscribe while they run.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE "plan" ADD COLUMN promo_percent INTEGER DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN promo_label VARCHAR(60) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN promo_starts DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN promo_ends DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN stripe_coupon VARCHAR(100) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE "plan" ADD COLUMN stripe_coupon_percent INTEGER DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE subscription ADD COLUMN discount_percent INTEGER DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE subscription ADD COLUMN discount_label VARCHAR(60) DEFAULT \'\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__plan AS SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, receive_minutes, aliases, filters, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, version, successor_id FROM "plan"');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, transfers INTEGER DEFAULT 1 NOT NULL, api_per_hour INTEGER DEFAULT 500 NOT NULL, api_per_day INTEGER DEFAULT 5000 NOT NULL, api_per_month INTEGER DEFAULT 50000 NOT NULL, receive_minutes INTEGER DEFAULT 5 NOT NULL, aliases INTEGER DEFAULT 0 NOT NULL, filters INTEGER DEFAULT 50 NOT NULL, beta BOOLEAN DEFAULT 0 NOT NULL, send_per_hour INTEGER DEFAULT 100 NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, version INTEGER DEFAULT 1 NOT NULL, successor_id INTEGER DEFAULT NULL, CONSTRAINT FK_DD5A5B7D7323E667 FOREIGN KEY (successor_id) REFERENCES "plan" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO "plan" (id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, receive_minutes, aliases, filters, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, version, successor_id) SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, transfers, api_per_hour, api_per_day, api_per_month, receive_minutes, aliases, filters, beta, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, version, successor_id FROM __temp__plan');
        $this->addSql('DROP TABLE __temp__plan');
        $this->addSql('CREATE INDEX IDX_DD5A5B7D7323E667 ON "plan" (successor_id)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__subscription AS SELECT owner, status, customer_id, subscription_id, started_at, period_end, ending, billing_interval, plan_id FROM subscription');
        $this->addSql('DROP TABLE subscription');
        $this->addSql('CREATE TABLE subscription (owner VARCHAR(254) NOT NULL, status VARCHAR(24) NOT NULL, customer_id VARCHAR(100) DEFAULT NULL, subscription_id VARCHAR(100) DEFAULT NULL, started_at DATETIME DEFAULT NULL, period_end DATETIME DEFAULT NULL, ending BOOLEAN NOT NULL, billing_interval VARCHAR(8) NOT NULL, plan_id INTEGER DEFAULT NULL, PRIMARY KEY (owner), CONSTRAINT FK_A3C664D3E899029B FOREIGN KEY (plan_id) REFERENCES "plan" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO subscription (owner, status, customer_id, subscription_id, started_at, period_end, ending, billing_interval, plan_id) SELECT owner, status, customer_id, subscription_id, started_at, period_end, ending, billing_interval, plan_id FROM __temp__subscription');
        $this->addSql('DROP TABLE __temp__subscription');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A3C664D39395C3F3 ON subscription (customer_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A3C664D39A1887DC ON subscription (subscription_id)');
        $this->addSql('CREATE INDEX IDX_A3C664D3E899029B ON subscription (plan_id)');
    }
}

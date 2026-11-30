<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130114925 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE account_key (owner VARCHAR(254) NOT NULL, salt VARCHAR(64) NOT NULL, wrapped CLOB NOT NULL, PRIMARY KEY (owner))');
        $this->addSql('CREATE TABLE connected_account (id VARCHAR(16) NOT NULL, owner VARCHAR(254) NOT NULL, mode VARCHAR(8) NOT NULL, address VARCHAR(254) NOT NULL, label VARCHAR(40) NOT NULL, hue INTEGER NOT NULL, username VARCHAR(254) NOT NULL, imap_host VARCHAR(254) NOT NULL, imap_port INTEGER NOT NULL, smtp_host VARCHAR(254) NOT NULL, smtp_port INTEGER NOT NULL, secret CLOB NOT NULL, position INTEGER NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EEC6115DCF60E67CD4E6F8197CA47AB ON connected_account (owner, address, mode)');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, continuous_transfers BOOLEAN NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE subscription (owner VARCHAR(254) NOT NULL, status VARCHAR(24) NOT NULL, customer_id VARCHAR(100) DEFAULT NULL, subscription_id VARCHAR(100) DEFAULT NULL, started_at DATETIME DEFAULT NULL, period_end DATETIME DEFAULT NULL, ending BOOLEAN NOT NULL, billing_interval VARCHAR(8) NOT NULL, plan_id INTEGER DEFAULT NULL, PRIMARY KEY (owner), CONSTRAINT FK_A3C664D3E899029B FOREIGN KEY (plan_id) REFERENCES "plan" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A3C664D39395C3F3 ON subscription (customer_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A3C664D39A1887DC ON subscription (subscription_id)');
        $this->addSql('CREATE INDEX IDX_A3C664D3E899029B ON subscription (plan_id)');
        $this->addSql('CREATE TABLE transfer_job (id VARCHAR(24) NOT NULL, owner VARCHAR(254) NOT NULL, source_id VARCHAR(16) NOT NULL, address VARCHAR(254) NOT NULL, continuous BOOLEAN NOT NULL, since DATE DEFAULT NULL, keyword VARCHAR(20) DEFAULT NULL, status VARCHAR(12) NOT NULL, total INTEGER NOT NULL, seen INTEGER NOT NULL, copied INTEGER NOT NULL, skipped INTEGER NOT NULL, folder VARCHAR(200) NOT NULL, error VARCHAR(300) NOT NULL, failures INTEGER NOT NULL, progress CLOB NOT NULL, source_secret CLOB NOT NULL, target_secret CLOB NOT NULL, created_at DATETIME NOT NULL, next_run_at DATETIME NOT NULL, last_run_at DATETIME DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_D636465A7B00651C8586114 ON transfer_job (status, next_run_at)');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN plans_enabled BOOLEAN DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN operator_name VARCHAR(120) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN operator_status VARCHAR(300) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN operator_address VARCHAR(300) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN operator_phone VARCHAR(40) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN publication_director VARCHAR(120) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN hosting_provider VARCHAR(300) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN mediator VARCHAR(300) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN governing_law VARCHAR(120) DEFAULT \'\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE account_key');
        $this->addSql('DROP TABLE connected_account');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('DROP TABLE subscription');
        $this->addSql('DROP TABLE transfer_job');
        $this->addSql('CREATE TEMPORARY TABLE __temp__instance_settings AS SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, api_enabled, api_per_minute, api_per_day, updated_at FROM instance_settings');
        $this->addSql('DROP TABLE instance_settings');
        $this->addSql('CREATE TABLE instance_settings (id SMALLINT NOT NULL, name VARCHAR(40) NOT NULL, tagline VARCHAR(120) NOT NULL, login_notice CLOB NOT NULL, support_address VARCHAR(254) NOT NULL, default_light_theme VARCHAR(64) NOT NULL, default_dark_theme VARCHAR(64) NOT NULL, allow_custom_themes BOOLEAN NOT NULL, max_message_size_mb INTEGER NOT NULL, default_quota_mb INTEGER NOT NULL, outbound_enabled BOOLEAN NOT NULL, relay_host VARCHAR(254) NOT NULL, max_recipients_per_message INTEGER NOT NULL, max_messages_per_hour INTEGER NOT NULL, greylisting BOOLEAN NOT NULL, spam_threshold INTEGER NOT NULL, two_factor_policy VARCHAR(10) DEFAULT \'optional\' NOT NULL, registration VARCHAR(10) DEFAULT \'closed\' NOT NULL, home_page BOOLEAN DEFAULT 1 NOT NULL, indexable BOOLEAN DEFAULT 1 NOT NULL, api_enabled BOOLEAN DEFAULT 1 NOT NULL, api_per_minute INTEGER DEFAULT 120 NOT NULL, api_per_day INTEGER DEFAULT 20000 NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO instance_settings (id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, api_enabled, api_per_minute, api_per_day, updated_at) SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, api_enabled, api_per_minute, api_per_day, updated_at FROM __temp__instance_settings');
        $this->addSql('DROP TABLE __temp__instance_settings');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130105558 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE account_deletion (owner VARCHAR(254) NOT NULL, requested_at DATETIME NOT NULL, purge_at DATETIME NOT NULL, PRIMARY KEY (owner))');
        $this->addSql('CREATE TABLE api_token (id VARCHAR(40) NOT NULL, owner VARCHAR(254) NOT NULL, name VARCHAR(80) NOT NULL, scopes CLOB NOT NULL, digest VARCHAR(64) NOT NULL, hint VARCHAR(8) NOT NULL, sealed CLOB NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME DEFAULT NULL, used_at DATETIME DEFAULT NULL, used_from VARCHAR(45) DEFAULT NULL, client_id CLOB DEFAULT NULL, resource VARCHAR(300) DEFAULT NULL, refresh_digest VARCHAR(64) DEFAULT NULL, previous_refresh_digest VARCHAR(64) DEFAULT NULL, refresh_sealed CLOB DEFAULT NULL, refresh_expires_at DATETIME DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_7BA2F5EBD12A0B2 ON api_token (digest)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_7BA2F5EB3CE456DD ON api_token (refresh_digest)');
        $this->addSql('CREATE INDEX IDX_7BA2F5EBCF60E67C ON api_token (owner)');
        $this->addSql('CREATE TABLE invitation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, digest VARCHAR(64) NOT NULL, note VARCHAR(80) NOT NULL, created_by VARCHAR(254) NOT NULL, expires_at DATETIME NOT NULL, used_by VARCHAR(254) DEFAULT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_F11D61A2D12A0B2 ON invitation (digest)');
        $this->addSql('CREATE TABLE retired_address (digest VARCHAR(64) NOT NULL, at DATETIME NOT NULL, PRIMARY KEY (digest))');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN registration VARCHAR(10) DEFAULT \'closed\' NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN home_page BOOLEAN DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN indexable BOOLEAN DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN api_enabled BOOLEAN DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN api_per_minute INTEGER DEFAULT 120 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN api_per_day INTEGER DEFAULT 20000 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE account_deletion');
        $this->addSql('DROP TABLE api_token');
        $this->addSql('DROP TABLE invitation');
        $this->addSql('DROP TABLE retired_address');
        $this->addSql('CREATE TEMPORARY TABLE __temp__instance_settings AS SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, updated_at FROM instance_settings');
        $this->addSql('DROP TABLE instance_settings');
        $this->addSql('CREATE TABLE instance_settings (id SMALLINT NOT NULL, name VARCHAR(40) NOT NULL, tagline VARCHAR(120) NOT NULL, login_notice CLOB NOT NULL, support_address VARCHAR(254) NOT NULL, default_light_theme VARCHAR(64) NOT NULL, default_dark_theme VARCHAR(64) NOT NULL, allow_custom_themes BOOLEAN NOT NULL, max_message_size_mb INTEGER NOT NULL, default_quota_mb INTEGER NOT NULL, outbound_enabled BOOLEAN NOT NULL, relay_host VARCHAR(254) NOT NULL, max_recipients_per_message INTEGER NOT NULL, max_messages_per_hour INTEGER NOT NULL, greylisting BOOLEAN NOT NULL, spam_threshold INTEGER NOT NULL, two_factor_policy VARCHAR(10) DEFAULT \'optional\' NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO instance_settings (id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, updated_at) SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, updated_at FROM __temp__instance_settings');
        $this->addSql('DROP TABLE __temp__instance_settings');
    }
}

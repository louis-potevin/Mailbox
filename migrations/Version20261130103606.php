<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130103606 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_password (id VARCHAR(40) NOT NULL, owner VARCHAR(254) NOT NULL, name VARCHAR(80) NOT NULL, usage_type VARCHAR(8) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_3D422678CF60E67C ON app_password (owner)');
        $this->addSql('CREATE TABLE two_factor (owner VARCHAR(254) NOT NULL, totp_secret CLOB DEFAULT NULL, email VARCHAR(254) DEFAULT NULL, phone VARCHAR(16) DEFAULT NULL, recovery_codes CLOB NOT NULL, preferred VARCHAR(8) DEFAULT NULL, trusted_version INTEGER NOT NULL, derived_password BOOLEAN NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (owner))');
        $this->addSql('CREATE TABLE web_session (id VARCHAR(64) NOT NULL, owner VARCHAR(254) NOT NULL, ip VARCHAR(45) NOT NULL, user_agent VARCHAR(400) NOT NULL, created_at DATETIME NOT NULL, seen_at DATETIME NOT NULL, ended_at DATETIME DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_38EB7B4ACF60E67C ON web_session (owner)');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN two_factor_policy VARCHAR(10) DEFAULT \'optional\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE app_password');
        $this->addSql('DROP TABLE two_factor');
        $this->addSql('DROP TABLE web_session');
        $this->addSql('CREATE TEMPORARY TABLE __temp__instance_settings AS SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, updated_at FROM instance_settings');
        $this->addSql('DROP TABLE instance_settings');
        $this->addSql('CREATE TABLE instance_settings (id SMALLINT NOT NULL, name VARCHAR(40) NOT NULL, tagline VARCHAR(120) NOT NULL, login_notice CLOB NOT NULL, support_address VARCHAR(254) NOT NULL, default_light_theme VARCHAR(64) NOT NULL, default_dark_theme VARCHAR(64) NOT NULL, allow_custom_themes BOOLEAN NOT NULL, max_message_size_mb INTEGER NOT NULL, default_quota_mb INTEGER NOT NULL, outbound_enabled BOOLEAN NOT NULL, relay_host VARCHAR(254) NOT NULL, max_recipients_per_message INTEGER NOT NULL, max_messages_per_hour INTEGER NOT NULL, greylisting BOOLEAN NOT NULL, spam_threshold INTEGER NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO instance_settings (id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, updated_at) SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, updated_at FROM __temp__instance_settings');
        $this->addSql('DROP TABLE __temp__instance_settings');
    }
}

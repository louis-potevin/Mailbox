<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130123618 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE note (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, date DATE NOT NULL, kind VARCHAR(12) NOT NULL, title_fr VARCHAR(120) NOT NULL, title_en VARCHAR(120) NOT NULL, text_fr VARCHAR(500) NOT NULL, text_en VARCHAR(500) NOT NULL)');
        $this->addSql('CREATE INDEX IDX_CFBDFA14AA9E377A ON note (date)');
        $this->addSql('CREATE TABLE scheduled_message (id VARCHAR(24) NOT NULL, owner VARCHAR(254) NOT NULL, send_at DATETIME NOT NULL, created_at DATETIME NOT NULL, status VARCHAR(12) NOT NULL, failures INTEGER NOT NULL, error VARCHAR(300) NOT NULL, sealed CLOB NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_D27A663B7B00651CC6FDA417 ON scheduled_message (status, send_at)');
        $this->addSql('CREATE TABLE snooze (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(290) NOT NULL, uid INTEGER NOT NULL, until DATETIME NOT NULL)');
        $this->addSql('CREATE INDEX IDX_D2B07803CF60E67C8F2A2583 ON snooze (owner, until)');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN api_per_hour INTEGER DEFAULT 3000 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN api_per_month INTEGER DEFAULT 300000 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN product_news BOOLEAN DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN beta CLOB DEFAULT \'{}\' NOT NULL');
        $this->addSql('CREATE TEMPORARY TABLE __temp__plan AS SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, send_per_hour FROM "plan"');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, send_per_hour INTEGER DEFAULT 100 NOT NULL, transfers INTEGER DEFAULT 1 NOT NULL, api_per_hour INTEGER DEFAULT 500 NOT NULL, api_per_day INTEGER DEFAULT 5000 NOT NULL, api_per_month INTEGER DEFAULT 50000 NOT NULL, beta BOOLEAN DEFAULT 0 NOT NULL)');
        $this->addSql('INSERT INTO "plan" (id, name, tagline, monthly, yearly, quota_mb, spaces, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, send_per_hour) SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at, send_per_hour FROM __temp__plan');
        $this->addSql('DROP TABLE __temp__plan');
        $this->addSql('ALTER TABLE user_settings ADD COLUMN beta CLOB DEFAULT \'{}\' NOT NULL');
        $this->addSql('ALTER TABLE user_settings ADD COLUMN news_seen VARCHAR(10) DEFAULT \'\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE note');
        $this->addSql('DROP TABLE scheduled_message');
        $this->addSql('DROP TABLE snooze');
        $this->addSql('CREATE TEMPORARY TABLE __temp__instance_settings AS SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, plans_enabled, currency, operator_name, operator_status, operator_address, operator_phone, publication_director, hosting_provider, mediator, governing_law, api_enabled, api_per_minute, api_per_day, updated_at FROM instance_settings');
        $this->addSql('DROP TABLE instance_settings');
        $this->addSql('CREATE TABLE instance_settings (id SMALLINT NOT NULL, name VARCHAR(40) NOT NULL, tagline VARCHAR(120) NOT NULL, login_notice CLOB NOT NULL, support_address VARCHAR(254) NOT NULL, default_light_theme VARCHAR(64) NOT NULL, default_dark_theme VARCHAR(64) NOT NULL, allow_custom_themes BOOLEAN NOT NULL, max_message_size_mb INTEGER NOT NULL, default_quota_mb INTEGER NOT NULL, outbound_enabled BOOLEAN NOT NULL, relay_host VARCHAR(254) NOT NULL, max_recipients_per_message INTEGER NOT NULL, max_messages_per_hour INTEGER NOT NULL, greylisting BOOLEAN NOT NULL, spam_threshold INTEGER NOT NULL, two_factor_policy VARCHAR(10) DEFAULT \'optional\' NOT NULL, registration VARCHAR(10) DEFAULT \'closed\' NOT NULL, home_page BOOLEAN DEFAULT 1 NOT NULL, indexable BOOLEAN DEFAULT 1 NOT NULL, plans_enabled BOOLEAN DEFAULT 0 NOT NULL, currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL, operator_name VARCHAR(120) DEFAULT \'\' NOT NULL, operator_status VARCHAR(300) DEFAULT \'\' NOT NULL, operator_address VARCHAR(300) DEFAULT \'\' NOT NULL, operator_phone VARCHAR(40) DEFAULT \'\' NOT NULL, publication_director VARCHAR(120) DEFAULT \'\' NOT NULL, hosting_provider VARCHAR(300) DEFAULT \'\' NOT NULL, mediator VARCHAR(300) DEFAULT \'\' NOT NULL, governing_law VARCHAR(120) DEFAULT \'\' NOT NULL, api_enabled BOOLEAN DEFAULT 1 NOT NULL, api_per_minute INTEGER DEFAULT 120 NOT NULL, api_per_day INTEGER DEFAULT 20000 NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO instance_settings (id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, plans_enabled, currency, operator_name, operator_status, operator_address, operator_phone, publication_director, hosting_provider, mediator, governing_law, api_enabled, api_per_minute, api_per_day, updated_at) SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, plans_enabled, currency, operator_name, operator_status, operator_address, operator_phone, publication_director, hosting_provider, mediator, governing_law, api_enabled, api_per_minute, api_per_day, updated_at FROM __temp__instance_settings');
        $this->addSql('DROP TABLE __temp__instance_settings');
        $this->addSql('CREATE TEMPORARY TABLE __temp__plan AS SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM "plan"');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, send_per_hour INTEGER DEFAULT 100 NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, continuous_transfers BOOLEAN NOT NULL)');
        $this->addSql('INSERT INTO "plan" (id, name, tagline, monthly, yearly, quota_mb, spaces, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at) SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, send_per_hour, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM __temp__plan');
        $this->addSql('DROP TABLE __temp__plan');
        $this->addSql('CREATE TEMPORARY TABLE __temp__user_settings AS SELECT address, color_mode, light_theme, dark_theme, density, reading_pane, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, recovery_key_at, terms_version, page_size, desktop_notifications, confirm_delete, mark_as_read, always_show_images, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only FROM user_settings');
        $this->addSql('DROP TABLE user_settings');
        $this->addSql('CREATE TABLE user_settings (address VARCHAR(254) NOT NULL, color_mode VARCHAR(10) NOT NULL, light_theme VARCHAR(64) NOT NULL, dark_theme VARCHAR(64) NOT NULL, density VARCHAR(12) NOT NULL, reading_pane VARCHAR(8) NOT NULL, updated_at DATETIME NOT NULL, language VARCHAR(5) DEFAULT \'auto\' NOT NULL, display_name VARCHAR(120) NOT NULL, signature CLOB NOT NULL, signature_on_replies BOOLEAN NOT NULL, undo_send_seconds INTEGER NOT NULL, default_reply VARCHAR(10) NOT NULL, show_preview BOOLEAN NOT NULL, conversation_view BOOLEAN NOT NULL, keyboard_shortcuts BOOLEAN NOT NULL, recovery_key_at DATETIME DEFAULT NULL, terms_version VARCHAR(10) DEFAULT \'\' NOT NULL, page_size INTEGER DEFAULT 50 NOT NULL, desktop_notifications BOOLEAN DEFAULT 0 NOT NULL, confirm_delete BOOLEAN NOT NULL, mark_as_read VARCHAR(8) NOT NULL, always_show_images BOOLEAN NOT NULL, vacation_enabled BOOLEAN NOT NULL, vacation_subject VARCHAR(200) NOT NULL, vacation_body CLOB NOT NULL, vacation_start DATE DEFAULT NULL, vacation_end DATE DEFAULT NULL, vacation_contacts_only BOOLEAN NOT NULL, PRIMARY KEY (address))');
        $this->addSql('INSERT INTO user_settings (address, color_mode, light_theme, dark_theme, density, reading_pane, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, recovery_key_at, terms_version, page_size, desktop_notifications, confirm_delete, mark_as_read, always_show_images, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only) SELECT address, color_mode, light_theme, dark_theme, density, reading_pane, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, recovery_key_at, terms_version, page_size, desktop_notifications, confirm_delete, mark_as_read, always_show_images, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only FROM __temp__user_settings');
        $this->addSql('DROP TABLE __temp__user_settings');
    }
}

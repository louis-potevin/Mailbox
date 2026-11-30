<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130120059 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE "plan" ADD COLUMN send_per_hour INTEGER DEFAULT 100 NOT NULL');
        $this->addSql('ALTER TABLE user_settings ADD COLUMN terms_version VARCHAR(10) DEFAULT \'\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__plan AS SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, continuous_transfers, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM "plan"');
        $this->addSql('DROP TABLE "plan"');
        $this->addSql('CREATE TABLE "plan" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(30) NOT NULL, tagline VARCHAR(120) NOT NULL, monthly INTEGER NOT NULL, yearly INTEGER NOT NULL, quota_mb INTEGER NOT NULL, spaces INTEGER NOT NULL, continuous_transfers BOOLEAN NOT NULL, api BOOLEAN NOT NULL, highlighted BOOLEAN NOT NULL, active BOOLEAN NOT NULL, position INTEGER NOT NULL, stripe_monthly VARCHAR(100) NOT NULL, stripe_yearly VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('INSERT INTO "plan" (id, name, tagline, monthly, yearly, quota_mb, spaces, continuous_transfers, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at) SELECT id, name, tagline, monthly, yearly, quota_mb, spaces, continuous_transfers, api, highlighted, active, position, stripe_monthly, stripe_yearly, created_at FROM __temp__plan');
        $this->addSql('DROP TABLE __temp__plan');
        $this->addSql('CREATE TEMPORARY TABLE __temp__user_settings AS SELECT address, color_mode, light_theme, dark_theme, density, reading_pane, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, page_size, desktop_notifications, confirm_delete, mark_as_read, always_show_images, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only FROM user_settings');
        $this->addSql('DROP TABLE user_settings');
        $this->addSql('CREATE TABLE user_settings (address VARCHAR(254) NOT NULL, color_mode VARCHAR(10) NOT NULL, light_theme VARCHAR(64) NOT NULL, dark_theme VARCHAR(64) NOT NULL, density VARCHAR(12) NOT NULL, reading_pane VARCHAR(8) NOT NULL, updated_at DATETIME NOT NULL, language VARCHAR(5) DEFAULT \'auto\' NOT NULL, display_name VARCHAR(120) NOT NULL, signature CLOB NOT NULL, signature_on_replies BOOLEAN NOT NULL, undo_send_seconds INTEGER NOT NULL, default_reply VARCHAR(10) NOT NULL, show_preview BOOLEAN NOT NULL, conversation_view BOOLEAN NOT NULL, keyboard_shortcuts BOOLEAN NOT NULL, page_size INTEGER DEFAULT 50 NOT NULL, desktop_notifications BOOLEAN DEFAULT 0 NOT NULL, confirm_delete BOOLEAN NOT NULL, mark_as_read VARCHAR(8) NOT NULL, always_show_images BOOLEAN NOT NULL, vacation_enabled BOOLEAN NOT NULL, vacation_subject VARCHAR(200) NOT NULL, vacation_body CLOB NOT NULL, vacation_start DATE DEFAULT NULL, vacation_end DATE DEFAULT NULL, vacation_contacts_only BOOLEAN NOT NULL, PRIMARY KEY (address))');
        $this->addSql('INSERT INTO user_settings (address, color_mode, light_theme, dark_theme, density, reading_pane, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, page_size, desktop_notifications, confirm_delete, mark_as_read, always_show_images, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only) SELECT address, color_mode, light_theme, dark_theme, density, reading_pane, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, page_size, desktop_notifications, confirm_delete, mark_as_read, always_show_images, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only FROM __temp__user_settings');
        $this->addSql('DROP TABLE __temp__user_settings');
    }
}

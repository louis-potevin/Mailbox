<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129231259 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE audit_entry (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, at DATETIME NOT NULL, actor VARCHAR(254) NOT NULL, "action" VARCHAR(60) NOT NULL, target VARCHAR(254) NOT NULL, details CLOB NOT NULL, ip VARCHAR(45) NOT NULL)');
        $this->addSql('CREATE INDEX IDX_2C6AF9876A57FD3C ON audit_entry (at)');
        $this->addSql('CREATE TABLE blocked_sender (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(254) DEFAULT NULL, pattern VARCHAR(254) NOT NULL, "action" VARCHAR(10) NOT NULL, note VARCHAR(200) NOT NULL, created_by VARCHAR(254) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EBBCB5B9CF60E67CA3BCFC8E ON blocked_sender (owner, pattern)');
        $this->addSql('CREATE TABLE contact (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(254) NOT NULL, address VARCHAR(254) NOT NULL, name VARCHAR(120) NOT NULL, organization VARCHAR(120) NOT NULL, phone VARCHAR(40) NOT NULL, notes CLOB NOT NULL, favorite BOOLEAN NOT NULL, times_contacted INTEGER NOT NULL, last_contacted DATETIME DEFAULT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_4C62E638CF60E67CD4E6F81 ON contact (owner, address)');
        $this->addSql('CREATE TABLE custom_theme (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(60) NOT NULL, scheme VARCHAR(5) NOT NULL, tokens CLOB NOT NULL, owner VARCHAR(254) DEFAULT NULL, shared BOOLEAN NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE instance_settings (id SMALLINT NOT NULL, name VARCHAR(40) NOT NULL, tagline VARCHAR(120) NOT NULL, login_notice CLOB NOT NULL, support_address VARCHAR(254) NOT NULL, default_light_theme VARCHAR(64) NOT NULL, default_dark_theme VARCHAR(64) NOT NULL, allow_custom_themes BOOLEAN NOT NULL, max_message_size_mb INTEGER NOT NULL, default_quota_mb INTEGER NOT NULL, outbound_enabled BOOLEAN NOT NULL, relay_host VARCHAR(254) NOT NULL, max_recipients_per_message INTEGER NOT NULL, max_messages_per_hour INTEGER NOT NULL, greylisting BOOLEAN NOT NULL, spam_threshold INTEGER NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE label (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(254) NOT NULL, name VARCHAR(40) NOT NULL, hue INTEGER NOT NULL, keyword VARCHAR(20) NOT NULL, position INTEGER NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EA750E8CF60E67C5E237E06 ON label (owner, name)');
        $this->addSql('CREATE TABLE mail_filter (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner VARCHAR(254) NOT NULL, name VARCHAR(80) NOT NULL, enabled BOOLEAN NOT NULL, match_all BOOLEAN NOT NULL, conditions CLOB NOT NULL, actions CLOB NOT NULL, stop BOOLEAN NOT NULL, position INTEGER NOT NULL)');
        $this->addSql('CREATE TABLE user_settings (address VARCHAR(254) NOT NULL, color_mode VARCHAR(10) NOT NULL, light_theme VARCHAR(64) NOT NULL, dark_theme VARCHAR(64) NOT NULL, density VARCHAR(12) NOT NULL, reading_pane VARCHAR(8) NOT NULL, updated_at DATETIME NOT NULL, display_name VARCHAR(120) NOT NULL, signature CLOB NOT NULL, signature_on_replies BOOLEAN NOT NULL, undo_send_seconds INTEGER NOT NULL, default_reply VARCHAR(10) NOT NULL, show_preview BOOLEAN NOT NULL, conversation_view BOOLEAN NOT NULL, keyboard_shortcuts BOOLEAN NOT NULL, confirm_delete BOOLEAN NOT NULL, mark_as_read VARCHAR(8) NOT NULL, always_show_images BOOLEAN NOT NULL, vacation_enabled BOOLEAN NOT NULL, vacation_subject VARCHAR(200) NOT NULL, vacation_body CLOB NOT NULL, vacation_start DATE DEFAULT NULL, vacation_end DATE DEFAULT NULL, vacation_contacts_only BOOLEAN NOT NULL, PRIMARY KEY (address))');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE audit_entry');
        $this->addSql('DROP TABLE blocked_sender');
        $this->addSql('DROP TABLE contact');
        $this->addSql('DROP TABLE custom_theme');
        $this->addSql('DROP TABLE instance_settings');
        $this->addSql('DROP TABLE label');
        $this->addSql('DROP TABLE mail_filter');
        $this->addSql('DROP TABLE user_settings');
    }
}

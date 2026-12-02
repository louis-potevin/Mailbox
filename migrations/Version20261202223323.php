<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202223323 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Special events (Christmas, Halloween…) and the choice to turn their decorations off.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE site_event (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, theme VARCHAR(20) NOT NULL, title VARCHAR(80) NOT NULL, text VARCHAR(240) NOT NULL, link VARCHAR(500) NOT NULL, link_label VARCHAR(40) NOT NULL, starts DATE NOT NULL, ends DATE NOT NULL)');
        $this->addSql('CREATE INDEX site_event_days ON site_event (starts, ends)');
        $this->addSql('ALTER TABLE user_settings ADD COLUMN seasonal_decor BOOLEAN DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE site_event');
        $this->addSql('CREATE TEMPORARY TABLE __temp__user_settings AS SELECT address, color_mode, light_theme, dark_theme, density, reading_pane, text_size, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, recovery_key_at, beta, news_seen, welcomed, terms_version, page_size, desktop_notifications, notify_contacts_only, confirm_delete, mark_as_read, always_show_images, image_senders, muted_threads, saved_searches, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only FROM user_settings');
        $this->addSql('DROP TABLE user_settings');
        $this->addSql('CREATE TABLE user_settings (address VARCHAR(254) NOT NULL, color_mode VARCHAR(10) NOT NULL, light_theme VARCHAR(64) NOT NULL, dark_theme VARCHAR(64) NOT NULL, density VARCHAR(12) NOT NULL, reading_pane VARCHAR(8) NOT NULL, text_size VARCHAR(8) DEFAULT \'normal\' NOT NULL, updated_at DATETIME NOT NULL, language VARCHAR(5) DEFAULT \'auto\' NOT NULL, display_name VARCHAR(120) NOT NULL, signature CLOB NOT NULL, signature_on_replies BOOLEAN NOT NULL, undo_send_seconds INTEGER NOT NULL, default_reply VARCHAR(10) NOT NULL, show_preview BOOLEAN NOT NULL, conversation_view BOOLEAN NOT NULL, keyboard_shortcuts BOOLEAN NOT NULL, recovery_key_at DATETIME DEFAULT NULL, beta CLOB DEFAULT \'{}\' NOT NULL, news_seen VARCHAR(20) DEFAULT \'\' NOT NULL, welcomed BOOLEAN DEFAULT 1 NOT NULL, terms_version VARCHAR(10) DEFAULT \'\' NOT NULL, page_size INTEGER DEFAULT 50 NOT NULL, desktop_notifications BOOLEAN DEFAULT 0 NOT NULL, notify_contacts_only BOOLEAN DEFAULT 0 NOT NULL, confirm_delete BOOLEAN NOT NULL, mark_as_read VARCHAR(8) NOT NULL, always_show_images BOOLEAN NOT NULL, image_senders CLOB DEFAULT \'[]\' NOT NULL, muted_threads CLOB DEFAULT \'[]\' NOT NULL, saved_searches CLOB DEFAULT \'[]\' NOT NULL, vacation_enabled BOOLEAN NOT NULL, vacation_subject VARCHAR(200) NOT NULL, vacation_body CLOB NOT NULL, vacation_start DATE DEFAULT NULL, vacation_end DATE DEFAULT NULL, vacation_contacts_only BOOLEAN NOT NULL, PRIMARY KEY (address))');
        $this->addSql('INSERT INTO user_settings (address, color_mode, light_theme, dark_theme, density, reading_pane, text_size, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, recovery_key_at, beta, news_seen, welcomed, terms_version, page_size, desktop_notifications, notify_contacts_only, confirm_delete, mark_as_read, always_show_images, image_senders, muted_threads, saved_searches, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only) SELECT address, color_mode, light_theme, dark_theme, density, reading_pane, text_size, updated_at, language, display_name, signature, signature_on_replies, undo_send_seconds, default_reply, show_preview, conversation_view, keyboard_shortcuts, recovery_key_at, beta, news_seen, welcomed, terms_version, page_size, desktop_notifications, notify_contacts_only, confirm_delete, mark_as_read, always_show_images, image_senders, muted_threads, saved_searches, vacation_enabled, vacation_subject, vacation_body, vacation_start, vacation_end, vacation_contacts_only FROM __temp__user_settings');
        $this->addSql('DROP TABLE __temp__user_settings');
    }
}

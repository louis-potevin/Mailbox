<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202230119 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Advent calendar: the gifts of each plan, the doors opened.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE advent_claim (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, kind VARCHAR(12) NOT NULL, amount INTEGER NOT NULL, until DATETIME DEFAULT NULL, used BOOLEAN DEFAULT 0 NOT NULL, credit INTEGER DEFAULT 0 NOT NULL, extended DATETIME DEFAULT NULL, opened_at DATETIME NOT NULL, owner VARCHAR(254) NOT NULL, year SMALLINT NOT NULL, day SMALLINT NOT NULL, target_id INTEGER DEFAULT NULL, CONSTRAINT FK_8459E72F158E0B66 FOREIGN KEY (target_id) REFERENCES "plan" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX advent_claim_owner ON advent_claim (owner, kind)');
        $this->addSql('CREATE UNIQUE INDEX advent_claim_door ON advent_claim (owner, year, day)');
        $this->addSql('CREATE INDEX IDX_8459E72F158E0B66 ON advent_claim (target_id)');
        $this->addSql('CREATE TABLE advent_gift (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, kind VARCHAR(12) NOT NULL, amount INTEGER NOT NULL, day SMALLINT NOT NULL, target_id INTEGER DEFAULT NULL, plan_id INTEGER NOT NULL, CONSTRAINT FK_4D222EFA158E0B66 FOREIGN KEY (target_id) REFERENCES "plan" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_4D222EFAE899029B FOREIGN KEY (plan_id) REFERENCES "plan" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX advent_gift_door ON advent_gift (plan_id, day)');
        $this->addSql('CREATE INDEX IDX_4D222EFA158E0B66 ON advent_gift (target_id)');
        $this->addSql('CREATE INDEX IDX_4D222EFAE899029B ON advent_gift (plan_id)');
        $this->addSql('ALTER TABLE instance_settings ADD COLUMN advent_enabled BOOLEAN DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE advent_claim');
        $this->addSql('DROP TABLE advent_gift');
        $this->addSql('CREATE TEMPORARY TABLE __temp__instance_settings AS SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, plans_enabled, currency, operator_name, operator_status, operator_address, operator_phone, publication_director, hosting_provider, mediator, governing_law, api_enabled, api_per_minute, api_per_hour, api_per_month, product_news, beta, api_per_day, logo, logo_type, updated_at FROM instance_settings');
        $this->addSql('DROP TABLE instance_settings');
        $this->addSql('CREATE TABLE instance_settings (id SMALLINT NOT NULL, name VARCHAR(40) NOT NULL, tagline VARCHAR(120) NOT NULL, login_notice CLOB NOT NULL, support_address VARCHAR(254) NOT NULL, default_light_theme VARCHAR(64) NOT NULL, default_dark_theme VARCHAR(64) NOT NULL, allow_custom_themes BOOLEAN NOT NULL, max_message_size_mb INTEGER NOT NULL, default_quota_mb INTEGER NOT NULL, outbound_enabled BOOLEAN NOT NULL, relay_host VARCHAR(254) NOT NULL, max_recipients_per_message INTEGER NOT NULL, max_messages_per_hour INTEGER NOT NULL, greylisting BOOLEAN NOT NULL, spam_threshold INTEGER NOT NULL, two_factor_policy VARCHAR(10) DEFAULT \'optional\' NOT NULL, registration VARCHAR(10) DEFAULT \'closed\' NOT NULL, home_page BOOLEAN DEFAULT 1 NOT NULL, indexable BOOLEAN DEFAULT 1 NOT NULL, plans_enabled BOOLEAN DEFAULT 0 NOT NULL, currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL, operator_name VARCHAR(120) DEFAULT \'\' NOT NULL, operator_status VARCHAR(300) DEFAULT \'\' NOT NULL, operator_address VARCHAR(300) DEFAULT \'\' NOT NULL, operator_phone VARCHAR(40) DEFAULT \'\' NOT NULL, publication_director VARCHAR(120) DEFAULT \'\' NOT NULL, hosting_provider VARCHAR(300) DEFAULT \'\' NOT NULL, mediator VARCHAR(300) DEFAULT \'\' NOT NULL, governing_law VARCHAR(120) DEFAULT \'\' NOT NULL, api_enabled BOOLEAN DEFAULT 1 NOT NULL, api_per_minute INTEGER DEFAULT 120 NOT NULL, api_per_hour INTEGER DEFAULT 3000 NOT NULL, api_per_month INTEGER DEFAULT 300000 NOT NULL, product_news BOOLEAN DEFAULT 1 NOT NULL, beta CLOB DEFAULT \'{}\' NOT NULL, api_per_day INTEGER DEFAULT 20000 NOT NULL, logo CLOB DEFAULT NULL, logo_type VARCHAR(20) DEFAULT \'\' NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO instance_settings (id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, plans_enabled, currency, operator_name, operator_status, operator_address, operator_phone, publication_director, hosting_provider, mediator, governing_law, api_enabled, api_per_minute, api_per_hour, api_per_month, product_news, beta, api_per_day, logo, logo_type, updated_at) SELECT id, name, tagline, login_notice, support_address, default_light_theme, default_dark_theme, allow_custom_themes, max_message_size_mb, default_quota_mb, outbound_enabled, relay_host, max_recipients_per_message, max_messages_per_hour, greylisting, spam_threshold, two_factor_policy, registration, home_page, indexable, plans_enabled, currency, operator_name, operator_status, operator_address, operator_phone, publication_director, hosting_provider, mediator, governing_law, api_enabled, api_per_minute, api_per_hour, api_per_month, product_news, beta, api_per_day, logo, logo_type, updated_at FROM __temp__instance_settings');
        $this->addSql('DROP TABLE __temp__instance_settings');
    }
}

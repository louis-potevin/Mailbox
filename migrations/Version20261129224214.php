<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129224214 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE custom_theme (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(60) NOT NULL, scheme VARCHAR(5) NOT NULL, tokens CLOB NOT NULL, owner VARCHAR(254) DEFAULT NULL, shared BOOLEAN NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE user_settings (address VARCHAR(254) NOT NULL, color_mode VARCHAR(10) NOT NULL, light_theme VARCHAR(64) NOT NULL, dark_theme VARCHAR(64) NOT NULL, density VARCHAR(12) NOT NULL, reading_pane VARCHAR(8) NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (address))');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE custom_theme');
        $this->addSql('DROP TABLE user_settings');
    }
}

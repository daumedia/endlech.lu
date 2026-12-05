<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Öffnungszeiten entfallen (Betreiberentscheidung 2026-12-05).
 *
 * Endlech.lu pflegt keine eigenen Öffnungszeiten mehr: Sie veralten schneller, als
 * ein Mensch sie nachtragen kann, und ein falsches „Geöffnet“ schickt Besucher vor
 * eine verschlossene Tür. Aktuelle Zeiten führt Google Maps; ein Verweis dorthin
 * ist möglich, aber nicht Teil dieser Änderung.
 *
 * ⚠ **Der Rückweg stellt nur die leere Tabelle wieder her, nicht die Zeiten.** Wer sie
 * braucht, holt sie aus einer Sicherung von vor dem Ausrollen (Coolify, 7 Tagesstände).
 *
 * Kein Fenster zwischen Containertausch und Migration: Der neue Code kennt die Tabelle
 * nicht mehr, eine noch vorhandene stört ihn nicht; der alte läuft nach dem Tausch nicht
 * mehr. Die Reihenfolge ist egal.
 */
final class Version20261205140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Öffnungszeiten entfernt: Tabelle opening_hour gelöscht';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP TABLE opening_hour');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TABLE opening_hour (id INT AUTO_INCREMENT NOT NULL, restaurant_id INT NOT NULL, day_of_week INT NOT NULL, open_time TIME DEFAULT NULL, close_time TIME DEFAULT NULL, INDEX IDX_969BD765B1E7706E (restaurant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE opening_hour ADD CONSTRAINT FK_969BD765B1E7706E FOREIGN KEY (restaurant_id) REFERENCES restaurant (id) ON DELETE CASCADE');
    }
}

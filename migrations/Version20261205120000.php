<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Goosty entfällt als Bestellplattform (2026-12-05).
 *
 * Reine Datenmigration, kein Schemawechsel. Die Domain `goosty.lu` leitet seit
 * spätestens 2026-12-05 auf eine fremde Seite mit Glücksspielwerbung weiter —
 * jede Adresse darunter, auch die Startseite. Der Lieferdienst besteht nicht mehr;
 * ein Bestelllink dorthin schickt Besucher auf ein Online-Casino.
 *
 * Die Zeilen werden gelöscht, nicht umgeschrieben: Eine Adresse unter `goosty.lu`
 * taugt unter keiner anderen Plattform.
 *
 * ⚠ **Ohne diese Migration bleiben die Zeilen nicht harmlos liegen**, obwohl der
 * Enum-Fall fehlt. `platform` ist ein schlichtes `VARCHAR`, `getPlatformEnum()`
 * liefert dafür `null` — die Detailseite blendet die Zeile aus, aber
 * `RestaurantTransformer` gibt sie in `/api/v1` mit Adresse weiter aus, und im
 * Admin-Formular fände das Auswahlfeld keinen passenden Wert: Speichern scheiterte
 * an „Plattform fehlt“, bis jemand die Zeile von Hand entfernt.
 *
 * Kein Fenster zwischen Containertausch und Migration: Der neue Code liest eine
 * verbliebene `goosty`-Zeile ohne Fehler (siehe oben), die Reihenfolge ist egal.
 */
final class Version20261205120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove ordering options for the defunct Goosty delivery platform';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM ordering_option WHERE platform = 'goosty'");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Die gelöschten Goosty-Adressen lassen sich nicht wiederherstellen — und zeigten ohnehin auf eine fremde Seite.');
    }
}

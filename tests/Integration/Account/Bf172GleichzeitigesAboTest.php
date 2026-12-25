<?php

declare(strict_types=1);

namespace App\Tests\Integration\Account;

use App\Account\NewsletterSubscription;
use App\Entity\User;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * BF-172 — zwei gleichzeitige Erst-Abos desselben Kontos aus zwei Sitzungen ergaben HTTP 500.
 *
 * Beide Anfragen fanden noch keine Zeile im Auftragsbuch und legten eine an; die zweite scheiterte
 * am Unique-Index auf `email`. Seit dem Rest von BF-251 sperrt das Abonnieren das Konto: Die zweite
 * Anfrage kommt erst dran, wenn die erste fertig ist, und liest dann deren Stand. Nachgestellt ist
 * genau dieser Augenblick — das Konto ist noch ohne Abo geladen, die andere Anfrage hat gespeichert.
 * Dass eine FREMDE Quelle dieselbe Adresse anlegt, prüft `Bf253BestaetigungNebenherTest`.
 */
final class Bf172GleichzeitigesAboTest extends KernelTestCase
{
    public function testBf172DieVerloreneAnfrageEndetOhneAusnahme(): void
    {
        self::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $user = new User();
        $user->setName('Gleichzeitig')->setEmail('f12-gleichzeitig@qa.lu')->setPassword('x')->setIsVerified(true);
        $em->persist($user);
        $em->flush();

        $verbindung = $em->getConnection();
        $verbindung->executeStatement("UPDATE `user` SET marketing_consent_at = '2026-12-01 10:00:00' WHERE id = ?", [$user->getId()]);
        $verbindung->executeStatement(
            "INSERT INTO marketing_contact (email, locale, origin, consent_at, sync_state, attempts, created_at, updated_at) VALUES (?, 'de', 'account', '2026-12-01 10:00:00', 'synced', 0, NOW(), NOW())",
            ['f12-gleichzeitig@qa.lu'],
        );
        self::assertFalse($user->hasMarketingConsent(), 'Voraussetzung: Diese Anfrage weiß noch nichts davon.');

        $dienst = new NewsletterSubscription(
            static::getContainer()->get(MarketingContactRegistry::class),
            static::getContainer()->get(FreshContactWriter::class),
        );

        self::assertFalse($dienst->subscribe($user, 'fr'), 'Die andere Anfrage hat das Abo schon angelegt — für diese ist nichts geschehen.');
        self::assertSame(
            ['synced', 'de', '2026-12-01 10:00:00'],
            $verbindung->fetchNumeric('SELECT sync_state, locale, consent_at FROM marketing_contact WHERE email = ?', ['f12-gleichzeitig@qa.lu']),
        );
        self::assertTrue($em->isOpen());
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\MarketingContact;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;

/**
 * BF-255 am Bestätigungslink: Die Zeile unter der NEUEN Adresse wird unter der Sperre neu gelesen. Der Löschauftrag eines
 * Widerrufs, der zwischen Nachschlagen und Sperre ankam, bleibt stehen.
 *
 * Die Sperren selbst prüft `Integration/Marketing/Bf255AdresswechselNeueAdresseTest` mit zwei Verbindungen.
 */
final class Bf255AdresswechselWiderrufNebenherTest extends AbstractWebTestCase
{
    private const string ALT = 'bf255w-alt@qa.lu';
    private const string NEU = 'bf255w-neu@qa.lu';

    public function testLoeschauftragUnterDerNeuenAdresseBleibt(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $konto = (new User())->setName('Bf255')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true);
        $token = $konto->requestEmailChange(self::NEU);
        $em->persist($konto);
        foreach ([self::ALT => MarketingOrigin::ACCOUNT, self::NEU => MarketingOrigin::PARTNER] as $email => $herkunft) {
            $em->persist((new MarketingContact())->setEmail($email)->setOrigin($herkunft)->setLocale('de')
                ->setConsentAt(new \DateTimeImmutable('-1 day'))->setRevokedAt(self::ALT === $email ? new \DateTimeImmutable('-1 hour') : null)
                ->setSyncState(MarketingSyncState::SYNCED)->setSyncedAt(new \DateTimeImmutable('-5 minutes')));
        }
        $em->flush();
        $em->clear();
        $db = $em->getConnection();
        $lauscher = new class(self::NEU, static fn () => $db->executeStatement("UPDATE marketing_contact SET sync_state = 'removal_pending' WHERE email = ?", [self::NEU])) {
            public bool $scharf = true;

            public function __construct(private readonly string $email, private readonly \Closure $nebenher)
            {
            }

            public function postLoad(PostLoadEventArgs $args): void
            {
                $zeile = $args->getObject();
                if ($this->scharf && $zeile instanceof MarketingContact && $this->email === $zeile->getEmail()) {
                    $this->scharf = false;
                    ($this->nebenher)();
                }
            }
        };
        $em->getEventManager()->addEventListener(Events::postLoad, $lauscher);
        try {
            $client->request('GET', self::LOCALE.'/verify/email-change/'.$token);
        } finally {
            $em->getEventManager()->removeEventListener(Events::postLoad, $lauscher);
        }

        self::assertResponseRedirects(self::LOCALE.'/login');
        self::assertFalse($lauscher->scharf, 'Voraussetzung: Der Widerruf kam dazwischen.');
        self::assertSame('removal_pending', $db->fetchOne('SELECT sync_state FROM marketing_contact WHERE email = ?', [self::NEU]));
    }
}

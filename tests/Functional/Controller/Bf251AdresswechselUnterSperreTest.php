<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\User;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;

/**
 * BF-251 — der bestätigte Adresswechsel läuft unter Sperre und liest das Konto dabei neu. Was zwischen dem Laden und der
 * Sperre geschah, gilt: Ein eben abgebrochener Wechsel wird nicht mehr wirksam.
 */
final class Bf251AdresswechselUnterSperreTest extends AbstractWebTestCase
{
    private const string ALT = 'bf251-alt@qa.lu';
    private const string NEU = 'bf251-neu@qa.lu';

    public function testAbgebrochenerWechselWirdNichtMehrWirksam(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $konto = (new User())->setName('Bf251')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true);
        $token = $konto->requestEmailChange(self::NEU);
        $em->persist($konto);
        $em->flush();
        $id = $konto->getId();
        $em->clear();
        $db = $em->getConnection();
        $lauscher = new class(static fn () => $db->executeStatement('UPDATE `user` SET pending_email = NULL, pending_email_token = NULL, pending_email_token_expires_at = NULL WHERE id = ?', [$id])) {
            private bool $scharf = true;

            public function __construct(private readonly \Closure $nebenher)
            {
            }

            public function postLoad(PostLoadEventArgs $args): void
            {
                if ($this->scharf && $args->getObject() instanceof User) {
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

        self::assertResponseRedirects(self::LOCALE.'/');
        self::assertSame(self::ALT, $db->fetchOne('SELECT email FROM `user` WHERE id = ?', [$id]));
    }
}

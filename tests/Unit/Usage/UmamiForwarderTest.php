<?php

namespace App\Tests\Unit\Usage;

use App\Usage\UmamiForwarder;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\CurlHttpClient;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Lock\Exception\LockAcquiringException;
use Symfony\Component\Lock\Exception\LockStorageException;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Yaml\Yaml;

/** Feature 11 · Weiterleitung an die Umami-Domain — Adresse im Zählaufruf, Kopfzeilen, Zertifikatsprüfung, Unterbrecher, ein Platz, Protokoll (AK-01, AK-04, AK-30, AK-37, AK-40, AK-42, BF-149). */
final class UmamiForwarderTest extends TestCase
{
    /** Steht nur hier im Test; eine echte Adresse gehört in kein Repository. */
    private const string UPSTREAM = 'https://203.0.113.77:8443';
    private const string BESUCHER_IP = '198.51.100.23';

    /** @var list<array{string, array<mixed>}> */
    private array $protokoll = [];

    private function protokollierer(): AbstractLogger
    {
        return new class($this->protokoll) extends AbstractLogger {
            /** @param list<array{string, array<mixed>}> $protokoll */
            public function __construct(private array &$protokoll)
            {
            }

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->protokoll[] = [(string) $message, $context];
            }
        };
    }

    private function weiterleitung(MockHttpClient $client, ?ArrayAdapter $cache = null, string $upstream = self::UPSTREAM, ?LockFactory $sperren = null): UmamiForwarder
    {
        return new UmamiForwarder($client, $cache ?? new ArrayAdapter(), $this->protokollierer(), $sperren ?? new LockFactory(new InMemoryStore()), $upstream);
    }

    /** @return array{type: string, payload: array<string, mixed>} */
    private static function aufruf(): array
    {
        return ['type' => 'event', 'payload' => ['website' => 'w', 'hostname' => 'endlech.lu', 'url' => '/de/restaurants']];
    }

    public function testSendetGenauDieErlaubtenKopfzeilenUndDenRumpf(): void
    {
        $gesendet = [];
        $client = new MockHttpClient(static function (string $methode, string $url, array $optionen) use (&$gesendet): MockResponse {
            $gesendet = ['methode' => $methode, 'url' => $url, 'optionen' => $optionen];

            return new MockResponse('{"cache":"abc.def"}', ['http_code' => 200]);
        });

        $ergebnis = $this->weiterleitung($client)->forward(self::aufruf(), self::BESUCHER_IP, 'Mozilla/5.0', 'tok.en');

        self::assertSame('POST', $gesendet['methode']);
        self::assertSame(self::UPSTREAM.'/api/send', $gesendet['url']);
        // AK-04, AK-40 · Die Besucheradresse steht im Zählaufruf selbst (Entscheidung 18).
        $erwartet = self::aufruf();
        $erwartet['payload']['ip'] = self::BESUCHER_IP;
        self::assertSame($erwartet, json_decode($gesendet['optionen']['body'], true));

        $namen = array_map(
            static fn (string $zeile): string => strtolower(explode(':', $zeile, 2)[0]),
            $gesendet['optionen']['headers'],
        );
        sort($namen);
        // `accept` und `content-length` ergänzt der HTTP-Client selbst; alles andere muss von hier kommen.
        self::assertSame(['accept', 'content-length', 'content-type', 'user-agent', 'x-umami-cache'], $namen);
        self::assertStringNotContainsString(self::BESUCHER_IP, implode("\n", $gesendet['optionen']['headers']), 'Die Adresse geht nicht als Kopfzeile.');

        self::assertSame(UmamiForwarder::TIMEOUT, (int) $gesendet['optionen']['timeout']);
        self::assertSame(UmamiForwarder::MAX_DURATION, (int) $gesendet['optionen']['max_duration']);
        // Entscheidung 5 · Gewöhnliche Zertifikatsprüfung: nichts abgeschaltet, keine Schlüsselbindung.
        self::assertNotFalse($gesendet['optionen']['verify_peer'] ?? true);
        self::assertNotFalse($gesendet['optionen']['verify_host'] ?? true);
        self::assertEmpty($gesendet['optionen']['peer_fingerprint'] ?? null);

        self::assertSame(200, $ergebnis->status);
        self::assertSame('{"cache":"abc.def"}', $ergebnis->body);
    }

    /**
     * AK-04 · Die Weiterleitung übernimmt nichts aus der eingehenden Anfrage außer den übergebenen
     * Werten — eine unterschobene Kopfzeile kann gar nicht ankommen, weil es keinen Weg für sie gibt.
     * Geprüft wird das Ergebnis: kein Cookie, keine Sprache, keine Weiterleitungs- oder Orts-Kopfzeile.
     */
    public function testKeineKopfzeileAusDerAnfrageUndKeineUngueltigenWerte(): void
    {
        $gesendet = [];
        $rumpf = [];
        $client = new MockHttpClient(static function (string $m, string $u, array $optionen) use (&$gesendet, &$rumpf): MockResponse {
            $gesendet = $optionen['headers'];
            $rumpf = json_decode($optionen['body'], true);

            return new MockResponse('{}');
        });

        $this->weiterleitung($client)->forward(self::aufruf(), 'keine-ip, 1.2.3.4', null, "tok\nX-Evil: 1");

        $alles = strtolower(implode("\n", $gesendet));
        foreach (['cookie', 'accept-language', 'x-forwarded-for', 'cf-', 'x-evil', 'x-endlech-client-ip', 'x-umami-cache'] as $verboten) {
            self::assertStringNotContainsString($verboten, $alles);
        }
        // Keine gültige Adresse → kein Feld; Umami bekäme sonst einen Wert, aus dem es Land und Sitzung raten müsste.
        self::assertArrayNotHasKey('ip', $rumpf['payload']);
    }

    /** AK-37 · Nach einem Fehlschlag 60 s lang keine Weiterleitung — und danach wieder. */
    public function testUnterbrecherGreiftNachFehlschlagUndLoestSich(): void
    {
        $aufrufe = 0;
        $client = new MockHttpClient(static function () use (&$aufrufe): MockResponse {
            ++$aufrufe;

            return 1 === $aufrufe
                ? new MockResponse('', ['error' => 'Couldn\'t connect to server '.self::UPSTREAM])
                : new MockResponse('{}');
        });
        $cache = new ArrayAdapter();
        $weiterleitung = $this->weiterleitung($client, $cache);

        self::assertSame(202, $weiterleitung->forward(self::aufruf(), null, null, null)->status);
        self::assertSame(202, $weiterleitung->forward(self::aufruf(), null, null, null)->status);
        self::assertSame(1, $aufrufe, 'Während des Unterbrechers darf nichts gesendet werden.');

        $cache->clear();
        self::assertSame(200, $weiterleitung->forward(self::aufruf(), null, null, null)->status);
        self::assertSame(2, $aufrufe);
    }

    /**
     * BF-149 · Ist der Platz belegt — ein anderer Zählaufruf wartet gerade auf Umami —, wird nichts
     * gesendet, und gewartet wird nur kurz. Vorher wartete jede gleichzeitige Anfrage selbst bis zum
     * Zeitlimit: sechs Zählaufrufe je 2,1–3,7 s, die Restaurantliste daneben 1,8 s.
     */
    public function testBelegterPlatzSendetNichtUndWartetNurKurz(): void
    {
        $aufrufe = 0;
        $client = new MockHttpClient(static function () use (&$aufrufe): MockResponse {
            ++$aufrufe;

            return new MockResponse('{}');
        });
        $sperren = new LockFactory(new InMemoryStore());
        $haenger = $sperren->createLock('umami-weiterleitung');
        self::assertTrue($haenger->acquire(), 'Vorbedingung: Der hängende Aufruf hält den Platz.');

        $start = microtime(true);
        $ergebnis = $this->weiterleitung($client, sperren: $sperren)->forward(self::aufruf(), null, null, null);
        $dauer = microtime(true) - $start;

        self::assertSame(202, $ergebnis->status);
        self::assertSame(0, $aufrufe);
        self::assertGreaterThanOrEqual(UmamiForwarder::PLATZ_WARTEN_MS / 1000, $dauer, 'Ein kurzer Aufruf davor bekommt seine Chance.');
        self::assertLessThan(UmamiForwarder::TIMEOUT / 2, $dauer, 'Gewartet wird auf den Platz, nicht auf Umami.');

        $haenger->release();
        self::assertSame(200, $this->weiterleitung($client, sperren: $sperren)->forward(self::aufruf(), null, null, null)->status);
        self::assertSame(1, $aufrufe, 'Ist der Platz frei, wird wieder gesendet.');
    }

    /**
     * BF-149 · Der Platz wird auch nach einem Fehlschlag wieder frei — sonst zählte nach dem Unterbrecher nichts mehr.
     *
     * ⚠ Gegenprobe ohne `release()` bleibt grün: Die Sperre gibt sich beim Verlassen der Methode selbst
     * frei (`autoRelease`). Geprüft ist die Eigenschaft, nicht die Zeile.
     */
    public function testPlatzWirdNachFehlschlagFrei(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['error' => 'Timeout was reached']));
        $sperren = new LockFactory(new InMemoryStore());

        $this->weiterleitung($client, sperren: $sperren)->forward(self::aufruf(), null, null, null);

        self::assertTrue($sperren->createLock('umami-weiterleitung')->acquire());
    }

    /**
     * BF-149 · Wer auf den Platz gewartet hat, während der Aufruf davor scheiterte, sendet nicht noch
     * einmal in denselben Ausfall. Nachgestellt mit einer Sperre, die beim Belegen den Unterbrecher setzt —
     * genau der Stand, den ein gerade gescheiterter Vorgänger hinterlässt.
     */
    public function testNachGescheitertemVorgaengerWirdNichtGesendet(): void
    {
        $aufrufe = 0;
        $client = new MockHttpClient(static function () use (&$aufrufe): MockResponse {
            ++$aufrufe;

            return new MockResponse('{}');
        });
        $cache = new ArrayAdapter();
        $sperren = new LockFactory(new class($cache) extends InMemoryStore {
            public function __construct(private readonly ArrayAdapter $cache)
            {
            }

            public function save(Key $key): void
            {
                parent::save($key);
                $this->cache->save($this->cache->getItem('umami_unterbrecher')->set(true));
            }
        });

        self::assertSame(202, $this->weiterleitung($client, $cache, sperren: $sperren)->forward(self::aufruf(), null, null, null)->status);
        self::assertSame(0, $aufrufe);
    }

    /**
     * BF-152 · Ein Sperrspeicher, der scheitert statt „belegt" zu melden, wird wie ein Ausfall behandelt: 202, nur die
     * Ausnahmeklasse im Protokoll, und der Unterbrecher verhindert, dass jeder weitere Aufruf dieselbe Warnung erzeugt.
     * Vorher kam die `LockAcquiringException` als 500er beim Browser an.
     */
    public function testDefekteSperreWirdWieEinAusfallBehandelt(): void
    {
        $aufrufe = 0;
        $client = new MockHttpClient(static function () use (&$aufrufe): MockResponse {
            ++$aufrufe;

            return new MockResponse('{}');
        });
        $belegversuche = 0;
        $defekt = new class($belegversuche) extends InMemoryStore {
            public function __construct(private int &$belegversuche)
            {
            }

            public function save(Key $key): void
            {
                ++$this->belegversuche;
                throw new LockStorageException('fopen('.sys_get_temp_dir().'/sf.umami-weiterleitung.lock): Permission denied, Ziel 203.0.113.77');
            }
        };
        $weiterleitung = $this->weiterleitung($client, sperren: new LockFactory($defekt));

        self::assertSame(202, $weiterleitung->forward(self::aufruf(), self::BESUCHER_IP, null, null)->status);
        self::assertSame(202, $weiterleitung->forward(self::aufruf(), self::BESUCHER_IP, null, null)->status);

        self::assertSame(0, $aufrufe);
        self::assertSame(1, $belegversuche, 'Nach dem ersten Fehlschlag greift der Unterbrecher, bevor die Sperre erneut versucht wird.');
        $text = print_r($this->protokoll, true);
        self::assertStringContainsString(LockAcquiringException::class, (string) $text);
        self::assertStringNotContainsString('203.0.113.77', (string) $text);
        self::assertStringNotContainsString(self::BESUCHER_IP, (string) $text);
    }

    /**
     * BF-152 · Scheitert das Freigeben, geht die Antwort trotzdem durch — auch über den Destruktor der Sperre hinweg.
     *
     * ⚠ Gegenprobe beim Bau: Mit automatischer Freigabe (`createLock(…, true)`) wird dieser Lauf rot, weil der
     * Destruktor beim Verlassen von `forward()` erneut freigibt und die Ausnahme außerhalb jedes `catch` herauskommt.
     */
    public function testFehlerBeimFreigebenBrichtNichtsAb(): void
    {
        $client = new MockHttpClient(new MockResponse('{"cache":"t"}'));
        $klemmt = new class extends InMemoryStore {
            public function delete(Key $key): void
            {
                throw new LockStorageException('flock: unlock failed');
            }
        };

        $ergebnis = $this->weiterleitung($client, sperren: new LockFactory($klemmt))->forward(self::aufruf(), null, null, null);
        gc_collect_cycles();

        self::assertSame(200, $ergebnis->status);
        self::assertSame('{"cache":"t"}', $ergebnis->body);
        self::assertStringContainsString('nicht freigegeben', (string) print_r($this->protokoll, true));
    }

    public function testServerfehlerSetztDenUnterbrecher(): void
    {
        $aufrufe = 0;
        $client = new MockHttpClient(static function () use (&$aufrufe): MockResponse {
            ++$aufrufe;

            return new MockResponse('kaputt', ['http_code' => 503]);
        });
        $weiterleitung = $this->weiterleitung($client);

        $weiterleitung->forward(self::aufruf(), null, null, null);
        $weiterleitung->forward(self::aufruf(), null, null, null);

        self::assertSame(1, $aufrufe);
    }

    /**
     * AK-30 · Das Protokoll enthält weder die Adresse des Zähl-Eingangs noch die Besucher-IP.
     *
     * ⚠ Gegenprobe beim Bau gefahren: mit `$fehler->getMessage()` statt `$fehler::class` im Kontext
     * wird dieser Lauf rot — die Transport-Ausnahme trägt die Adresse im Text.
     */
    public function testProtokollVerraetWederZielNochBesucher(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => throw new TransportException('Failed to connect to '.self::UPSTREAM.' from '.self::BESUCHER_IP));

        $this->weiterleitung($client)->forward(self::aufruf(), self::BESUCHER_IP, null, null);

        self::assertNotSame([], $this->protokoll, 'Vorbedingung: Der Fehlschlag wird protokolliert.');
        $text = print_r($this->protokoll, true);
        self::assertStringNotContainsString('203.0.113.77', (string) $text);
        self::assertStringNotContainsString(self::BESUCHER_IP, (string) $text);
        self::assertStringContainsString(TransportException::class, (string) $text);
    }

    public function testOhneZielWirdNichtsGesendet(): void
    {
        $aufrufe = 0;
        $client = new MockHttpClient(static function () use (&$aufrufe): MockResponse {
            ++$aufrufe;

            return new MockResponse('{}');
        });

        self::assertSame(202, $this->weiterleitung($client, null, '')->forward(self::aufruf(), self::BESUCHER_IP, null, null)->status);
        self::assertSame(0, $aufrufe);
    }

    /** AK-40 · Auch eine IPv6-Adresse geht als `ip` mit — Mobilfunk liefert sie regelmäßig. */
    public function testIpv6AdresseGehtMit(): void
    {
        $rumpf = [];
        $client = new MockHttpClient(static function (string $m, string $u, array $optionen) use (&$rumpf): MockResponse {
            $rumpf = json_decode($optionen['body'], true);

            return new MockResponse('{}');
        });

        $this->weiterleitung($client)->forward(self::aufruf(), '2001:db8::7', null, null);

        self::assertSame('2001:db8::7', $rumpf['payload']['ip']);
    }

    public function testUngueltigeAntwortWirdNichtDurchgereicht(): void
    {
        $client = new MockHttpClient(new MockResponse('<html>Anmeldung</html>', ['http_code' => 200]));

        self::assertSame('{}', $this->weiterleitung($client)->forward(self::aufruf(), null, null, null)->body);
    }

    /**
     * AK-42 · Der Dienst `app.usage.umami_client` ist ein eigener Client ohne Autokonfiguration — nur so
     * bekommt er keinen Logger, und die Umami-Domain landet nie über den Kanal `http_client` im Protokoll.
     */
    public function testClientDienstIstCurlOhneAutokonfiguration(): void
    {
        $dienste = Yaml::parseFile(__DIR__.'/../../../config/services.yaml')['services'];

        self::assertSame(CurlHttpClient::class, $dienste['app.usage.umami_client']['class']);
        self::assertFalse($dienste['app.usage.umami_client']['autoconfigure']);
    }

    /**
     * BF-194 · Die Begründung für `autoconfigure: false` steht unmittelbar über dem Dienst. Der Sponsorenblock
     * (Feature 15) war dazwischen gerutscht: Der Kommentar lief ohne Leerzeile in „# Sponsoren …“ über, der Dienst
     * stand ohne Kopf — wer ihn anfasst, sähe nicht, dass die Einstellung die Adresse des Überwachungs-VPS schützt.
     */
    public function testBegruendungStehtUnmittelbarUeberDemDienst(): void
    {
        $zeilen = file(__DIR__.'/../../../config/services.yaml', \FILE_IGNORE_NEW_LINES) ?: [];
        $dienst = array_search('    app.usage.umami_client:', $zeilen, true);
        self::assertIsInt($dienst, 'Dienst nicht gefunden.');

        $kopf = [];
        for ($i = $dienst - 1; $i >= 0 && str_starts_with(ltrim($zeilen[$i]), '#'); --$i) {
            array_unshift($kopf, $zeilen[$i]);
        }
        $kopf = implode("\n", $kopf);

        self::assertStringContainsString('`autoconfigure: false` ist der Punkt', $kopf);
        self::assertStringStartsWith('    # Eigener HTTP-Client für die Weiterleitung an Umami', $kopf, 'Der Kopf beginnt nicht mit der Überschrift des Dienstes.');
        self::assertStringNotContainsString('Sponsor', $kopf);
    }
}

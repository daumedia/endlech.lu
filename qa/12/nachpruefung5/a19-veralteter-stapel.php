<?php
// BF-242 und BF-243 mit ZWEI echten Prozessen: Der Abgleich läuft hier (CLI, echter MarketingSyncService, echte
// Datenbank), Brevo ist ein Nachbau im Prozess. Während der Nachbau „antwortet", schickt ein zweiter Prozess — der
// laufende Webserver :8099 — das Abbestellen bzw. Wieder-Abonnieren über das echte Profilformular.
// Aufruf: DATABASE_URL=…3311/endlech php a19-veralteter-stapel.php
require __DIR__.'/treiber.php';

use App\Entity\MarketingContact;
use App\Marketing\BrevoContactClient;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use Psr\Log\NullLogger;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

(new Dotenv())->bootEnv(__DIR__.'/../../../.env');
$kernel = new App\Kernel('dev', false);
$kernel->boot();
$doctrine = $kernel->getContainer()->get('doctrine');

$brevo = [];   // ext_id => ['email', 'blacklisted']
$aufrufe = [];

function lauf(array &$brevo, array &$aufrufe, $doctrine, ?callable $bei = null): void
{
    $em = $doctrine->getManager();
    $em->clear();
    $handler = function (string $method, string $url, array $options) use (&$brevo, &$aufrufe, $bei): MockResponse {
        $rumpf = json_decode((string) ($options['body'] ?? '{}'), true) ?: [];
        preg_match('#/contacts/(\d+)#', $url, $t);
        $id = $t[1] ?? (string) ($rumpf['ext_id'] ?? '');
        $aufrufe[] = [$method, $id, $rumpf];
        if (null !== $bei && null !== ($antwort = $bei($method, $id, $rumpf))) {
            return $antwort;
        }
        if ('POST' === $method) {
            $brevo[$id] = ['email' => $rumpf['email'] ?? null, 'blacklisted' => $rumpf['emailBlacklisted'] ?? false, 'listen' => $rumpf['listIds'] ?? [], 'status' => $rumpf['attributes']['FUNNEL_STATUS'] ?? null];
            return new MockResponse('{"id":1}', ['http_code' => 201]);
        }
        if (!isset($brevo[$id])) {
            return new MockResponse('', ['http_code' => 404]);
        }
        if (array_key_exists('emailBlacklisted', $rumpf)) {
            $brevo[$id]['blacklisted'] = (bool) $rumpf['emailBlacklisted'];
        }
        if (isset($rumpf['attributes']['FUNNEL_STATUS'])) {
            $brevo[$id]['status'] = $rumpf['attributes']['FUNNEL_STATUS'];
        }
        if (isset($rumpf['email'])) {
            $brevo[$id]['email'] = $rumpf['email'];
        }
        return new MockResponse('', ['http_code' => 204]);
    };
    (new MarketingSyncService($em->getRepository(MarketingContact::class), new MarketingPayloadMapper('7'),
        new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'qa12-attrappe', '7'), $em, new NullLogger(), 500, 0))->run();
}

function schalter(Geraet $g): string
{
    $g->get('/de/profile');
    $g->absenden('form[action$="/profile/newsletter"]');
    $g->folgen();
    $f = $g->c->filter('[role=alert]');
    return $f->count() ? trim($f->first()->text()) : '–';
}

$s = date('His');
$pw = 'Sicher-Passwort-2026!';


lauf($brevo, $aufrufe, $doctrine);   // Altlasten abarbeiten
// ---------------- BF-242 ----------------------------------------------------------------------------------------
$a = "stapela6-$s@example.org";
$b = "stapelb6-$s@example.org";
foreach ([$a, $b] as $e) {
    registriere('Stapel Vierte', $e);
    (new Geraet())->get(bestaetigungslink($e));
    $GLOBALS['g_'.$e] = new Geraet();
    $GLOBALS['g_'.$e]->anmelden($e, $pw);
    schalter($GLOBALS['g_'.$e]);
    sleep(1);
}
$ia = (string) kontakt($a)['id'];
$ib = (string) kontakt($b)['id'];
aus('BF-242 zwei frische Abos im selben Lauf: '.zeige(kontakt($a)).' · '.zeige(kontakt($b)));
$getan = false;
$vorher = count($aufrufe);
lauf($brevo, $aufrufe, $doctrine, function (string $m, string $id) use ($ia, $b, &$getan): ?MockResponse {
    if ($id === $ia && !$getan) {
        $getan = true;
        aus("   (während des $m für Zeile A) Konto B bestellt im Profil ab: ".schalter($GLOBALS['g_'.$b]).' · Zeile B jetzt '.zeige(kontakt($b)));
    }
    return null;
});
foreach (array_slice($aufrufe, $vorher) as [$m, $id, $r]) {
    aus('   Aufruf '.$m.' Zeile '.($id === $ia ? 'A' : ($id === $ib ? 'B' : $id)).' '.json_encode(array_intersect_key($r, array_flip(['listIds', 'emailBlacklisted']))));
}
aus('BF-242 nach dem Lauf: Brevo B '.json_encode($brevo[$ib] ?? null).' · Zeile B '.zeige(kontakt($b)));
lauf($brevo, $aufrufe, $doctrine);
aus('BF-242 nächster Lauf (≤ 5 Minuten später): Brevo B '.json_encode($brevo[$ib] ?? null).' · Zeile B '.zeige(kontakt($b)));

// ---------------- BF-243 ----------------------------------------------------------------------------------------
$p = "status6-$s@example.org";
$w = new Geraet('http://127.0.0.1:8097', ['HTTP_X_FORWARDED_FOR' => '10.35.'.random_int(0, 250).'.7']);
$w->get('/de/partner');
$w->absenden('form[name="partner_waitlist"]', ['partner_waitlist[restaurantName]' => 'Haus Status', 'partner_waitlist[contactName]' => 'Stella Status', 'partner_waitlist[email]' => $p, 'partner_waitlist[locality]' => 'Esch', 'partner_waitlist[consent]' => true, 'partner_waitlist[marketingConsent]' => true]);
$ein = zeile('SELECT id, confirmation_token t FROM partner_waitlist_entry WHERE email = ?', [$p]);
(new Geraet())->get('/de/partner/confirmation/'.$ein['t']);
$adm = new Geraet();
$adm->anmelden('admin@endlech.lu', 'admin123');
$ip = (string) kontakt($p)['id'];
$getan = false;
lauf($brevo, $aufrufe, $doctrine, function (string $m, string $id) use ($ip, $ein, $adm, &$getan): ?MockResponse {
    if ($id === $ip && 'POST' === $m && !$getan) {
        $getan = true;
        $adm->get('/de/admin/warteliste/partner/'.$ein['id']);
        $adm->absenden('form[action$="/status"]', ['status' => 'converted']);
        aus("   (während des $m) Verwaltung setzt „converted“: {$adm->status()} · ".zeige(zeile('SELECT funnel_status, sync_state FROM marketing_contact WHERE id = ?', [$ip])));
    }
    return null;
});
aus('BF-243 nach dem Lauf: '.zeige(zeile('SELECT funnel_status, sync_state FROM marketing_contact WHERE id = ?', [$ip])).' · Brevo '.json_encode($brevo[$ip] ?? null));
lauf($brevo, $aufrufe, $doctrine);
aus('BF-243 nächster Lauf: Brevo '.json_encode($brevo[$ip] ?? null));

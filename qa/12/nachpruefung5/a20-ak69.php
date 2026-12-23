<?php
// AK-69 / BF-169 am laufenden Server: Wechsel auf eine Adresse, die selbst abgemeldet ist.
require __DIR__.'/treiber.php';
$s = date('His'); $pw = 'Sicher-Passwort-2026!';
function abo(Geraet $g): string { $g->get('/de/profile'); return preg_match('/(Nicht abonniert|Abonniert seit [\d.]+)/', $g->text('main'), $m) ? $m[1] : '?'; }
function schalten(Geraet $g): void { $g->get('/de/profile'); $g->absenden('form[action$="/profile/newsletter"]'); $g->folgen(); }
function neuesKonto(string $e, string $pw): Geraet { registriere('Ada Vierte', $e); (new Geraet())->get(bestaetigungslink($e)); $g = new Geraet(); $g->anmelden($e, $pw); return $g; }
function wechsel(Geraet $g, string $alt, string $neu, string $pw): Geraet {
    $g->get('/de/profile'); $g->absenden('form[action$="/profile/edit"]', ['profile[email]' => $neu]);
    $t = zeile('SELECT pending_email_token t FROM `user` WHERE email = ?', [$alt])['t'];
    $l = new Geraet(); $l->get('/de/verify/email-change/'.$t);
    aus("   Bestätigungslink: {$l->status()} → {$l->ziel()}");
    $n = new Geraet(); $n->anmelden($neu, $pw); return $n;
}
function warteliste(string $e): void {
    $w = new Geraet('http://127.0.0.1:8097', ['HTTP_X_FORWARDED_FOR' => '10.36.'.random_int(0, 250).'.'.random_int(1, 250)]);
    $w->get('/de/app'); $w->absenden('form[name="app_waitlist"]', ['app_waitlist[email]' => $e, 'app_waitlist[platform]' => 'ios', 'app_waitlist[consent]' => true, 'app_waitlist[marketingConsent]' => true]);
    (new Geraet())->get('/de/app/confirmation/'.zeile('SELECT confirmation_token t FROM app_waitlist_entry WHERE email = ?', [$e])['t']);
    sql('UPDATE marketing_contact SET sync_state="synced", synced_at=NOW() WHERE email = ?', [$e]);
}
function abmelden(string $e): void {
    $w = new Geraet('http://127.0.0.1:8097');
    $w->b->request('POST', 'http://127.0.0.1:8097/marketing/brevo/webhook', [], [], ['HTTP_AUTHORIZATION' => 'Bearer qa12-dritte-pruefung-webhook', 'CONTENT_TYPE' => 'application/json'], json_encode(['email' => $e, 'event' => 'unsubscribed']));
    aus("   Webhook unsubscribed für $e: {$w->status()} · ".zeige(kontakt($e)));
}
foreach (['1 · Abmeldung jünger als Einwilligung' => 'juenger', '2 · Konto ohne eigene Zeile' => 'ohnezeile', '3 · Einwilligung jünger als Abmeldung' => 'aelter', '4 · Zieladresse nicht abgemeldet (BF-169)' => 'offen'] as $titel => $fall) {
    aus("--- Fall $titel");
    $alt = "ada6-$fall-$s@example.org"; $neu = "ziel6-$fall-$s@example.org";
    warteliste($neu);
    if ('aelter' === $fall) { abmelden($neu); sleep(1); }
    $g = neuesKonto($alt, $pw);
    schalten($g);
    if ('ohnezeile' === $fall) { sql('DELETE FROM marketing_contact WHERE email = ?', [$alt]); }
    else { sql('UPDATE marketing_contact SET sync_state="synced", synced_at=NOW() WHERE email = ?', [$alt]); }
    aus('   Profil vorher: '.abo($g));
    if (in_array($fall, ['juenger', 'ohnezeile'], true)) { sleep(1); abmelden($neu); }
    $n = wechsel($g, $alt, $neu, $pw);
    aus('   Profil nach dem Wechsel: '.abo($n).' · Konto-Einwilligung '.(konto($neu)['marketing_consent_at'] ?? 'NULL'));
    aus('   Zeile neu: '.zeige(kontakt($neu)));
    aus('   Zeile alt: '.zeige(kontakt($alt)));
    if (in_array($fall, ['juenger', 'ohnezeile'], true)) {
        schalten($n);
        aus('   ein Klick auf den Schalter → '.abo($n).' · '.zeige(kontakt($neu)));
    }
}

<?php
// OF-08/OF-09 über den laufenden Server: Konto mit nie bestätigter, fremder Adresse → Export und Löschung. Gegenprobe mit bestätigtem Konto.
// Dazu: unbestätigtes Konto betätigt den Newsletter-Schalter unter fremder Adresse (Muster BF-155), und die Lage nach einem Adresswechsel.
require __DIR__.'/treiber.php';
$pw = 'Sicher-Passwort-2026!';
$s = date('His');
$export = static function (Geraet $g): string { $g->get('/de/profile/daten'); $j = json_decode($g->html(), true); return "{$g->status()} appWaitlist ".json_encode($j['appWaitlist'] ?? null).' · irgendwo „android“: '.(str_contains($g->html(), 'android') ? 'ja' : 'nein'); };
$vormerkung = static fn (string $e) => zeige(zeile('SELECT id, platform, self_confirmed_at, marketing_consent_at FROM app_waitlist_entry WHERE email = ?', [$e]));
$vormerken = static function (string $e) {
    $w = new Geraet('http://127.0.0.1:8097', ['HTTP_X_FORWARDED_FOR' => '10.35.'.random_int(0, 250).'.'.random_int(1, 250)]);
    $w->get('/de/app');
    $w->absenden('form[name="app_waitlist"]', ['app_waitlist[email]' => $e, 'app_waitlist[platform]' => 'android', 'app_waitlist[consent]' => true, 'app_waitlist[marketingConsent]' => true]);
    (new Geraet())->get('/de/app/confirmation/'.zeile('SELECT confirmation_token t FROM app_waitlist_entry WHERE email = ?', [$e])['t']);
};
$loeschen = static function (Geraet $g) use ($pw): string { $g->get('/de/profile'); $g->absenden('form[action$="/profile/loeschen"]', ['password' => $pw]); return "{$g->status()} → {$g->ziel()}"; };

foreach (['unbestätigt', 'bestätigt'] as $lage) {
    $e = ('bestätigt' === $lage ? 'echt' : 'inhaber')."7-$s@example.org";
    $vormerken($e);
    sql('UPDATE marketing_contact SET sync_state = "synced", synced_at = NOW() WHERE email = ?', [$e]);
    aus("[$lage] Vormerkung ".$vormerkung($e).' · Kontakt '.zeige(kontakt($e)));
    registriere('Fritz Fremd', $e);
    if ('bestätigt' === $lage) { (new Geraet())->get(bestaetigungslink($e)); }
    $g = new Geraet();
    $g->anmelden($e, $pw);
    aus("[$lage] is_verified ".konto($e)['is_verified'].' · Export '.$export($g));
    if ('unbestätigt' === $lage) {
        foreach (['subscribe', 'unsubscribe'] as $_) { $g->get('/de/profile'); $g->absenden('form[action$="/profile/newsletter"]'); aus("[$lage] Schalter $_: {$g->status()} · Kontakt des Inhabers ".zeige(kontakt($e))); }
    }
    aus("[$lage] löschen: ".$loeschen($g).' · Konto '.zeige(konto($e)));
    aus("[$lage] danach Vormerkung ".$vormerkung($e).' · Kontakt '.zeige(kontakt($e)));
}
// Export-Abfrage ist kein Orakel: Datei eines unbestätigten Kontos mit und ohne fremde Vormerkung hat dieselbe Form
$r = [];
foreach (['mit', 'ohne'] as $n) {
    $e = "orakel$n-$s@example.org";
    if ('mit' === $n) { $vormerken($e); }
    registriere('Otto Orakel', $e);
    $g = new Geraet(); $g->anmelden($e, $pw); $g->get('/de/profile/daten');
    $r[$n] = preg_replace(['/orakel(mit|ohne)/', '/\d{4}-\d\d-\d\dT[\d:+]+/'], ['X', 'T'], $g->html());
}
aus('Export mit = ohne fremde Vormerkung (Adresse und Zeiten ersetzt): '.($r['mit'] === $r['ohne'] ? 'zeichengleich' : 'VERSCHIEDEN'));
// Lage nach bestätigtem Adresswechsel eines nie bestätigten Kontos
$alt = "wechsel7-$s@example.org"; $neu = "eigen7-$s@example.org";
$vormerken($neu);
registriere('Wanda Wechsel', $alt);
$g = new Geraet(); $g->anmelden($alt, $pw); $g->get('/de/profile'); $g->absenden('form[action$="/profile/edit"]', ['profile[email]' => $neu]);
(new Geraet())->get('/de/verify/email-change/'.zeile('SELECT pending_email_token t FROM `user` WHERE email = ?', [$alt])['t']);
$g = new Geraet(); $g->anmelden($neu, $pw);
aus('nach Adresswechsel: is_verified '.konto($neu)['is_verified'].' · eigene Vormerkung '.$vormerkung($neu).' · Export '.$export($g));
// Ein zweites Konto derselben Art wird gelöscht (H-24)
$alt2 = "wechsel8-$s@example.org"; $neu2 = "eigen8-$s@example.org";
$vormerken($neu2); registriere('Willi Wechsel', $alt2);
$h = new Geraet(); $h->anmelden($alt2, $pw); $h->get('/de/profile'); $h->absenden('form[action$="/profile/edit"]', ['profile[email]' => $neu2]);
(new Geraet())->get('/de/verify/email-change/'.zeile('SELECT pending_email_token t FROM `user` WHERE email = ?', [$alt2])['t']);
$h = new Geraet(); $h->anmelden($neu2, $pw);
aus('dasselbe, dann löschen: '.$loeschen($h).' · Konto '.zeige(konto($neu2)).' · eigene Vormerkung '.$vormerkung($neu2));
$alterLink = zeile('SELECT verification_token t FROM `user` WHERE email = ?', [$neu])['t'];
aus('Bestätigungslink der ALTEN Adresse steht noch am Konto: '.($alterLink ? 'ja' : 'nein'));
if ($alterLink) { $x = new Geraet(); $x->get('/de/verify/'.$alterLink); aus("  alter Link: {$x->status()} → {$x->ziel()} · is_verified ".konto($neu)['is_verified']); }

<?php
// QA 12, achte Nachprüfung — Randlagen im gewöhnlichen EINZELBETRIEB: kein 503, kein 500, kein mehrfaches Anlaufen, richtiges Ergebnis.
// Ein neuer Anlauf in `withdraw()` wartet 50 ms; deshalb steht die Dauer daneben. Aufruf: php w02… <Basis>   DB: endlech_test_b8, nur Zeilen qa8e…
$basis = $argv[1]; $pre = 'qa8e'.substr($basis, -4);
$db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=endlech_test_b8;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$raeumen = static function () use ($db, $pre): void { foreach (['marketing_contact', 'partner_waitlist_entry', 'organisation_waitlist_entry', 'app_waitlist_entry', 'user'] as $t) { $db->exec("DELETE FROM `$t` WHERE email LIKE '$pre%'"); } };
$raeumen();
$ein = static function (string $t, array $w) use ($db): void { $db->prepare("INSERT INTO `$t` (".implode(',', array_keys($w)).') VALUES ('.implode(',', array_fill(0, count($w), '?')).')')->execute(array_values($w)); };
$t = static fn (string $v): string => $GLOBALS['db']->query("SELECT NOW() $v")->fetchColumn();
$tok = static fn (): string => bin2hex(random_bytes(32));
$eintrag = static function (string $e, bool $ok = true, string $art = 'partner') use ($ein, $t, $tok): string {
    $k = $tok(); $h = $t('- INTERVAL 1 HOUR');
    $w = ['email' => $e, 'status' => $ok ? 'confirmed' : 'pending', 'confirmation_token' => $k, 'confirmed_at' => $ok ? $h : null, 'self_confirmed_at' => $ok ? $h : null, 'consent_at' => $h, 'marketing_consent_at' => $h, 'locale' => 'de', 'created_at' => $h, 'updated_at' => $h];
    $w += match ($art) { 'partner' => ['restaurant_name' => 'Qa', 'contact_name' => 'Qa', 'locality' => 'Esch'], 'app' => ['platform' => 'ios'], 'organisation' => ['type' => 'company', 'organisation_name' => 'Qa', 'contact_name' => 'Qa', 'sponsorship_interests' => '[]', 'collaboration_interests' => '[]'] };
    $ein("{$art}_waitlist_entry", $w);

    return $k;
};
$konto = static function (string $e, ?string $neu, bool $abo, bool $ok = true) use ($ein, $t, $tok): string {
    $k = $tok(); $ein('user', ['email' => $e, 'roles' => '[]', 'password' => 'x', 'name' => 'Qa', 'is_verified' => (int) $ok, 'created_at' => $t(''), 'pending_email' => $neu, 'pending_email_token' => $k, 'pending_email_token_expires_at' => $t('+ INTERVAL 1 DAY'), 'marketing_consent_at' => $abo ? $t('- INTERVAL 1 HOUR') : null, 'onboarding_due' => 0]);

    return $k;
};
$zeile = static function (string $e, string $o = 'account', bool $zu = false) use ($ein, $t): void { $ein('marketing_contact', ['email' => $e, 'locale' => 'de', 'origin' => $o, 'consent_at' => $t('- INTERVAL 1 HOUR'), 'revoked_at' => $zu ? $t('- INTERVAL 10 MINUTE') : null, 'sync_state' => 'synced', 'synced_at' => $t('- INTERVAL 5 MINUTE'), 'attempts' => 0, 'created_at' => $t(''), 'updated_at' => $t('')]); };
$ruf = static function (string $pfad, ?string $json = null) use ($basis): string {
    $h = curl_init($basis.$pfad); $k = ["Referer: $basis/de/", 'X-Forwarded-For: 10.9.'.random_int(1, 250).'.'.random_int(1, 250)];
    if (null !== $json) { $k[] = 'Content-Type: application/json'; $k[] = 'Authorization: Bearer qa8geheim'; curl_setopt($h, CURLOPT_POSTFIELDS, $json); }
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $k, CURLOPT_TIMEOUT => 70]); curl_exec($h);

    return curl_getinfo($h, CURLINFO_RESPONSE_CODE).' '.preg_replace('#^https?://[^/]+#', '', (string) curl_getinfo($h, CURLINFO_REDIRECT_URL)).' '.round(curl_getinfo($h, CURLINFO_TOTAL_TIME) * 1000).' ms';
};
$sicht = static function (string $wie) use ($db): string {
    $s = [];
    foreach (['user' => "CONCAT(IF(pending_email_token IS NULL,'','offen '),'abo=',marketing_consent_at IS NOT NULL)", 'partner_waitlist_entry' => 'status', 'organisation_waitlist_entry' => 'status', 'app_waitlist_entry' => 'status', 'marketing_contact' => "CONCAT(sync_state,'/',origin,IF(revoked_at >= consent_at,'/zu',''))"] as $t => $a) {
        foreach ($db->query("SELECT email, $a a, COUNT(*) n FROM `$t` WHERE email LIKE '$wie%' GROUP BY email, a ORDER BY email")->fetchAll(PDO::FETCH_NUM) as [$e, $x, $n]) { $s[] = explode('_', $t)[0].' '.substr($e, strlen($wie), 40)." $x".($n > 1 ? " ×$n" : ''); }
    }

    return implode(' · ', $s) ?: 'nichts';
};
$n = 0; $fall = static function (string $was, callable $f) use (&$n, $pre, $sicht): void { ++$n; $p = $pre.'f'.$n.'-'; $r = $f($p); echo "$n · $was\n     ".implode(' | ', (array) $r)."\n     ".$sicht($p)."\n"; };

$ruf('/de/partner'); // warm
$fall('Konto mit Großbuchstaben wechselt', function ($p) use ($konto, $zeile, $ruf) { $k = $konto(ucfirst($p).'Alt@Example.org', ucfirst($p).'Neu@Example.org', true); $zeile($p.'alt@example.org'); return $ruf("/de/verify/email-change/$k"); });
$fall('neue Adresse = alte bis auf Groß-/Kleinschreibung', function ($p) use ($konto, $zeile, $ruf) { $k = $konto($p.'alt@example.org', ucfirst($p).'ALT@example.org', true); $zeile($p.'alt@example.org'); return $ruf("/de/verify/email-change/$k"); });
$fall('Konto ohne Einwilligung und ohne Zeile, neue Adresse unbekannt', function ($p) use ($konto, $ruf) { return $ruf('/de/verify/email-change/'.$konto($p.'alt@example.org', $p.'neu@example.org', false)); });
$fall('neue Adresse gehört drei Einträgen samt Zeile', function ($p) use ($konto, $zeile, $eintrag, $ruf) { $k = $konto($p.'alt@example.org', $p.'neu@example.org', true); $zeile($p.'alt@example.org'); foreach (['partner', 'organisation', 'app'] as $a) { $eintrag($p.'neu@example.org', true, $a); } $zeile($p.'neu@example.org', 'partner'); return $ruf("/de/verify/email-change/$k"); });
$fall('40 Einträge an jeder der beiden Adressen', function ($p) use ($konto, $zeile, $eintrag, $ruf) { $k = $konto($p.'alt@example.org', $p.'neu@example.org', true); for ($i = 0; $i < 40; ++$i) { $eintrag($p.'alt@example.org'); $eintrag($p.'neu@example.org'); } $zeile($p.'alt@example.org', 'partner'); $zeile($p.'neu@example.org', 'partner'); return $ruf("/de/verify/email-change/$k"); });
$fall('unbestätigtes Konto verlässt die Adresse eines Fremden (BF-244)', function ($p) use ($konto, $zeile, $eintrag, $ruf) { $k = $konto($p.'alt@example.org', $p.'neu@example.org', true, false); $eintrag($p.'alt@example.org'); $zeile($p.'alt@example.org', 'partner'); return $ruf("/de/verify/email-change/$k"); });
$fall('unbestätigtes Konto wechselt auf eine Adresse mit fremdem Eintrag (BF-155)', function ($p) use ($konto, $zeile, $eintrag, $ruf) { $k = $konto($p.'alt@example.org', $p.'neu@example.org', true, false); $eintrag($p.'neu@example.org'); $zeile($p.'neu@example.org', 'partner'); return $ruf("/de/verify/email-change/$k"); });
$fall('Umlaut und Pluszeichen im lokalen Teil', function ($p) use ($konto, $zeile, $ruf) { $k = $konto($p.'müller+a@example.org', $p.'möller+b@example.org', true); $zeile($p.'müller+a@example.org'); return $ruf("/de/verify/email-change/$k"); });
$fall('neue Adresse 180 Zeichen', function ($p) use ($konto, $zeile, $ruf) { $k = $konto($p.'alt@example.org', $p.str_repeat('n', 60 - strlen($p)).'@'.str_repeat('a', 57).'.'.str_repeat('b', 57).'.lu', true); $zeile($p.'alt@example.org'); return $ruf("/de/verify/email-change/$k"); });
$fall('zweimal derselbe Wechsel-Link', function ($p) use ($konto, $zeile, $ruf) { $k = $konto($p.'alt@example.org', $p.'neu@example.org', true); $zeile($p.'alt@example.org'); return [$ruf("/de/verify/email-change/$k"), $ruf("/de/verify/email-change/$k")]; });
foreach (['partner' => 'partner', 'organisation' => 'organisationen', 'app' => 'app'] as $a => $weg) {
    $fall("Widerruf $a, Zeile da, danach derselbe Link noch einmal", function ($p) use ($a, $weg, $zeile, $eintrag, $ruf) { $k = $eintrag($p.'x@example.org', true, $a); $zeile($p.'x@example.org', $a === 'organisation' ? 'company' : $a); return [$ruf("/de/$weg/abmelden/$k"), $ruf("/de/$weg/abmelden/$k")]; });
}
$fall('Widerruf eines von drei Einträgen derselben Adresse', function ($p) use ($zeile, $eintrag, $ruf) { $k = $eintrag($p.'x@example.org'); $eintrag($p.'x@example.org'); $eintrag($p.'x@example.org', true, 'organisation'); $zeile($p.'x@example.org', 'partner'); return $ruf("/de/partner/abmelden/$k"); });
$fall('Widerruf, Eintrag in Großschreibung gespeichert, Konto unbestätigt mit Häkchen', function ($p) use ($konto, $zeile, $eintrag, $ruf) { $k = $eintrag(strtoupper($p).'X@EXAMPLE.ORG'); $konto($p.'x@example.org', null, true, false); $zeile($p.'x@example.org', 'partner'); return $ruf("/de/partner/abmelden/$k"); });
$fall('Webhook: unbekannte Adresse, Leerzeichen, Großschreibung', function ($p) use ($konto, $zeile, $ruf) { $konto($p.'x@example.org', null, true); $zeile($p.'x@example.org'); $j = static fn ($e) => json_encode(['email' => $e, 'event' => 'unsubscribed']); return [$ruf('/marketing/brevo/webhook', $j('niemand@example.org')), $ruf('/marketing/brevo/webhook', $j('  '.strtoupper($p).'X@EXAMPLE.ORG '))]; });
// Unter der neuen Adresse entsteht im selben Augenblick ein Konto (eindeutiger Index): belegt statt 500, danach „vergeben".
$fall('neue Adresse wird gleichzeitig von einem anderen Konto belegt', function ($p) use ($konto, $ruf, $basis, $ein, $t) {
    $k = $konto($p.'alt@example.org', $p.'neu@example.org', false);
    $db2 = new PDO('mysql:host=127.0.0.1;port=3306;dbname=endlech_test_b8;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); $db2->beginTransaction();
    $db2->prepare("INSERT INTO `user` (email,roles,password,name,is_verified,created_at,onboarding_due) VALUES (?,'[]','x','Fremd',1,NOW(),0)")->execute([$p.'neu@example.org']);
    $h = curl_init("$basis/de/verify/email-change/$k"); curl_setopt($h, CURLOPT_RETURNTRANSFER, true); $m = curl_multi_init(); curl_multi_add_handle($m, $h);
    $s = microtime(true); do { curl_multi_exec($m, $l); usleep(1000); } while (microtime(true) - $s < 0.7); $db2->commit(); do { curl_multi_exec($m, $l); usleep(1000); } while ($l);

    return ['gleichzeitig '.curl_getinfo($h, CURLINFO_RESPONSE_CODE), 'zweiter Klick '.$ruf("/de/verify/email-change/$k")];
});
$raeumen();

<?php
// QA 12, siebte Nachprüfung — BF-252 und BF-254 ohne Wettlauf, über die Oberfläche. php a28 <Basis>
require __DIR__.'/treiber.php';
$b = $argv[1]; $db = pdo(); $s = date('His').random_int(10, 99); $pw = 'Sicher-Passwort-2026!';
$rel = static fn (string $l): string => (string) preg_replace('#^https?://[^/]+#', '', $l);
$partner = static function (string $e) use ($db): string { $t = bin2hex(random_bytes(32)); $db->prepare("INSERT INTO partner_waitlist_entry (restaurant_name,contact_name,email,locality,status,confirmation_token,confirmed_at,self_confirmed_at,consent_at,marketing_consent_at,locale,created_at,updated_at) VALUES ('Haus Qa','Kontakt Qa',?,'Esch','confirmed',?,NOW(),NOW(),NOW()-INTERVAL 4 HOUR,NOW()-INTERVAL 4 HOUR,'de',NOW(),NOW())")->execute([$e, $t]); return $t; };
$zeile = static function (string $e, ?string $zu) use ($db): void { $db->prepare("INSERT INTO marketing_contact (email,locale,origin,funnel_status,organisation_name,contact_name,consent_at,revoked_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES (?,'de','partner','confirmed','Haus Qa','Kontakt Qa',NOW()-INTERVAL 4 HOUR,".($zu ?? 'NULL').",'synced',NOW()-INTERVAL 1 HOUR,0,NOW(),NOW())")->execute([$e]); };
$k = static function (string $e): string { $z = kontakt($e); if (!$z) { return 'keine Zeile'; } $x = zeile('SELECT organisation_name o FROM marketing_contact WHERE email=?', [$e]); return $z['sync_state'].'/'.$z['origin'].'/'.($x['o'] ?? '–').($z['revoked_at'] ? '/gesperrt' : ''); };
// BF-254: Konto ohne Einwilligung, Eintrag mit; Adresswechsel, danach Widerruf an der alten Adresse
foreach ([false, true] as $abo) {
    $alt = "alt$s".(int) $abo.'@example.org'; $neu = "neu$s".(int) $abo.'@example.org';
    registriere('Qa Wechsel', $alt); (new Geraet())->get(bestaetigungslink($alt)); $t = $partner($alt); $zeile($alt, null);
    if ($abo) { $db->prepare('UPDATE `user` SET marketing_consent_at=NOW() WHERE email=?')->execute([$alt]); }
    $g = new Geraet($b); $g->anmelden($alt, $pw)->folgen(); $g->get('/de/profile'); $g->absenden('form[action$="/profile/edit"]', ['profile[email]' => $neu]);
    $w = zeile('SELECT pending_email_token t FROM `user` WHERE email=?', [$alt])['t'];
    (new Geraet($b))->get("/de/verify/email-change/$w");
    aus('BF-254 '.($abo ? 'beide eingewilligt' : 'nur der Eintrag').': nach dem Wechsel alt '.$k($alt).' · neu '.$k($neu));
    $r = (new Geraet($b))->get("/de/partner/abmelden/$t"); aus("   Widerruf an der alten Adresse {$r->status()}: alt ".$k($alt).' · neu '.$k($neu));
}
// BF-252: unbestätigtes Konto mit Häkchen, Adresse danach gesperrt; Widerruf der Warteliste, dann Bestätigung vor dem Lauf
$e = "leer$s@example.org"; registriere('Qa Leer', $e); $db->prepare('UPDATE `user` SET marketing_consent_at=NOW()-INTERVAL 3 HOUR WHERE email=?')->execute([$e]);
$t = $partner($e); $zeile($e, 'NOW()-INTERVAL 2 HOUR');
(new Geraet($b))->get("/de/partner/abmelden/$t"); aus('BF-252 nach dem Widerruf: '.$k($e));
(new Geraet($b))->get($rel(bestaetigungslink($e))); aus('   nach der Bestätigung: '.$k($e));
$g = new Geraet($b); $g->anmelden($e, $pw)->folgen(); $g->get('/de/profile'); preg_match('/Nicht abonniert|Abonniert seit/', $g->text(), $m); aus('   Profil: '.($m[0] ?? '?'));

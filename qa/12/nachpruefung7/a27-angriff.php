<?php
// QA 12, siebte Nachprüfung — Angriffsdurchlauf. Basis Prod-Modus :8093 (Proxy vertraut) und Dev :8097 (Webhook-Geheimnis).
require __DIR__.'/treiber.php';
$P = 'http://127.0.0.1:8093'; $D = 'http://127.0.0.1:8097';
$roh = static function (string $url, string $m = 'GET', ?string $body = null, array $kopf = [], string $jar = ''): array {
    $h = curl_init($url); curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_CUSTOMREQUEST => $m, CURLOPT_HTTPHEADER => $kopf] + ('' !== $jar ? [CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar] : []));
    if (null !== $body) { curl_setopt($h, CURLOPT_POSTFIELDS, $body); }
    $r = (string) curl_exec($h); preg_match('/^location:\s*(\S+)/mi', $r, $l);
    return [curl_getinfo($h, CURLINFO_RESPONSE_CODE), $l[1] ?? '', $r];
};
$db = pdo();
$s = date('His');
$db->prepare("INSERT INTO partner_waitlist_entry (restaurant_name,contact_name,email,locality,status,confirmation_token,confirmed_at,self_confirmed_at,consent_at,marketing_consent_at,locale,created_at,updated_at) VALUES ('Geheimhaus','Gina Geheimname',?,'Esch','confirmed',?,NOW(),NOW(),NOW(),NOW(),'de',NOW(),NOW())")->execute(["angriff-$s@example.org", $tok = bin2hex(random_bytes(32))]); $id = (int) $db->lastInsertId();
$db->prepare("INSERT INTO marketing_contact (email,locale,origin,funnel_status,consent_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES (?,'de','partner','confirmed',NOW(),'synced',NOW(),0,NOW(),NOW())")->execute(["angriff-$s@example.org"]);
$kontakt = static fn () => kontakt("angriff-$s@example.org")['sync_state'].'/'.(kontakt("angriff-$s@example.org")['revoked_at'] ? 'gesperrt' : 'offen');
foreach ([['GET', '/de/admin/warteliste'], ['GET', "/de/admin/warteliste/partner/$id"], ['POST', "/de/admin/warteliste/partner/$id/status"], ['POST', '/de/profile/newsletter'], ['POST', '/de/profile/loeschen'], ['GET', '/de/einfuehrung/newsletter'], ['GET', '/de/profile/daten']] as [$m, $p]) { [$c, $l, $r] = $roh($P.$p, $m, 'POST' === $m ? 'status=converted&action=subscribe' : null); aus("Gast $m ".str_replace((string) $id, '{id}', $p)." → $c $l".(str_contains($r, 'Geheimname') ? ' VERRÄT DATEN' : '')); }
$g = new Geraet($P); $g->anmelden('user@endlech.lu', 'user123');
foreach (["/de/admin/warteliste", "/de/admin/warteliste/partner/$id"] as $p) { $g->get($p); aus('Nutzer GET '.str_replace((string) $id, '{id}', $p)." → {$g->status()}"); }
aus('Eintrag nach den Versuchen: '.zeige(zeile('SELECT status FROM partner_waitlist_entry WHERE id=?', [$id])).' · Kontakt '.$kontakt());
$hook = static fn (string $ev, ?string $auth) => $roh($D.'/marketing/brevo/webhook', 'POST', json_encode(['event' => $ev, 'email' => "angriff-$s@example.org"]), array_merge(['Content-Type: application/json'], null === $auth ? [] : ["Authorization: Bearer $auth"]));
foreach ([null, '', 'falsch', 'qa12-dritte-pruefung-webhoo'] as $a) { aus('Webhook '.json_encode($a).' → '.$hook('unsubscribed', $a)[0].' · Kontakt '.$kontakt()); }
foreach (['{', '[]', '"x"', '{"event":["unsubscribed"],"email":["a"]}', '{"event":"unsubscribed"}', '{"event":"unsubscribed","email":"'.str_repeat('a', 5000).'@x.lu"}'] as $b) { aus('Webhook Rumpf '.substr($b, 0, 45).' → '.$roh($D.'/marketing/brevo/webhook', 'POST', $b, ['Content-Type: application/json', 'Authorization: Bearer qa12-dritte-pruefung-webhook'])[0]); }
foreach (['0', str_repeat('f', 64), "'%20OR%201=1--", str_repeat('a', 5000), '..%2f..%2f'] as $t) { aus('Token '.substr($t, 0, 16).' · abmelden '.$roh("$P/de/partner/abmelden/$t")[0].' · confirmation '.$roh("$P/de/partner/confirmation/$t")[0].' · email-change '.$roh("$P/de/verify/email-change/$t")[0].' · verify '.$roh("$P/de/verify/$t")[0]); }
aus('HEAD auf Abmeldelink (Mail-Scanner) → '.(static function () use ($P, $tok) { $h = curl_init("$P/de/partner/abmelden/$tok"); curl_setopt_array($h, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true]); curl_exec($h); return curl_getinfo($h, CURLINFO_RESPONSE_CODE); })().' · Kontakt '.$kontakt());
aus('Wirklicher Widerruf → '.$roh("$P/de/partner/abmelden/$tok")[0].' · Kontakt '.$kontakt());
aus('Zweiter Klick → '.$roh("$P/de/partner/abmelden/$tok")[0]);

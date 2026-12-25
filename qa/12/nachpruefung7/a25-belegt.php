<?php
// QA 12, siebte Nachprüfung — eine andere Verbindung hält Zeilen dauerhaft (Prod-Modus, Port 8095/8093). Was sieht der Mensch, was bleibt stehen?
require __DIR__.'/treiber.php';
$basis = $argv[1];
$pdo = static fn () => new PDO('mysql:host=127.0.0.1;port=3311;dbname=endlech;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db = $pdo(); $halter = $pdo();
$db->exec('SET GLOBAL innodb_lock_wait_timeout = 4'); // Produktion: 50 s; hier kürzer, damit der Lauf endet
$ruf = static function (string $pfad) use ($basis): array {
    $h = curl_init($basis.$pfad); curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true]);
    $t = microtime(true); $r = (string) curl_exec($h);
    preg_match('/^Retry-After:.*$/mi', $r, $m); preg_match('#<h1[^>]*>(.*?)</h1>#s', $r, $h1);
    return [curl_getinfo($h, CURLINFO_RESPONSE_CODE), round(microtime(true) - $t, 1).' s', trim($m[0] ?? 'kein Retry-After'), trim(strip_tags($h1[1] ?? '–')), preg_match('/SQLSTATE|Doctrine|Stack/i', $r) ? 'VERRÄT INTERNES' : 'nichts Internes'];
};
$s = date('His');
$eintrag = static function (string $e, bool $bestaetigt) use ($db): array {
    $t = bin2hex(random_bytes(32));
    $db->prepare("INSERT INTO partner_waitlist_entry (restaurant_name,contact_name,email,locality,status,confirmation_token,confirmed_at,self_confirmed_at,consent_at,marketing_consent_at,locale,created_at,updated_at) VALUES ('Qa','Qa',?,'Esch',?,?,".($bestaetigt ? 'NOW(),NOW()' : 'NULL,NULL').",NOW(),NOW(),'de',NOW(),NOW())")->execute([$e, $bestaetigt ? 'confirmed' : 'pending', $t]);
    $id = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO marketing_contact (email,locale,origin,consent_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES (?,'de','partner',NOW(),'synced',NOW(),0,NOW(),NOW())")->execute([$e]);
    return [$id, $t];
};
$halten = static function (string $e) use ($halter): void { $halter->beginTransaction(); $q = $halter->prepare('SELECT id FROM marketing_contact WHERE email = ? FOR UPDATE'); $q->execute([$e]); $q->fetchAll(); };
$stand = static function (string $e) use ($db): string { $q = $db->prepare('SELECT (SELECT status FROM partner_waitlist_entry WHERE email = ?), (SELECT sync_state FROM marketing_contact WHERE email = ?)'); $q->execute([$e, $e]); return json_encode($q->fetch(PDO::FETCH_NUM)); };

foreach ([['abmelden', true], ['confirmation', false]] as [$weg, $best]) {
    $e = "belegt-$weg-$s@example.org"; [, $t] = $eintrag($e, $best);
    $halten($e); echo "$weg, Auftragsbuch belegt: ", implode(' · ', $ruf("/de/partner/$weg/$t")), ' · Stand ', $stand($e), "\n"; $halter->rollBack();
    echo "$weg, danach noch einmal: ", implode(' · ', $ruf("/de/partner/$weg/$t")), ' · Stand ', $stand($e), "\n";
}
// Kontobestätigung: darf am Auftragsbuch nicht scheitern
$e = "belegt-konto-$s@example.org"; registriere('Belegt Konto', $e);
$db->prepare('UPDATE `user` SET marketing_consent_at = NOW() WHERE email = ?')->execute([$e]);
$db->prepare("INSERT INTO marketing_contact (email,locale,origin,consent_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES (?,'de','partner',NOW(),'removal_pending',NOW(),0,NOW(),NOW())")->execute([$e]);
$link = preg_replace('#^https?://[^/]+#', '', bestaetigungslink($e));
$halten($e); echo 'Kontobestätigung, Auftragsbuch belegt: ', implode(' · ', $ruf($link)), "\n"; $halter->rollBack();
echo '   Konto ', zeige(konto($e)), "\n   Kontakt ", zeige(kontakt($e)), "\n";
$db->exec('SET GLOBAL innodb_lock_wait_timeout = 50');

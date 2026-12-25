<?php
// QA 12, achte Nachprüfung — BF-255 und Umgebung: echte gleichzeitige Anfragen über HTTP, zufällige Ausgangslagen.
// Maßstab: Das Ergebnis zweier gleichzeitiger Vorgänge muss dem einer der beiden Reihenfolgen NACHEINANDER gleichen.
// Dazu zwei harte Zusagen: nie eine eintragbare Zeile ohne gültige Quelle (Leck), nie eine gültige Quelle ohne Kontakt (Verlust).
// Mit QA8_GEDRAENGE=<n> laufen neben dem Wechsel n weitere Vorgänge zugleich; geprüft werden dann nur die beiden harten Zusagen.
// Aufruf: php w01… <Basis> <Startwert> <Lagen> <Wiederholungen je Lage> [Vorgang1,Vorgang2,…]     DB: endlech_test_b8, nur Zeilen qa8s…
[$_, $basis, $saat, $lagen, $wdh] = $argv;
$nur = isset($argv[5]) ? explode(',', $argv[5]) : ['RB', 'RA', 'HB', 'HA', 'DB', 'CB', 'U', 'L', 'S', 'W2'];
$pre = 'qa8s'.substr($basis, -4).'n'.$saat.'x';
$db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=endlech_test_b8;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$tabellen = ['marketing_contact', 'partner_waitlist_entry', 'app_waitlist_entry', 'user'];
$raeumen = static function () use ($db, $tabellen, $pre): void { foreach ($tabellen as $t) { $db->exec("DELETE FROM `$t` WHERE email LIKE '$pre%'"); } };
$raeumen();
$hash = password_hash('Qa8-Passwort!', PASSWORD_BCRYPT, ['cost' => 4]);
$c = static function (string $pfad, ?array $post = null, ?string $jar = null, ?string $json = null) use ($basis) {
    $h = curl_init($basis.$pfad);
    $kopf = ["Origin: $basis", "Referer: $basis/de/", 'X-Forwarded-For: 10.'.random_int(1, 250).'.'.random_int(1, 250).'.'.random_int(1, 250)];
    if (null !== $json) { $kopf[] = 'Content-Type: application/json'; $kopf[] = 'Authorization: Bearer qa8geheim'; curl_setopt($h, CURLOPT_POSTFIELDS, $json); }
    if (null !== $post) { curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($post)); }
    if (null !== $jar) { curl_setopt_array($h, [CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]); }
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $kopf, CURLOPT_TIMEOUT => 70]);

    return $h;
};
$hole = static function ($h): array { $r = curl_exec($h); return [curl_getinfo($h, CURLINFO_RESPONSE_CODE), (string) $r]; };
$anmelden = static function (array $z, string $email) use ($c, $hole): array {
    $z['jar'] = tempnam(sys_get_temp_dir(), 'qa8');
    $hole($c('/de/login', null, $z['jar']));
    [$k] = $hole($c('/de/login', ['_username' => $email, '_password' => 'Qa8-Passwort!', '_csrf_token' => 'csrf-token'], $z['jar']));
    [$k2, $s] = $hole($c('/de/profile', null, $z['jar']));
    if (200 !== $k2 || !preg_match('#/profile/newsletter".*?name="_token" value="([^"]+)"#s', $s, $t1) || !preg_match('#/profile/loeschen".*?name="_token" value="([^"]+)"#s', $s, $t2)) { throw new RuntimeException("Anmeldung $k / Profil $k2"); }
    $z['tn'] = $t1[1]; $z['tl'] = $t2[1];

    return $z;
};
$nr = 0;
$aufbau = static function (array $l, array $ops) use ($db, &$nr, $pre, $hash, $anmelden): array {
    ++$nr; $A = "$pre$nr-alt@example.org"; $B = "$pre$nr-neu@example.org"; $C = "$pre$nr-dritt@example.org";
    $anzeige = static fn (string $e): string => $l['gross'] ? ucfirst(str_replace('example', 'Example', $e)) : $e;
    $t = static fn (): string => bin2hex(random_bytes(32));
    $z = ['A' => $A, 'B' => $B, 'C' => $C, 'RA' => $t(), 'RB' => $t(), 'CB' => $t(), 'W' => $t(), 'W2' => $t()];
    $p = $db->prepare("INSERT INTO partner_waitlist_entry (restaurant_name,contact_name,email,locality,status,confirmation_token,confirmed_at,self_confirmed_at,consent_at,marketing_consent_at,locale,created_at,updated_at) VALUES ('Qa','Qa',?,'Esch',?,?,?,?,NOW()-INTERVAL 1 HOUR,NOW()-INTERVAL 1 HOUR,'de',NOW()-INTERVAL 1 HOUR,NOW())");
    $jetzt = $db->query('SELECT NOW()')->fetchColumn();
    if ($l['eintragA']) { $p->execute([$A, 'confirmed', $z['RA'], $jetzt, $jetzt]); }
    for ($i = 0; $i < $l['eintraegeB']; ++$i) { $p->execute([$B, 'confirmed', 0 === $i ? $z['RB'] : $t(), $jetzt, $jetzt]); }
    if (in_array('CB', $ops, true)) { $p->execute([$B, 'pending', $z['CB'], null, null]); }
    $u = $db->prepare("INSERT INTO `user` (email,roles,password,name,is_verified,created_at,pending_email,pending_email_token,pending_email_token_expires_at,marketing_consent_at,onboarding_due) VALUES (?,'[]',?,'Qa',?,NOW(),?,?,NOW()+INTERVAL 1 DAY,".($l['abo'] ? 'NOW()-INTERVAL 1 HOUR' : 'NULL').',0)');
    $u->execute([$anzeige($A), $hash, (int) $l['bestaetigt'], $anzeige($B), $z['W']]);
    if (in_array('W2', $ops, true)) { $u->execute([$C, $hash, 1, $A, $z['W2']]); $db->exec("UPDATE `user` SET marketing_consent_at = NOW() - INTERVAL 1 HOUR WHERE email = '$C'"); }
    $m = static function (string $e, string $o, string $s, bool $zu) use ($db): void {
        $db->prepare("INSERT INTO marketing_contact (email,locale,origin,funnel_status,consent_at,revoked_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES (?,'de',?,?,NOW()-INTERVAL 1 HOUR,".($zu ? 'NOW()-INTERVAL 10 MINUTE' : 'NULL').",?,NOW()-INTERVAL 5 MINUTE,0,NOW(),NOW())")->execute([$e, $o, 'partner' === $o ? 'confirmed' : null, $s]);
    };
    // Zeile unter A nur, wenn eine gültige Quelle sie trägt oder sie gesperrt ist; ebenso unter B.
    if ('zu' === $l['zeileA'] || ('da' === $l['zeileA'] && ($l['eintragA'] || ($l['abo'] && $l['bestaetigt'])))) { $m($A, $l['eintragA'] ? 'partner' : 'account', 'synced', 'zu' === $l['zeileA']); }
    if ('zu' === $l['zeileB'] || ('da' === $l['zeileB'] && $l['eintraegeB'] > 0)) { $m($B, 'partner', 'synced', 'zu' === $l['zeileB']); }
    if (in_array('W2', $ops, true)) { $m($C, 'account', 'synced', false); }
    if (array_intersect($ops, ['U', 'S', 'L'])) {
        $z = $anmelden($z, $A);
    }

    return $z;
};
$anfrage = static fn (string $op, array $z) => match ($op) {
    'W' => $c('/de/verify/email-change/'.$z['W']), 'W2' => $c('/de/verify/email-change/'.$z['W2']),
    'RA' => $c('/de/partner/abmelden/'.$z['RA']), 'RB' => $c('/de/partner/abmelden/'.$z['RB']), 'CB' => $c('/de/partner/confirmation/'.$z['CB']),
    'HA' => $c('/marketing/brevo/webhook', null, null, json_encode(['email' => $z['A'], 'event' => 'unsubscribed'])),
    'HB' => $c('/marketing/brevo/webhook', null, null, json_encode(['email' => strtoupper($z['B']), 'event' => 'unsubscribed'])),
    'DB' => $c('/marketing/brevo/webhook', null, null, json_encode(['email' => $z['B'], 'event' => 'contactDeleted'])),
    'U' => $c('/de/profile/newsletter', ['_token' => $z['tn'], 'action' => 'unsubscribe'], $z['jar']),
    'S' => $c('/de/profile/newsletter', ['_token' => $z['tn'], 'action' => 'subscribe'], $z['jar']),
    'L' => $c('/de/profile/loeschen', ['_token' => $z['tl'], 'password' => 'Qa8-Passwort!'], $z['jar']),
};
$zustand = static function (array $z, array $ohneZeile = []) use ($db): array {
    $s = []; $q = [$z['A'], $z['B'], $z['C']]; $f = '(?,?,?)';
    $name = static fn (string $e): string => array_search(strtolower($e), $z, true);
    $alle = static function (string $sql) use ($db, $q): array { $st = $db->prepare($sql); $st->execute($q); return $st->fetchAll(PDO::FETCH_ASSOC); };
    $konten = $alle("SELECT email, is_verified v, marketing_consent_at c, pending_email IS NOT NULL p FROM `user` WHERE email IN $f ORDER BY id");
    $eintraege = $alle("SELECT email, status, self_confirmed_at IS NOT NULL v, marketing_consent_at c FROM partner_waitlist_entry WHERE email IN $f ORDER BY id");
    $zeilen = $alle("SELECT email, sync_state, origin, funnel_status, consent_at c, revoked_at r FROM marketing_contact WHERE email IN $f ORDER BY email");
    $kontakt = []; foreach ($zeilen as $m) { $kontakt[strtolower($m['email'])] = $m; }
    $leck = $verlust = 0; $gueltig = [];
    foreach ([...$konten, ...$eintraege] as $k) {
        $e = strtolower($k['email']);
        if (!$k['v'] || null === $k['c']) { continue; }
        $m = $kontakt[$e] ?? null;
        if (null !== $m && null !== $m['r'] && $k['c'] <= $m['r']) { continue; }
        $gueltig[$e] = true;
        if ((null === $m && !in_array($e, $ohneZeile, true)) || (null !== $m && 'removal_pending' === $m['sync_state']) || (null !== $m && null !== $m['r'] && $m['c'] <= $m['r'])) { $verlust = 1; }
    }
    foreach ($kontakt as $e => $m) { if ('removal_pending' !== $m['sync_state'] && (null === $m['r'] || $m['c'] > $m['r']) && !isset($gueltig[$e])) { $leck = 1; } }
    foreach ($konten as $k) { $s[] = 'Konto '.$name($k['email']).($k['p'] ? '(offen)' : '').'/abo='.(int) (null !== $k['c']); }
    foreach ($eintraege as $k) { $s[] = 'Eintrag '.$name($k['email'])."/$k[status]/abo=".(int) (null !== $k['c']); }
    foreach ($zeilen as $m) { $s[] = 'Zeile '.$name($m['email'])."/$m[sync_state]/$m[origin]/$m[funnel_status]".(null !== $m['r'] && $m['c'] <= $m['r'] ? '/zu' : ''); }

    return [implode(' · ', $s), $leck, $verlust];
};
// Adressen, deren Zeile schon in der Ausgangslage fehlte (nie importierter Bestand): dort ist ihr Fehlen kein Verlust.
$ohne = static fn (array $l, array $z): array => [...('fehlt' === $l['zeileA'] ? [$z['A'], $z['B']] : []), ...('fehlt' === $l['zeileB'] ? [$z['B']] : [])];
$zugleich = static function (array $hs, int $us): array {
    $m = curl_multi_init();
    foreach (array_values($hs) as $n => $h) {
        curl_multi_add_handle($m, $h); curl_multi_exec($m, $l);
        if ($n < count($hs) - 1) { $t = microtime(true); while ((microtime(true) - $t) * 1e6 < $us) { curl_multi_exec($m, $l); usleep(200); } }
    }
    do { curl_multi_exec($m, $l); curl_multi_select($m, 0.01); } while ($l);

    return array_map(static fn ($h) => curl_getinfo($h, CURLINFO_RESPONSE_CODE), $hs);
};
mt_srand((int) $saat);
$gedraenge = (int) getenv('QA8_GEDRAENGE');
$codes = []; $abw = []; $n = $lecks = $verluste = $einzeln = 0; $laengste = 0; $einzelcodes = []; $einzelLeck = [];
for ($i = 0; $i < $lagen; ++$i) {
    $l = ['abo' => mt_rand(0, 1), 'bestaetigt' => mt_rand(0, 4) > 0, 'gross' => 0 === mt_rand(0, 3), 'eintragA' => mt_rand(0, 1), 'eintraegeB' => [0, 1, 1, 2][mt_rand(0, 3)], 'zeileA' => ['da', 'da', 'zu', 'fehlt'][mt_rand(0, 3)], 'zeileB' => ['da', 'da', 'zu', 'fehlt'][mt_rand(0, 3)]];
    $anderer = $nur[$i % count($nur)];
    if ('RB' === $anderer) { $l['eintraegeB'] = max(1, $l['eintraegeB']); } if ('RA' === $anderer) { $l['eintragA'] = 1; }
    if ('U' === $anderer) { $l['abo'] = 1; } if ('S' === $anderer) { $l['abo'] = 0; }
    $ops = ['W', $anderer];
    if ($gedraenge) { $rest = $nur; shuffle($rest); $ops = ['W', ...array_slice($rest, 0, $gedraenge)]; $l['eintraegeB'] = max(1, $l['eintraegeB']); $l['eintragA'] = 1; $l['zeileA'] = 'fehlt' === $l['zeileA'] ? 'da' : $l['zeileA']; $anderer = implode('+', $ops); }
    $lage = $anderer.' '.json_encode($l);
    $erlaubt = [];
    foreach ($gedraenge ? [] : [$ops, array_reverse($ops)] as $folge) {
        $z = $aufbau($l, $ops);
        foreach ($folge as $op) { [$k] = $hole($anfrage($op, $z)); ++$einzeln; $einzelcodes["$op $k"] = ($einzelcodes["$op $k"] ?? 0) + 1; }
        [$s, $lk, $v] = $zustand($z, $ohne($l, $z)); $erlaubt[$s] = implode('→', $folge);
        if ($lk || $v) { $einzelLeck[] = ($lk ? 'LECK ' : 'VERLUST ').implode('→', $folge)." $lage => $s"; }
        if (isset($z['jar'])) { unlink($z['jar']); }
    }
    // Dritte erlaubte Reihenfolge: Die laufende Sitzung überlebt den Wechsel (der Server hatte das Konto schon geladen) und wirkt
    // dann wie eine neue Anmeldung unter der neuen Adresse.
    if (in_array($anderer, ['U', 'S', 'L'], true)) {
        $z = $aufbau($l, $ops); $hole($anfrage('W', $z)); unlink($z['jar']);
        $z = $anmelden($z, $z['B']); $hole($anfrage($anderer, $z)); $erlaubt[$zustand($z)[0]] = "W→Anmeldung→$anderer"; unlink($z['jar']);
    }
    for ($r = 0; $r < $wdh; ++$r) {
        $z = $aufbau($l, $ops); $folge = $r % 2 ? array_reverse($ops) : $ops; $hs = [];
        foreach ($folge as $op) { $hs[$op] = $anfrage($op, $z); }
        $t = microtime(true); $e = $zugleich($hs, random_int(0, 20000)); $laengste = max($laengste, microtime(true) - $t); ++$n;
        foreach ($e as $op => $k) { $codes["$op $k"] = ($codes["$op $k"] ?? 0) + 1; }
        // Wer 503 bekommt, klickt noch einmal: Danach muss es stimmen.
        foreach ($e as $op => $k) { if (503 === $k) { [$k2] = $hole($anfrage($op, $z)); $codes["$op 503, zweiter Klick $k2"] = ($codes["$op 503, zweiter Klick $k2"] ?? 0) + 1; } }
        [$s, $lk, $v] = $zustand($z, $ohne($l, $z)); $lecks += $lk; $verluste += $v;
        if ($gedraenge) { if ($lk || $v) { $x = ($lk ? 'LECK ' : 'VERLUST ')."$lage\n      ist:     $s"; $abw[$x] = ($abw[$x] ?? 0) + 1; } }
        elseif (!isset($erlaubt[$s])) { $x = "$lage\n      ist:     $s\n      erlaubt: ".implode("\n               ", array_keys($erlaubt)); $abw[$x] = ($abw[$x] ?? 0) + 1; }
        elseif ($lk || $v) { $x = ($lk ? 'LECK ' : 'VERLUST ')."(auch nacheinander) $lage\n      ist:     $s"; $abw[$x] = ($abw[$x] ?? 0) + 1; }
        if (isset($z['jar'])) { unlink($z['jar']); }
    }
}
ksort($codes); ksort($einzelcodes);
echo "== $basis · Startwert $saat · $lagen Lagen · $n gleichzeitige Paare · $einzeln Einzelvorgänge\nLeck: $lecks · Verlust: $verluste · Ergebnis in keiner Reihenfolge möglich: ".array_sum(array_filter($abw, static fn (string $x): bool => !str_contains($x, '(auch nacheinander)'), ARRAY_FILTER_USE_KEY)).' · längstes Paar '.round($laengste, 2)." s\n";
echo 'Antworten nacheinander: '.json_encode($einzelcodes)."\nAntworten gleichzeitig: ".json_encode($codes, JSON_UNESCAPED_UNICODE)."\n";
arsort($abw); $abw = array_slice($abw, 0, 8, true); foreach (array_slice(array_unique($einzelLeck), 0, 8) as $x) { echo "  nacheinander: $x\n"; } foreach ($abw as $x => $m) { echo "  $m × $x\n"; }
$raeumen();

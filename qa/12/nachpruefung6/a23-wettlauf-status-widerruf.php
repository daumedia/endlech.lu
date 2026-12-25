<?php
// QA 12, sechste Nachprüfung — BF-250 mit echten, gleichzeitigen Anfragen: Statuswechsel (Verwaltung) gegen Widerruf (Link).
// Aufruf: php a23-… <Basisadresse> <Runden> [import <Projektpfad>]   ·   DB: endlech_test_b8
[$_, $basis, $runden] = $argv;
$db = new PDO('mysql:host=127.0.0.1;dbname=endlech_test_b8;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$raeumen = static function () use ($db): void {
    $db->exec("DELETE FROM marketing_contact WHERE email LIKE 'qa23-%'");
    $db->exec("DELETE FROM partner_waitlist_entry WHERE email LIKE 'qa23-%'");
};
$raeumen();
$anlegen = static function (int $i, ?string $zustand) use ($db): array {
    $token = bin2hex(random_bytes(32));
    $db->prepare("INSERT INTO partner_waitlist_entry (restaurant_name,contact_name,email,locality,status,confirmation_token,confirmed_at,self_confirmed_at,consent_at,marketing_consent_at,locale,created_at,updated_at) VALUES ('Qa','Qa',?,'Esch','confirmed',?,NOW(),NOW(),NOW()-INTERVAL 1 DAY,NOW()-INTERVAL 1 DAY,'de',NOW(),NOW())")->execute(["qa23-$i@example.org", $token]);
    $id = (int) $db->lastInsertId();
    if (null !== $zustand) {
        $db->prepare("INSERT INTO marketing_contact (email,locale,origin,funnel_status,consent_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES (?,'de','partner','confirmed',NOW()-INTERVAL 1 DAY,?,NOW()-INTERVAL 1 HOUR,0,NOW(),NOW())")->execute(["qa23-$i@example.org", $zustand]);
    }

    return [$id, $token];
};
$jar = tempnam(sys_get_temp_dir(), 'qa23');
$c = static function (string $pfad, ?array $post = null, bool $mitSitzung = true) use ($basis, $jar) {
    $h = curl_init($basis.$pfad);
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ["Origin: $basis", "Referer: $basis/de/"]]);
    if ($mitSitzung) { curl_setopt_array($h, [CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]); }
    if (null !== $post) { curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($post)); }

    return $h;
};
$hole = static function ($h) { $r = curl_exec($h); $code = curl_getinfo($h, CURLINFO_RESPONSE_CODE); return [$code, (string) $r]; };
$zugleich = static function (array $hs, int $versatzUs): array {
    $m = curl_multi_init(); $codes = [];
    foreach ($hs as $n => $h) {
        curl_multi_add_handle($m, $h); curl_multi_exec($m, $l);
        if (0 === $n) { $t = microtime(true); while ((microtime(true) - $t) * 1e6 < $versatzUs) { curl_multi_exec($m, $l); usleep(200); } }
    }
    do { curl_multi_exec($m, $l); curl_multi_select($m, 0.01); } while ($l);
    foreach ($hs as $h) { $codes[] = curl_getinfo($h, CURLINFO_RESPONSE_CODE); }

    return $codes;
};

if ('import' === ($argv[3] ?? '')) {
    $e = [];
    for ($i = 0; $i < $runden; ++$i) { $e[$i] = $anlegen($i, $i % 3 ? 'synced' : null); }
    $p = proc_open(['php', '-d', 'variables_order=EGPCS', 'bin/console', 'app:marketing:import', '--commit', '--no-ansi'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $rohr, $argv[4], getenv());
    usleep(150000);
    $codes = [];
    foreach (array_chunk($e, 3) as $teil) { foreach ($zugleich(array_map(static fn ($x) => $c('/de/partner/abmelden/'.$x[1], null, false), $teil), 0) as $k) { $codes[$k] = ($codes[$k] ?? 0) + 1; } }
    $aus = stream_get_contents($rohr[1]); $rc = proc_close($p);
    echo 'Import rc ', $rc, ' · ', trim(preg_replace('/\s+/', ' ', substr($aus, -330))), "\n", 'Widerrufe ', json_encode($codes), "\n";
} else {
    [, $s] = $hole($c('/de/login'));
    preg_match('/name="_csrf_token"[^>]*value="([^"]*)"/', $s, $t);
    [$k] = $hole($c('/de/login', ['_username' => 'admin@endlech.lu', '_password' => 'admin123', '_csrf_token' => $t[1] ?? 'csrf-token']));
    echo "Anmeldung $k\n";
    $codes = [];
    for ($i = 0; $i < $runden; ++$i) {
        [$id, $token] = $anlegen($i, ['synced', 'pending', 'failed', null][$i % 4]);
        [$k, $s] = $hole($c("/de/admin/warteliste/partner/$id"));
        if (!preg_match('#action="[^"]*/status".*?name="_token" value="([^"]+)"#s', $s, $t)) { exit("kein Token ($k)\n"); }
        $a = $c("/de/admin/warteliste/partner/$id/status", ['_token' => $t[1], 'status' => 'contacted']);
        $b = $c("/de/partner/abmelden/$token", null, false);
        $wer = $i % 2 ? [$a, $b] : [$b, $a];
        $erg = $zugleich($wer, random_int(0, 25000));
        $x = $i % 2 ? "Status $erg[0] / Widerruf $erg[1]" : "Status $erg[1] / Widerruf $erg[0]";
        $codes[$x] = ($codes[$x] ?? 0) + 1;
    }
    ksort($codes); foreach ($codes as $x => $n) { echo "$n × $x\n"; }
}
echo 'Einträge übrig: ', $db->query("SELECT COUNT(*) FROM partner_waitlist_entry WHERE email LIKE 'qa23-%'")->fetchColumn(), "\n";
foreach ($db->query("SELECT sync_state, COUNT(*) n FROM marketing_contact WHERE email LIKE 'qa23-%' GROUP BY 1") as $r) { echo "Kontakte $r[0]: $r[1]\n"; }
$weg = $db->query("SELECT m.email FROM marketing_contact m WHERE m.email LIKE 'qa23-%' AND m.sync_state <> 'removal_pending' AND NOT EXISTS (SELECT 1 FROM partner_waitlist_entry p WHERE BINARY p.email = BINARY m.email)")->fetchAll(PDO::FETCH_COLUMN);
$arten = 'import' === ($argv[3] ?? '') ? ['ohne Zeile', 'mit Zeile', 'mit Zeile'] : ['synced', 'pending', 'failed', 'ohne Zeile'];
$je = [];
foreach ($weg as $email) { preg_match('/-(\d+)@/', $email, $t); $a = $arten[$t[1] % count($arten)]; $je[$a] = ($je[$a] ?? 0) + 1; }
echo 'VERLOREN (Eintrag weg, Kontakt nicht removal_pending), nach Zeile vorher: ', json_encode($je, JSON_UNESCAPED_UNICODE), "\n";
$raeumen(); unlink($jar);

<?php
// QA 12, siebte Nachprüfung — echte gleichzeitige Anfragen zu BF-251, BF-253, BF-254 und zum Verdacht an der neuen Adresse.
// Aufruf: php a24-… <Basisadresse> <Runden> <Fall>     DB: endlech (Wegwerf-Container)
[$_, $basis, $runden, $fall] = $argv;
$px = 'qa24'.substr($basis, -1).str_replace('wechsel-widerruf-', '', $fall);
$db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=endlech_test_b8;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$raeumen = static function () use ($db, $px): void {
    foreach (['marketing_contact', 'partner_waitlist_entry', 'user'] as $t) { $db->exec("DELETE FROM `$t` WHERE email LIKE '$px-%'"); }
};
$raeumen();
$partner = static function (string $email, bool $bestaetigt = true) use ($db): array {
    $token = bin2hex(random_bytes(32));
    $db->prepare("INSERT INTO partner_waitlist_entry (restaurant_name,contact_name,email,locality,status,confirmation_token,confirmed_at,self_confirmed_at,consent_at,marketing_consent_at,locale,created_at,updated_at) VALUES ('Qa','Qa',?,'Esch',?,?,".($bestaetigt ? 'NOW(),NOW()' : 'NULL,NULL').",NOW()-INTERVAL 1 HOUR,NOW()-INTERVAL 1 HOUR,'de',NOW(),NOW())")->execute([$email, $bestaetigt ? 'confirmed' : 'pending', $token]);

    return [(int) $db->lastInsertId(), $token];
};
$kontakt = static function (string $email, string $origin, string $zustand, bool $gesperrt = false) use ($db): void {
    $db->prepare("INSERT INTO marketing_contact (email,locale,origin,funnel_status,consent_at,revoked_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES (?,'de',?,'confirmed',NOW()-INTERVAL 1 HOUR,".($gesperrt ? 'NOW()-INTERVAL 10 MINUTE' : 'NULL').",?,NOW()-INTERVAL 5 MINUTE,0,NOW(),NOW())")->execute([$email, $origin, $zustand]);
};
$konto = static function (string $email, string $neu, bool $einwilligung) use ($db): string {
    $token = bin2hex(random_bytes(32));
    $db->prepare("INSERT INTO `user` (email,roles,password,name,is_verified,created_at,pending_email,pending_email_token,pending_email_token_expires_at,marketing_consent_at,onboarding_due) VALUES (?,'[]','x','Qa',1,NOW(),?,?,NOW()+INTERVAL 1 DAY,".($einwilligung ? 'NOW()-INTERVAL 1 HOUR' : 'NULL').",0)")->execute([$email, $neu, $token]);

    return $token;
};
$jar = tempnam(sys_get_temp_dir(), 'qa24');
$c = static function (string $pfad, ?array $post = null, bool $mitSitzung = false) use ($basis, $jar) {
    static $n = 0; ++$n;
    $h = curl_init($basis.$pfad);
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ["Origin: $basis", "Referer: $basis/de/", 'X-Forwarded-For: 10.24.'.intdiv($n, 250).'.'.($n % 250 + 1)]]);
    if ($mitSitzung) { curl_setopt_array($h, [CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]); }
    if (null !== $post) { curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($post)); }

    return $h;
};
$hole = static function ($h) { $r = curl_exec($h); return [curl_getinfo($h, CURLINFO_RESPONSE_CODE), (string) $r]; };
$zugleich = static function (array $hs, int $versatzUs): array {
    $m = curl_multi_init();
    foreach ($hs as $n => $h) {
        curl_multi_add_handle($m, $h); curl_multi_exec($m, $l);
        if (0 === $n) { $t = microtime(true); while ((microtime(true) - $t) * 1e6 < $versatzUs) { curl_multi_exec($m, $l); usleep(200); } }
    }
    do { curl_multi_exec($m, $l); curl_multi_select($m, 0.01); } while ($l);

    return array_map(static fn ($h) => curl_getinfo($h, CURLINFO_RESPONSE_CODE), $hs);
};
if ('bestaetigung-status' === $fall) {
    [, $s] = $hole($c('/de/login', null, true));
    preg_match('/name="_csrf_token"[^>]*value="([^"]*)"/', $s, $t);
    [$k] = $hole($c('/de/login', ['_username' => 'admin@endlech.lu', '_password' => 'admin123', '_csrf_token' => $t[1] ?? 'csrf-token'], true));
    echo "Anmeldung $k\n";
}
$codes = []; $falsch = []; $enden = [];
$zeile = static function (string $sql, array $p) use ($db) { $q = $db->prepare($sql); $q->execute($p); return $q->fetch(PDO::FETCH_ASSOC) ?: null; };
for ($i = 0; $i < $runden; ++$i) {
    $alt = "$px-$i-alt@example.org"; $neu = "$px-$i-neu@example.org";
    $paar = match ($fall) {
        // BF-253: Bestätigungsklick ↔ Statuswechsel der Verwaltung
        'bestaetigung-status' => (static function () use ($partner, $alt, $hole, $c) {
            [$id, $token] = $partner($alt, false);
            [$k, $s] = $hole($c("/de/admin/warteliste/partner/$id", null, true));
            preg_match('#action="[^"]*/status".*?name="_token" value="([^"]+)"#s', $s, $t) || exit("kein Token ($k)\n");
            return [$c("/de/partner/confirmation/$token"), $c("/de/admin/warteliste/partner/$id/status", ['_token' => $t[1], 'status' => 'contacted'], true)];
        })(),
        // BF-254/BF-251: Adresswechsel ↔ Widerruf unter der ALTEN Adresse
        'wechsel-widerruf-alt' => (static function () use ($partner, $kontakt, $konto, $alt, $neu, $c) {
            [, $token] = $partner($alt); $kontakt($alt, 'partner', 'synced'); $wt = $konto($alt, $neu, true);
            return [$c("/de/verify/email-change/$wt"), $c("/de/partner/abmelden/$token")];
        })(),
        // Verdacht: Adresswechsel ↔ Widerruf unter der NEUEN Adresse, Konto hat abbestellt
        'wechsel-widerruf-neu-ohne-abo' => (static function () use ($partner, $kontakt, $konto, $alt, $neu, $c) {
            [, $token] = $partner($neu); $kontakt($neu, 'partner', 'synced'); $kontakt($alt, 'account', 'synced', true); $wt = $konto($alt, $neu, false);
            return [$c("/de/verify/email-change/$wt"), $c("/de/partner/abmelden/$token")];
        })(),
        // dasselbe, Konto ist abonniert: am Ende muss der Kontakt für das Konto stehen bleiben
        'wechsel-widerruf-neu-mit-abo' => (static function () use ($partner, $kontakt, $konto, $alt, $neu, $c) {
            [, $token] = $partner($neu); $kontakt($neu, 'partner', 'synced'); $kontakt($alt, 'account', 'synced'); $wt = $konto($alt, $neu, true);
            return [$c("/de/verify/email-change/$wt"), $c("/de/partner/abmelden/$token")];
        })(),
    };
    $dreh = 1 === $i % 2;
    $erg = $zugleich($dreh ? array_reverse($paar) : $paar, random_int(0, 25000));
    if ($dreh) { $erg = array_reverse($erg); }
    $codes[$x = implode(' / ', $erg)] = ($codes[$x] ?? 0) + 1;
    $sicht = static function (string $e) use ($zeile): string {
        $m = $zeile('SELECT sync_state, origin, funnel_status, revoked_at IS NOT NULL AND revoked_at >= consent_at AS zu FROM marketing_contact WHERE email = ?', [$e]);
        return null === $m ? 'keine Zeile' : "$m[sync_state]/$m[origin]/$m[funnel_status]".($m['zu'] ? '/gesperrt' : '');
    };
    $p = $zeile('SELECT status, self_confirmed_at IS NOT NULL AS selbst FROM partner_waitlist_entry WHERE email IN (?,?)', [$alt, $neu]);
    $u = $zeile('SELECT email, marketing_consent_at IS NOT NULL AS abo FROM `user` WHERE email IN (?,?)', [$alt, $neu]);
    $ende = 'Eintrag '.(null === $p ? 'weg' : "$p[status]/selbst=$p[selbst]").' · Konto '.(null === $u ? '–' : (str_contains($u['email'], 'neu') ? 'neu' : 'alt').'/abo='.$u['abo']).' · alt: '.$sicht($alt).' · neu: '.$sicht($neu);
    $enden[$ende] = ($enden[$ende] ?? 0) + 1;
}
ksort($codes); arsort($enden);
echo "== $fall @ $basis\n"; foreach ($codes as $x => $n) { echo "$n × HTTP $x\n"; } foreach ($enden as $x => $n) { echo "   $n × $x\n"; }
$raeumen(); unlink($jar);

<?php
// H-15: Wieder-Einwilligung und Abmeldung über den Brevo-Webhook in derselben Sekunde — bleibt die Zeile gesperrt?
require __DIR__.'/treiber.php';
$s = date('His'); $e = "klammer6-$s@example.org";
registriere('Klara Klammer', $e); (new Geraet())->get(bestaetigungslink($e));
$g = new Geraet('http://127.0.0.1:8096'); $g->anmelden($e, 'Sicher-Passwort-2026!'); $treffer = 0;
$schalten = static function () use ($g) { $g->get('/de/profile'); $g->absenden('form[action$="/profile/newsletter"]'); };
$schalten();
for ($i = 0; $i < 4; ++$i) {
    $schalten();   // abbestellen
    $schalten();   // wieder abonnieren → consent_at eine Sekunde hinter der Sperre
    $k = kontakt($e); $vor = strtotime($k['consent_at']) - time();
    $h = curl_init('http://127.0.0.1:8097/marketing/brevo/webhook');
    curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Authorization: Bearer qa12-dritte-pruefung-webhook', 'Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode(['email' => $e, 'event' => 'unsubscribed'])]);
    curl_exec($h);
    $n = kontakt($e);
    aus('Durchgang '.($i + 1).' · Webhook '.curl_getinfo($h, CURLINFO_HTTP_CODE)." · Einwilligung lag {$vor} s vor der Uhr · consent_at {$n['consent_at']} · revoked_at {$n['revoked_at']} · ".($n['consent_at'] <= $n['revoked_at'] ? 'gesperrt' : 'NICHT GESPERRT').' · Zustand '.$n['sync_state']);
    sql('DELETE FROM marketing_contact WHERE email = ? AND 1 = 0', [$e]);
    $schalten();   // wieder abonnieren für den nächsten Durchgang
}

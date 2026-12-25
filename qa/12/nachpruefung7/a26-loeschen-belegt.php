<?php
// QA 12, siebte Nachprüfung — Kontolöschung, während eine andere Verbindung die Kontaktzeile dauerhaft hält. php a26 <Basis> <Projektpfad>
require __DIR__.'/treiber.php';
[$_, $basis, $pfad] = $argv; $pw = 'Sicher-Passwort-2026!';
$x = 'belegtloeschen-'.date('His').random_int(1, 999).'@example.org'; registriere('Lea Belegt', $x);
(new Geraet())->get(bestaetigungslink($x));
$g = new Geraet($basis); $g->anmelden($x, $pw)->folgen(); $g->get('/de/einfuehrung/profilbild');
$g->absenden('form[action$="/einfuehrung/profilbild"]', [], ['onboarding_avatar[avatar]' => dirname(__DIR__, 4).'/bilder/klein.png']);
$g->get('/de/profile'); $g->absenden('form[action$="/profile/newsletter"]');
$bild = konto($x)['avatar_filename'];
$h = new PDO('mysql:host=127.0.0.1;port=3311;dbname=endlech;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$h->exec('SET GLOBAL innodb_lock_wait_timeout = 3'); $h->beginTransaction(); $q = $h->prepare('SELECT id FROM marketing_contact WHERE email=? FOR UPDATE'); $q->execute([$x]); $q->fetchAll();
$g->get('/de/profile'); $t = microtime(true);
$g->absenden('form[action$="/profile/loeschen"]', ['password' => $pw]);
clearstatcache();
aus("$basis löschen, Zeile belegt: HTTP {$g->status()} nach ".round(microtime(true) - $t, 1).' s · Konto '.(konto($x) ? 'steht noch' : 'weg').' · Bild am Konto '.zeige(konto($x)['avatar_filename'] ?? null).' · Datei '.(is_file("$pfad/public/uploads/avatars/$bild") ? 'da' : 'weg').' · Kontakt '.(kontakt($x)['sync_state'] ?? 'keiner'));
$h->rollBack(); $h->exec('SET GLOBAL innodb_lock_wait_timeout = 50');
$g->get('/de/profile'); aus("   danach Profil: HTTP {$g->status()}"); $g->absenden('form[action$="/profile/loeschen"]', ['password' => $pw]);
aus("   noch einmal löschen: HTTP {$g->status()} · Konto ".(konto($x) ? 'steht noch' : 'weg').' · Kontakt '.(kontakt($x)['sync_state'] ?? 'keiner'));

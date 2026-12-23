<?php
// BF-244 am laufenden Server (:8097 vertrauter Proxy, :8099). Derselbe Weg wie qa/12/nachpruefung4/a18, danach weiter:
// Der Fremde bestätigt seine neue Adresse und abonniert — er bekommt einen eigenen Kontakt.
// Aufruf: php bf244-messung.php > …; letzte Zeile = Angaben für bilder.cjs
require __DIR__.'/../nachpruefung4/treiber.php';
$s = date('His');
$inhaber = "inga-$s@example.org";
$fremd = "fritz-$s@example.org";
$w = new Geraet('http://127.0.0.1:8097', ['HTTP_X_FORWARDED_FOR' => '10.36.'.random_int(0, 250).'.7']);
$w->get('/de/partner');
$w->absenden('form[name="partner_waitlist"]', ['partner_waitlist[restaurantName]' => 'Haus Inhaber', 'partner_waitlist[contactName]' => 'Inga Inhaber', 'partner_waitlist[email]' => $inhaber, 'partner_waitlist[locality]' => 'Esch', 'partner_waitlist[consent]' => true, 'partner_waitlist[marketingConsent]' => true]);
$e = zeile('SELECT id, confirmation_token t FROM partner_waitlist_entry WHERE email = ?', [$inhaber]);
(new Geraet())->get('/de/partner/confirmation/'.$e['t']);
sql('UPDATE marketing_contact SET sync_state = "synced", synced_at = NOW() WHERE email = ?', [$inhaber]);
$z = static fn (string $m) => zeige(zeile('SELECT id, email, origin, contact_name, organisation_name, sync_state FROM marketing_contact WHERE email = ?', [$m]));
aus('1 Kontakt des Inhabers vorher:          '.$z($inhaber));
registriere('Fritz Fremd', $inhaber);
$f = new Geraet();
$f->anmelden($inhaber, 'Sicher-Passwort-2026!');
$f->get('/de/profile');
$f->absenden('form[action$="/profile/edit"]', ['profile[email]' => $fremd]);
(new Geraet())->get('/de/verify/email-change/'.zeile('SELECT pending_email_token t FROM `user` WHERE email = ?', [$inhaber])['t']);
aus('2 Konto des Fremden nach dem Wechsel:   '.zeige(zeile('SELECT email, is_verified FROM `user` WHERE email = ?', [$fremd])));
aus('  Kontakt unter der Adresse des Inhabers: '.$z($inhaber));
aus('  Kontakt unter der Adresse des Fremden:  '.$z($fremd));
(new Geraet())->get(bestaetigungslink($fremd));
$f = new Geraet();
$f->anmelden($fremd, 'Sicher-Passwort-2026!');
$f->get('/de/profile');
$f->absenden('form[action$="/profile/newsletter"]');
aus('3 Fremder bestätigt und abonniert:      '.$z($fremd));
aus('  Kontakt unter der Adresse des Inhabers: '.$z($inhaber));
aus(json_encode(['eintrag' => $e['id'], 'konto' => $fremd]));

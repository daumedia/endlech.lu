<?php
// BF-244: Unbestätigtes Konto mit der Adresse eines Partner-Interessenten wechselt auf eine eigene Adresse — über den laufenden Server.
require __DIR__.'/treiber.php';
$s = date('His');
$opfer = "inhaber5-$s@example.org";
$angreifer = "fremd5-$s@example.org";
// Der echte Inhaber: Partner-Warteliste, bestätigt, mit Werbe-Einwilligung.
$w = new Geraet('http://127.0.0.1:8097', ['HTTP_X_FORWARDED_FOR' => '10.34.'.random_int(0, 250).'.7']);
$w->get('/de/partner');
$w->absenden('form[name="partner_waitlist"]', ['partner_waitlist[restaurantName]' => 'Haus Inhaber', 'partner_waitlist[contactName]' => 'Inga Inhaber', 'partner_waitlist[email]' => $opfer, 'partner_waitlist[locality]' => 'Esch', 'partner_waitlist[consent]' => true, 'partner_waitlist[marketingConsent]' => true]);
aus("Partner-Warteliste eingetragen: {$w->status()}");
$tok = zeile('SELECT confirmation_token t FROM partner_waitlist_entry WHERE email = ?', [$opfer])['t'];
(new Geraet())->get('/de/partner/confirmation/'.$tok);
sql('UPDATE marketing_contact SET sync_state = "synced", synced_at = NOW() WHERE email = ?', [$opfer]);
$z = static fn (string $e) => zeige(zeile('SELECT id, email, origin, contact_name, organisation_name, sync_state FROM marketing_contact WHERE email = ?', [$e]));
aus('Kontakt des Inhabers: '.$z($opfer));
// Der Fremde: registriert dieselbe Adresse, bestätigt sie NIE, meldet sich an, wechselt auf seine eigene.
registriere('Fritz Fremd', $opfer);
$f = new Geraet();
$f->anmelden($opfer, 'Sicher-Passwort-2026!');
aus('Fremdes Konto angemeldet, bestätigt: '.konto($opfer)['is_verified']);
$f->get('/de/profile');
$f->absenden('form[action$="/profile/edit"]', ['profile[email]' => $angreifer]);
$t = zeile('SELECT pending_email_token t FROM `user` WHERE email = ?', [$opfer])['t'];
(new Geraet())->get('/de/verify/email-change/'.$t);
aus('Konto danach: '.zeige(zeile('SELECT email, is_verified, marketing_consent_at FROM `user` WHERE email = ?', [$angreifer])));
aus('Kontakt unter der Adresse des Inhabers: '.$z($opfer));
aus('Kontakt unter der Adresse des Fremden:  '.$z($angreifer));
aus('Wartelisten-Einwilligung des Inhabers: '.zeige(zeile('SELECT marketing_consent_at FROM partner_waitlist_entry WHERE email = ?', [$opfer])));

<?php
// AK-26/AK-27: Meldung im Profil bei denselben Dateien wie in der Einführung (a04 las dort den falschen Knoten).
require __DIR__.'/treiber.php';
$s = date('His'); $e = "prof-$s@example.org"; registriere('Profi Bild', $e); (new Geraet())->get(bestaetigungslink($e));
$p = new Geraet(); $p->anmelden($e, 'Sicher-Passwort-2026!');
foreach (['ueber2m.png', 'zwei4.jpg', 'text-bild.jpg'] as $d) {
    $p->get('/de/profile');
    $p->absenden('form[action$="/profile/edit"]', [], ['profile[avatar]' => '/private/tmp/claude-501/-Users-michaelferreira-DEV-SaaS-endlech/6a81b01b-f8a9-4d16-ba36-260580d4af31/scratchpad/qa12-lauf6/bilder/'.$d]);
    preg_match_all('~(Das Profilbild darf[^<]*|Bitte lade ein Bild[^<]*)~', html_entity_decode($p->b->getResponse()->getContent()), $m);
    aus("Profil $d → ".$p->status().' · Meldung im Dokument: '.implode(' | ', array_unique(array_map('trim', $m[1]))));
}

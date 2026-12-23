<?php
// Bestätigte, nie angemeldete Konten für die Browserläufe. Ausgabe: Adressen als JSON.
require __DIR__.'/treiber.php';
$s = date('His'); $r = [];
foreach (['voll', 'tastatur', 'telefon', 'neustart', 'sprache', 'beenden'] as $n) { $e = "br-$n-$s@example.org"; registriere('Bea Browser', $e); (new Geraet())->get(bestaetigungslink($e)); $r[$n] = $e; }
echo json_encode($r);

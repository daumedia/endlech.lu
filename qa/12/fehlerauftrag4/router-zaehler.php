<?php
// Prüfserver: Zählskript-Attrappe (das echte zählt auf 127.0.0.1 nichts), alles andere an die Anwendung.
$pfad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = $_SERVER['DOCUMENT_ROOT'];
if ('/__env' === $pfad) { echo isset($_ENV['DATABASE_URL']) && str_contains($_ENV['DATABASE_URL'], ':3399/f12') && '' === $_ENV['APP_UMAMI_UPSTREAM'] ? 'wegwerf' : 'FALSCH'; return true; }
if ('/zaehler.js' === $pfad) {
    header('Content-Type: text/javascript');
    usleep(150000);
    echo 'window.__z=window.__z||[];window.umami={track:(n,d)=>{window.__z.push([n,d??null,location.pathname,Math.round(performance.now())]);}};';
    return true;
}
if ('/' !== $pfad && is_file($root.$pfad)) { return false; }
$_SERVER['SCRIPT_FILENAME'] = $root.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root.'/index.php';

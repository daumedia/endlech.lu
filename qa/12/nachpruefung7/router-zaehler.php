<?php
// Stellvertreter für Umamis Zählskript: schreibt jeden track()-Aufruf als Zeile nach <Z>/log. Verzögerung in ms aus <Z>/verzug.
$z = getenv('QA_ZAEHL'); $pfad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ('/zaehler.js' === $pfad) {
    if (is_file("$z/blockiert")) { http_response_code(404); return true; }
    usleep(1000 * (int) @file_get_contents("$z/verzug"));
    header('Content-Type: text/javascript'); header('Cache-Control: no-store');
    echo "window.umami={track:(n,d)=>fetch('/__zaehl',{method:'POST',keepalive:true,body:JSON.stringify([n,d??null,location.pathname])})};";
    return true;
}
if ('/__zaehl' === $pfad) { file_put_contents("$z/log", file_get_contents('php://input')."\n", FILE_APPEND | LOCK_EX); http_response_code(204); return true; }
if ('/' !== $pfad && is_file(getcwd().'/public'.$pfad)) { return false; }
$_SERVER['SCRIPT_FILENAME'] = getcwd().'/public/index.php'; $_SERVER['SCRIPT_NAME'] = '/index.php';
require getcwd().'/public/index.php';

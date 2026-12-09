<?php
// Publicar em: public_html/calculadora-roi.php (Locaweb).
// O HTML da calculadora fica fora do public_html: /home/logoscs1/private/calculadora-roi.html
declare(strict_types=1);

session_start();

if (empty($_SESSION['calculadora_liberada'])) {
    header('Location: /landingpage/', true, 303);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex');
readfile('/home/logoscs1/private/calculadora-roi.html');

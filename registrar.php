<?php
/*
 * Recebe os toques em WhatsApp/Ligar e as leituras de QR Code (app.js → navigator.sendBeacon).
 * Responde sempre 204, sem corpo: quem chama não precisa saber se contou ou não.
 */
declare(strict_types=1);

require __DIR__ . '/inc/chamadas.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$ok = $_SERVER['REQUEST_METHOD'] === 'POST'
    // só aceita toques vindos do próprio site
    && !in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['cross-site'], true)
    && (empty($_SERVER['HTTP_ORIGIN'])
        || parse_url((string)$_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) === parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));

if ($ok) {
    $tipo = substr((string)($_POST['tipo'] ?? ''), 0, 10);
    $alvo = substr((string)($_POST['alvo'] ?? ''), 0, 80);
    // atrás da CDN da Hostinger o IP de quem acessou vem no X-Forwarded-For
    $ip = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]) ?: (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $aparelho = $ip . '|' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200);
    try {
        taxi_registrar_chamada(taxi_db(), $tipo, $alvo, $aparelho);
    } catch (Throwable $e) {
        error_log('TaxiCampos contador: ' . $e->getMessage());
    }
}

http_response_code($ok ? 204 : 405);

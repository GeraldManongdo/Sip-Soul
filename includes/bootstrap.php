<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('beanthere_session');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path' => '/',
    ]);
    session_start();
}

$projectRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$relativePath = $documentRoot !== '' && str_starts_with(
    strtolower($projectRoot),
    strtolower($documentRoot)
) ? substr($projectRoot, strlen($documentRoot)) : '';
$segments = array_filter(explode('/', str_replace('\\', '/', $relativePath)), 'strlen');
define('BASE_URL', $segments ? '/' . implode('/', array_map('rawurlencode', $segments)) : '');

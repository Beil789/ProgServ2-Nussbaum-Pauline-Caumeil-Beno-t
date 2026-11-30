<?php

$langue = $_GET['lang'] ?? null;
$languesAutorisees = ['fr', 'en'];

if (!is_string($langue) || !in_array($langue, $languesAutorisees, true)) {
    http_response_code(400);
    exit('Langue non prise en charge.');
}

setcookie('language', $langue, [
    'expires' => time() + 60 * 60 * 24 * 365,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);

$retour = $_GET['return'] ?? '/public/index.php';

if (
    !is_string($retour)
    || !str_starts_with($retour, '/public/')
    || str_starts_with($retour, '//')
    || str_contains($retour, "\r")
    || str_contains($retour, "\n")
) {
    $retour = '/public/index.php';
}

header('Location: ' . $retour);
exit;
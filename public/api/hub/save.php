<?php

declare(strict_types=1);

/*
 * POST /api/hub/save.php — enregistre les créations et catégories (admin connecté uniquement).
 * Corps : JSON { categories, tools }. Réponse : { success: true, data } ou { error, message? }.
 */

require __DIR__ . '/../discord/bootstrap.php';
require __DIR__ . '/_hub.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    discord_json(['error' => 'method'], 405);
}

// Requête venue d'une page de soratix.fr uniquement (protection CSRF, en plus du cookie SameSite).
$siteUrl = rtrim((string) (discord_config()['site_url'] ?? ''), '/');
if ($siteUrl === '' || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $siteUrl) {
    discord_json(['error' => 'origin'], 403);
}

if (discord_current_user() === null) {
    discord_json(['error' => 'unauthorized'], 401);
}

if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    discord_json(['error' => 'content-type'], 415);
}

$body = file_get_contents('php://input', false, null, 0, 1_048_577);
if ($body === false || strlen($body) > 1_048_576) {
    discord_json(['error' => 'too_large'], 413);
}

[$data, $message] = hub_validate(json_decode($body, true));
if ($data === null) {
    discord_json(['error' => 'invalid', 'message' => $message], 400);
}

try {
    hub_write(hub_data_dir(), $data);
} catch (RuntimeException $error) {
    error_log('soratix hub save: ' . $error->getMessage());
    discord_json(['error' => 'storage'], 500);
}

discord_json(['success' => true, 'data' => $data]);

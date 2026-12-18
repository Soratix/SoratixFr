<?php

declare(strict_types=1);

/*
 * GET /api/hub/data.php — créations et catégories affichées sur le site (public).
 * Lit le fichier enregistré par l'admin, sinon le tools.json déployé avec le site.
 */

// config.php n'est chargé que s'il existe (il donne le dossier des données) : sans lui, le site
// public doit continuer d'afficher les créations.
if (is_file(__DIR__ . '/../discord/config.php')) {
    require __DIR__ . '/../discord/bootstrap.php';
}
require __DIR__ . '/_hub.php';

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

$data = hub_read(hub_data_dir(), dirname(__DIR__, 2) . '/tools.json');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

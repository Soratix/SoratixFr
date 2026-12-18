<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

// POST uniquement : un simple lien ou une image ne peut pas déconnecter l'admin.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    discord_json(['error' => 'method'], 405);
}

discord_end_session();

discord_json(['success' => true]);

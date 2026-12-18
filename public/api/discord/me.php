<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$configPath = __DIR__ . '/config.php';
if (!is_file($configPath)) {
    discord_json(['authenticated' => false, 'error' => 'config'], 503);
}

$user = discord_current_user();
if ($user === null) {
    discord_json(['authenticated' => false], 401);
}

discord_json([
    'authenticated' => true,
    'user' => $user,
]);

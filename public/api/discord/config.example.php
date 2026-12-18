<?php
/**
 * Copiez ce fichier en config.php et renseignez vos valeurs Discord.
 * config.php ne doit jamais être commité.
 */
return [
    'client_id' => 'VOTRE_CLIENT_ID',
    'client_secret' => 'VOTRE_CLIENT_SECRET',
    'allowed_user_id' => 'VOTRE_DISCORD_USER_ID',
    'redirect_uri' => 'https://soratix.fr/api/discord/callback.php',
    'site_url' => 'https://soratix.fr',
    // Facultatif : dossier où l'admin enregistre les créations (hors du dossier du site).
    // 'data_dir' => '/srv/www/soratix.fr-data',
];

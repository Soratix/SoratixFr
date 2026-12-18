<?php

declare(strict_types=1);

function discord_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $path = __DIR__ . '/config.php';
    if (!is_file($path)) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'config']);
        exit;
    }

    $config = require $path;
    return $config;
}

/** Durée maximale d'une session admin, même active (secondes). */
const DISCORD_SESSION_MAX_AGE = 12 * 3600;

function discord_start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        // Refuse les identifiants de session qui n'ont pas été créés par le serveur
        // (protection contre la fixation de session) ; identifiant uniquement par cookie.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        // Préfixe __Host- : le navigateur n'accepte ce cookie qu'en HTTPS, pour soratix.fr seul
        // (jamais les sous-domaines), avec le chemin « / ».
        session_name('__Host-soratix_admin');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            // Lax (et non Strict) : nécessaire pour le retour de Discord vers callback.php.
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/** Ferme la session : données effacées, cookie supprimé, session détruite côté serveur. */
function discord_end_session(): void
{
    discord_start_session();
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
    ]);
    session_destroy();
}

/**
 * Utilisateur connecté, ou null. Revérifie à chaque appel que c'est bien le compte autorisé et
 * que la session n'a pas dépassé DISCORD_SESSION_MAX_AGE ; sinon la session est fermée.
 */
function discord_current_user(): ?array
{
    discord_start_session();
    $user = $_SESSION['discord_user'] ?? null;
    if (!is_array($user)) {
        return null;
    }

    $config = discord_config();
    $allowed = (string) ($config['allowed_user_id'] ?? '');
    $loginAt = (int) ($_SESSION['login_at'] ?? 0);
    if ($allowed === '' || ($user['id'] ?? null) !== $allowed || time() - $loginAt > DISCORD_SESSION_MAX_AGE) {
        discord_end_session();
        return null;
    }

    return $user;
}

function discord_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    // Réponses liées à la session : jamais mises en cache (navigateur ou intermédiaire).
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload);
    exit;
}

function discord_redirect(string $path): void
{
    $config = discord_config();
    $base = rtrim($config['site_url'] ?? '', '/');
    header('Cache-Control: no-store');
    header('Location: ' . $base . $path);
    exit;
}

function discord_http_post(string $url, array $fields): array
{
    $body = http_build_query($fields);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $body,
            'ignore_errors' => true,
        ],
    ]);

    $response = file_get_contents($url, false, $context);
    if ($response === false) {
        return [];
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : [];
}

function discord_http_get(string $url, string $token): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Authorization: Bearer {$token}\r\n",
            'ignore_errors' => true,
        ],
    ]);

    $response = file_get_contents($url, false, $context);
    if ($response === false) {
        return [];
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : [];
}

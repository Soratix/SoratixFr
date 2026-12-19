<?php

declare(strict_types=1);

// Tests de la bibliothèque des données du hub. Lancer : php tests/php/hub_test.php

require __DIR__ . '/../../public/api/hub/_hub.php';

$failures = 0;

function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? 'OK    ' : 'ECHEC ') . $name . PHP_EOL;
    if (!$ok) {
        $failures++;
    }
}

function base_data(): array
{
    return json_decode((string) file_get_contents(__DIR__ . '/../../public/tools.json'), true);
}

function with(callable $change): array
{
    $data = base_data();
    $change($data);
    return $data;
}

function is_invalid(array $data): bool
{
    [$normalized, $error] = hub_validate($data);
    return $normalized === null && is_string($error) && $error !== '';
}

function rmtree(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = "$dir/$entry";
        is_dir($path) ? rmtree($path) : unlink($path);
    }
    rmdir($dir);
}

// --- Validation ---------------------------------------------------------------------------------

[$normalized, $error] = hub_validate(base_data());
check('tools.json actuel valide', $normalized !== null && $error === null);
check('tools.json inchangé après normalisation', $normalized === base_data());

check('statut inconnu refusé', is_invalid(with(fn (&$d) => $d['tools'][0]['status'] = 'fini')));
check('URL javascript: refusée', is_invalid(with(fn (&$d) => $d['tools'][0]['url'] = 'javascript:alert(1)')));
check('repoUrl javascript: refusée', is_invalid(with(fn (&$d) => $d['tools'][0]['repoUrl'] = 'javascript:x')));
check('URL http:// refusée', is_invalid(with(fn (&$d) => $d['tools'][0]['url'] = 'http://soratix.fr')));
check('repoUrl vide acceptée', !is_invalid(with(fn (&$d) => $d['tools'][0]['repoUrl'] = '')));
check('url vide acceptée', !is_invalid(with(fn (&$d) => $d['tools'][0]['url'] = '')));
check('icône Umbra acceptée', !is_invalid(with(fn (&$d) => $d['tools'][0]['iconPreset'] = 'umbra')));
check('icône inconnue refusée', is_invalid(with(fn (&$d) => $d['tools'][0]['iconPreset'] = 'autre')));
check('icône vide retirée des données', !array_key_exists('iconPreset', hub_validate(with(fn (&$d) => $d['tools'][0]['iconPreset'] = ''))[0]['tools'][0]));
check('catégorie inconnue refusée', is_invalid(with(fn (&$d) => $d['tools'][0]['category'] = 'inconnue')));
check('catégories en double refusées', is_invalid(with(fn (&$d) => $d['categories'][] = $d['categories'][0])));
check('créations en double refusées', is_invalid(with(fn (&$d) => $d['tools'][] = $d['tools'][0])));
check('clé de catégorie non slug refusée', is_invalid(with(function (&$d) {
    $d['categories'][] = ['key' => 'Mes Jeux', 'label' => 'Jeux', 'icon' => 'web'];
})));

$svg = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg"/>');
check('icône SVG acceptée', !is_invalid(with(fn (&$d) => $d['categories'][0]['icon'] = $svg)));
check('icône data:text/html refusée', is_invalid(with(fn (&$d) => $d['categories'][0]['icon'] = 'data:text/html,<b>x</b>')));
check('icône trop longue refusée', is_invalid(with(function (&$d) {
    $d['categories'][0]['icon'] = 'data:image/svg+xml,' . str_repeat('a', 300001 - strlen('data:image/svg+xml,'));
})));
check('icône de 300 000 caractères acceptée', !is_invalid(with(function (&$d) {
    $d['categories'][0]['icon'] = 'data:image/svg+xml,' . str_repeat('a', 300000 - strlen('data:image/svg+xml,'));
})));

check('nom vide refusé', is_invalid(with(fn (&$d) => $d['tools'][0]['name'] = '  ')));
check('nom de 80 caractères accepté', !is_invalid(with(fn (&$d) => $d['tools'][0]['name'] = str_repeat('é', 80))));
check('nom de 81 caractères refusé', is_invalid(with(fn (&$d) => $d['tools'][0]['name'] = str_repeat('é', 81))));
check('description de 301 caractères refusée', is_invalid(with(fn (&$d) => $d['tools'][0]['description'] = str_repeat('a', 301))));
check('13 technologies refusées', is_invalid(with(fn (&$d) => $d['tools'][0]['technologies'] = array_fill(0, 13, 'vue'))));
check('technologie de 31 caractères refusée', is_invalid(with(fn (&$d) => $d['tools'][0]['technologies'] = [str_repeat('a', 31)])));
check('public non booléen refusé', is_invalid(with(fn (&$d) => $d['tools'][0]['public'] = 'oui')));
check('données non tableau refusées', is_invalid(['tools' => 'x', 'categories' => []]) && hub_validate('x')[0] === null);
check('aucune catégorie refusée', is_invalid(with(function (&$d) {
    $d['categories'] = [];
    $d['tools'] = [];
})));

[$normalized] = hub_validate(with(fn (&$d) => $d['tools'][0]['admin'] = true));
check('champ inconnu retiré', $normalized !== null && !array_key_exists('admin', $normalized['tools'][0]));

// --- Stockage -----------------------------------------------------------------------------------

$dir = sys_get_temp_dir() . '/hub-test-' . bin2hex(random_bytes(4));
mkdir($dir);
$fallback = __DIR__ . '/../../public/tools.json';

check('lecture sans fichier = fallback', hub_read($dir, $fallback) === base_data());

for ($i = 1; $i <= 9; $i++) {
    hub_write($dir, with(fn (&$d) => $d['tools'][0]['description'] = "version $i"));
}
check('fichier final = 9e écriture', hub_read($dir, $fallback)['tools'][0]['description'] === 'version 9');
$backups = glob("$dir/backups/tools-*.json");
check('7 sauvegardes gardées', count($backups) === 7);
$kept = array_map(fn ($f) => json_decode((string) file_get_contents($f), true)['tools'][0]['description'], $backups);
sort($kept);
check('sauvegardes = versions 2 à 8', $kept === array_map(fn ($i) => "version $i", range(2, 8)));

file_put_contents("$dir/tools.json", '{corrompu');
check('fichier corrompu = fallback', hub_read($dir, $fallback) === base_data());

rmtree($dir);

$threw = false;
try {
    hub_write($dir . '/absent', base_data());
} catch (RuntimeException) {
    $threw = true;
}
check('dossier absent = RuntimeException', $threw);

echo PHP_EOL . ($failures === 0 ? 'Tous les tests passent.' : "$failures échec(s).") . PHP_EOL;
exit($failures === 0 ? 0 : 1);

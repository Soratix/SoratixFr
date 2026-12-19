<?php

declare(strict_types=1);

/*
 * Données du hub (créations et catégories) : validation, lecture et écriture sur le serveur.
 * Bibliothèque incluse par data.php et save.php ; jamais exécutée seule depuis le web.
 */

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

const HUB_DEFAULT_DATA_DIR = '/srv/www/soratix.fr-data';
const HUB_DATA_FILE = 'tools.json';
const HUB_STATUSES = ['live', 'dev', 'planned'];
const HUB_ICON_PRESETS = ['umbra', 'dalamud'];
const HUB_SVG_PREFIX = 'data:image/svg+xml,';
const HUB_ICON_MAX = 300000;

/** Dossier des données : clé « data_dir » de config.php, sinon la valeur par défaut. */
function hub_data_dir(): string
{
    if (function_exists('discord_config')) {
        $dir = discord_config()['data_dir'] ?? '';
        if (is_string($dir) && $dir !== '') {
            return rtrim($dir, '/\\');
        }
    }
    return HUB_DEFAULT_DATA_DIR;
}

/** Nombre de caractères (UTF-8), sans dépendre de l'extension mbstring. */
function hub_strlen(string $value): int
{
    return (int) preg_match_all('/./su', $value);
}

function hub_is_slug(string $value): bool
{
    return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) === 1 && strlen($value) <= 60;
}

/** Texte obligatoire ou facultatif, nettoyé, de longueur bornée. Lève InvalidArgumentException. */
function hub_text(array $item, string $field, string $label, int $max, bool $required = true): string
{
    $value = $item[$field] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException("$label : texte attendu.");
    }
    $value = trim($value);
    if ($required && $value === '') {
        throw new InvalidArgumentException("$label est obligatoire.");
    }
    if (hub_strlen($value) > $max) {
        throw new InvalidArgumentException("$label : $max caractères maximum.");
    }
    return $value;
}

/** URL https:// (ou vide si $allowEmpty). */
function hub_url(array $item, string $field, string $label): string
{
    $value = hub_text($item, $field, $label, 300, false);
    if ($value === '') {
        return '';
    }
    if (!preg_match('#^https://[^\s/?\#]+[^\s]*$#i', $value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
        throw new InvalidArgumentException("$label : adresse https:// attendue.");
    }
    return $value;
}

function hub_validate_category(mixed $raw, int $index): array
{
    if (!is_array($raw)) {
        throw new InvalidArgumentException('Catégorie n° ' . ($index + 1) . ' invalide.');
    }
    $key = $raw['key'] ?? '';
    if (!is_string($key) || !hub_is_slug($key)) {
        throw new InvalidArgumentException('Catégorie n° ' . ($index + 1) . ' : identifiant invalide.');
    }
    $label = hub_text($raw, 'label', "Nom de la catégorie « $key »", 40);
    $icon = $raw['icon'] ?? '';
    if (!is_string($icon)) {
        throw new InvalidArgumentException("Icône de la catégorie « $label » invalide.");
    }
    if (str_starts_with($icon, 'data:')) {
        if (!str_starts_with($icon, HUB_SVG_PREFIX)) {
            throw new InvalidArgumentException("Icône de la catégorie « $label » : seul le SVG est accepté.");
        }
        if (strlen($icon) > HUB_ICON_MAX) {
            throw new InvalidArgumentException("Icône de la catégorie « $label » : fichier trop volumineux.");
        }
    } elseif (!hub_is_slug($icon)) {
        throw new InvalidArgumentException("Icône de la catégorie « $label » invalide.");
    }
    return ['key' => $key, 'label' => $label, 'icon' => $icon];
}

function hub_validate_tool(mixed $raw, int $index, array $categoryKeys): array
{
    if (!is_array($raw)) {
        throw new InvalidArgumentException('Création n° ' . ($index + 1) . ' invalide.');
    }
    $name = hub_text($raw, 'name', 'Le nom de la création n° ' . ($index + 1), 80);
    $id = $raw['id'] ?? '';
    if (!is_string($id) || !hub_is_slug($id)) {
        throw new InvalidArgumentException("« $name » : identifiant invalide.");
    }
    $subdomain = hub_text($raw, 'subdomain', "« $name » : le sous-domaine", 60, false);
    if ($subdomain !== '' && !hub_is_slug($subdomain)) {
        throw new InvalidArgumentException("« $name » : sous-domaine invalide (lettres minuscules, chiffres, tirets).");
    }
    $category = $raw['category'] ?? '';
    if (!is_string($category) || !in_array($category, $categoryKeys, true)) {
        throw new InvalidArgumentException("« $name » : catégorie inconnue.");
    }
    $status = $raw['status'] ?? '';
    if (!is_string($status) || !in_array($status, HUB_STATUSES, true)) {
        throw new InvalidArgumentException("« $name » : statut inconnu.");
    }
    if (!is_bool($raw['public'] ?? null)) {
        throw new InvalidArgumentException("« $name » : visibilité invalide.");
    }
    $technologies = $raw['technologies'] ?? [];
    if (!is_array($technologies) || !array_is_list($technologies) || count($technologies) > 12) {
        throw new InvalidArgumentException("« $name » : 12 technologies maximum.");
    }
    $techs = [];
    foreach ($technologies as $tech) {
        if (!is_string($tech) || trim($tech) === '' || hub_strlen(trim($tech)) > 30) {
            throw new InvalidArgumentException("« $name » : chaque technologie fait 1 à 30 caractères.");
        }
        $techs[] = trim($tech);
    }
    $iconDomain = hub_text($raw, 'iconDomain', "« $name » : le domaine de l'icône", 100, false);
    if ($iconDomain !== '' && !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $iconDomain)) {
        throw new InvalidArgumentException("« $name » : domaine de l'icône invalide.");
    }

    $iconPreset = $raw['iconPreset'] ?? '';
    if (!is_string($iconPreset) || ($iconPreset !== '' && !in_array($iconPreset, HUB_ICON_PRESETS, true))) {
        throw new InvalidArgumentException("« $name » : icône inconnue.");
    }

    $tool = [
        'id' => $id,
        'name' => $name,
        'description' => hub_text($raw, 'description', "« $name » : la description", 300),
        'subdomain' => $subdomain,
        'url' => hub_url($raw, 'url', "« $name » : l'adresse"),
        'category' => $category,
        'technologies' => $techs,
        'status' => $status,
        'public' => $raw['public'],
        'iconDomain' => $iconDomain,
        'repoUrl' => hub_url($raw, 'repoUrl', "« $name » : le lien du repo"),
    ];
    // Champ facultatif : absent quand l'icône vient du domaine, pour ne pas changer les données existantes.
    if ($iconPreset !== '') {
        $tool['iconPreset'] = $iconPreset;
    }
    return $tool;
}

/**
 * Valide et normalise les données envoyées par l'admin (champs inconnus retirés).
 * @return array{0: ?array, 1: ?string} [données, null] ou [null, message d'erreur]
 */
function hub_validate(mixed $data): array
{
    try {
        if (!is_array($data) || !is_array($data['categories'] ?? null) || !is_array($data['tools'] ?? null)
            || !array_is_list($data['categories']) || !array_is_list($data['tools'])) {
            throw new InvalidArgumentException('Format de données invalide.');
        }
        if (count($data['categories']) === 0) {
            throw new InvalidArgumentException('Il faut au moins une catégorie.');
        }
        if (count($data['categories']) > 50 || count($data['tools']) > 200) {
            throw new InvalidArgumentException('Trop de catégories ou de créations.');
        }

        $categories = [];
        foreach ($data['categories'] as $i => $raw) {
            $category = hub_validate_category($raw, $i);
            if (isset($categories[$category['key']])) {
                throw new InvalidArgumentException("La catégorie « {$category['key']} » existe en double.");
            }
            $categories[$category['key']] = $category;
        }

        $tools = [];
        foreach ($data['tools'] as $i => $raw) {
            $tool = hub_validate_tool($raw, $i, array_keys($categories));
            if (isset($tools[$tool['id']])) {
                throw new InvalidArgumentException("La création « {$tool['name']} » existe en double.");
            }
            $tools[$tool['id']] = $tool;
        }

        return [['categories' => array_values($categories), 'tools' => array_values($tools)], null];
    } catch (InvalidArgumentException $error) {
        return [null, $error->getMessage()];
    }
}

/** Données enregistrées si le fichier existe et est valide, sinon celles de $fallbackFile. */
function hub_read(string $dataDir, string $fallbackFile): array
{
    foreach ([$dataDir . '/' . HUB_DATA_FILE, $fallbackFile] as $path) {
        if (!is_file($path)) {
            continue;
        }
        [$data] = hub_validate(json_decode((string) file_get_contents($path), true));
        if ($data !== null) {
            return $data;
        }
    }
    return ['categories' => [], 'tools' => []];
}

/**
 * Enregistre les données (déjà validées) : copie l'ancienne version dans backups/, écrit un
 * fichier temporaire puis le renomme (jamais de fichier à moitié écrit), garde $keepBackups copies.
 */
function hub_write(string $dataDir, array $data, int $keepBackups = 7): void
{
    if (!is_dir($dataDir) || !is_writable($dataDir)) {
        throw new RuntimeException('Dossier de données absent ou non inscriptible.');
    }

    $lock = fopen($dataDir . '/.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Verrou impossible.');
    }

    try {
        $file = $dataDir . '/' . HUB_DATA_FILE;
        $backupDir = $dataDir . '/backups';
        if (is_file($file)) {
            if (!is_dir($backupDir) && !mkdir($backupDir, 0750) && !is_dir($backupDir)) {
                throw new RuntimeException('Dossier des sauvegardes impossible à créer.');
            }
            $stamp = date('Ymd-His');
            $backup = "$backupDir/tools-$stamp.json";
            for ($n = 2; file_exists($backup); $n++) {
                $backup = "$backupDir/tools-$stamp-$n.json";
            }
            if (!copy($file, $backup)) {
                throw new RuntimeException('Sauvegarde impossible.');
            }
            $backups = glob("$backupDir/tools-*.json") ?: [];
            // Du plus ancien au plus récent, par nom : la date est dans le nom, et le suffixe -2, -3…
            // départage les enregistrements faits dans la même seconde (sans suffixe = n° 1).
            $key = fn (string $path): string => preg_replace('/^(tools-\d{8}-\d{6})\.json$/', '$1-1.json', basename($path));
            usort($backups, fn (string $a, string $b): int => strnatcmp($key($a), $key($b)));
            foreach (array_slice($backups, 0, max(0, count($backups) - $keepBackups)) as $old) {
                unlink($old);
            }
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if ($json === false || file_put_contents($tmp, $json . "\n") === false || !rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('Écriture impossible.');
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

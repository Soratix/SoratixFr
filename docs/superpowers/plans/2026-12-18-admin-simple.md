# Admin simple enregistrée sur le serveur — plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal :** l'admin enregistre les créations et catégories sur le serveur, en ligne immédiatement, depuis une page unique et courte.

**Architecture :** deux scripts PHP (`api/hub/data.php` en lecture publique, `api/hub/save.php` en écriture réservée à la session Discord) autour d'une bibliothèque `api/hub/_hub.php` (validation, lecture, écriture atomique, sauvegardes). Le fichier de données vit dans `/srv/www/soratix.fr-data/`, hors du site. `useTools.ts` lit l'API et envoie tout l'état à chaque action ; `AdminView.vue` devient une page unique.

**Tech Stack :** Vue 3 + TypeScript + Vite, Bootstrap 5 (CSS), PHP 8.3+ (8.4 sur le VPS).

**Spec :** `docs/superpowers/specs/2026-12-18-admin-simple-design.md`

## Global Constraints

- Sauvegardes : 7 dernières, nom `tools-AAAAMMJJ-HHMMSS.json`, dans `<data_dir>/backups/`.
- `data_dir` par défaut `/srv/www/soratix.fr-data`, surchargé par la clé `data_dir` de `config.php`.
- Statuts autorisés : `live`, `dev`, `planned`.
- Icône de catégorie : slug d'icône intégrée, ou `data:image/svg+xml,…` (≤ 300 000 caractères encodés, soit ~100 Ko de SVG).
- Plus aucune utilisation du `localStorage` pour les données (clés `soratix-hub-data` et `soratix-tools-override` effacées au chargement).
- Textes de l'interface en français ; messages « Enregistré, en ligne » / erreur du serveur.
- Ne rien pousser sur `main`.

## Review Focus

- Deux onglets admin ouverts : le second écrase le premier. Accepté (un seul admin) ; chaque action renvoie l'état serveur et l'admin l'affiche.
- Dossier de données absent ou non inscriptible sur le VPS : `save.php` doit répondre 500 `{"error":"storage"}` sans rien casser, et `data.php` continuer de servir `tools.json`.
- Fichier de données corrompu (JSON invalide) : `data.php` se rabat sur `tools.json` au lieu de renvoyer une erreur au public.
- Session expirée pendant l'édition : `save.php` répond 401, l'admin affiche « Session expirée, reconnectez-vous » et repasse à l'écran de connexion.
- Création dont la catégorie n'existe pas, ou clés en double : refusées par la validation (testé en Tâche 1).

---

### Tâche 1 : bibliothèque PHP `_hub.php` (validation, stockage, sauvegardes)

**Files :**
- Create : `public/api/hub/_hub.php`
- Test : `tests/php/hub_test.php` (script CLI, `php tests/php/hub_test.php`, sort en code 1 au premier échec)

**Interfaces — Produces :**
- `hub_validate(mixed $data): array{0: ?array, 1: ?string}` → `[données normalisées, null]` ou `[null, message d'erreur en français]`.
- `hub_read(string $dataDir, string $fallbackFile): array` — fichier de données s'il existe et est valide, sinon `$fallbackFile`.
- `hub_write(string $dataDir, array $data, int $keepBackups = 7): void` — lève `RuntimeException` si le dossier n'est pas inscriptible.
- `hub_data_dir(): string` — `config.php['data_dir']` ou `/srv/www/soratix.fr-data` ; lit la config via `discord_config()` seulement si `bootstrap.php` est chargé, sinon la valeur par défaut.
- Le fichier répond 404 et s'arrête s'il est appelé directement par le web (`realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__`).

- [ ] **Étape 1 : écrire les tests** — cas :
  - `tools.json` actuel du dépôt → valide, identique après normalisation.
  - statut `"fini"` → erreur ; URL `javascript:alert(1)` → erreur ; `repoUrl` vide accepté ; `url` vide accepté (création « prévue »).
  - création avec `category: "inconnue"` → erreur ; deux catégories `web` → erreur ; deux créations même `id` → erreur.
  - icône `data:image/svg+xml,%3Csvg…` acceptée ; icône `data:text/html,…` → erreur ; icône de 300 001 caractères → erreur.
  - nom vide → erreur ; nom de 81 caractères → erreur (max 80) ; description max 300 ; technologies max 12 entrées de 30 caractères.
  - champ inconnu (`"admin": true`) retiré à la normalisation.
  - `hub_write` dans un dossier temporaire : 9 écritures → fichier final = 9ᵉ données, 7 fichiers dans `backups/`.
  - `hub_read` : dossier vide → données du fallback ; fichier JSON corrompu → fallback.
- [ ] **Étape 2 : lancer** `php tests/php/hub_test.php` → échec (fonctions absentes).
- [ ] **Étape 3 : implémenter** `_hub.php`. Écriture : `flock` sur `<dir>/.lock`, copie de l'ancien fichier dans `backups/` (horodatage + suffixe si collision dans la même seconde), `file_put_contents` dans un temporaire du même dossier puis `rename`, purge des sauvegardes au-delà de 7 (tri par nom).
- [ ] **Étape 4 : relancer** → `OK` sur tous les cas.
- [ ] **Étape 5 : commit** `feat(api): validation et stockage des données du hub`.

### Tâche 2 : `data.php` et `save.php`

**Files :**
- Create : `public/api/hub/data.php`, `public/api/hub/save.php`
- Modify : `public/api/discord/config.example.php` (clé `data_dir` commentée)

**Interfaces :**
- Consumes : Tâche 1 ; `discord_current_user()`, `discord_json()`, `discord_config()` de `api/discord/bootstrap.php`.
- Produces : `GET /api/hub/data.php` → `200 ToolsData`. `POST /api/hub/save.php` (corps `ToolsData`) → `200 {"success":true,"data":ToolsData}` ; erreurs `405 method`, `401 unauthorized`, `403 origin`, `415 content-type`, `400 {"error":"invalid","message":"…"}`, `413 too_large` (corps > 1 Mo), `500 storage`.
- Fallback de `data.php` : `dirname(__DIR__, 2) . '/tools.json'` (racine du site déployé).
- `Origin` attendu : `rtrim(config['site_url'], '/')`.

- [ ] **Étape 1 : implémenter** les deux scripts.
- [ ] **Étape 2 : vérifier en local** avec `php -S` sur `public/` (config de test dans le dossier scratch, voir Tâche 5) : `curl` GET → JSON ; POST sans cookie → 401 ; avec session mais `Origin: https://evil.example` → 403 ; données invalides → 400 avec message ; données valides → 200 et fichier écrit.
- [ ] **Étape 3 : commit** `feat(api): lecture publique et enregistrement admin des créations`.

### Tâche 3 : `useTools.ts` lit l'API, plus de localStorage

**Files :** Modify : `src/composables/useTools.ts`

**Interfaces — Produces :**
- `loadHubData(force?: boolean): Promise<ToolsData>` — `fetch('/api/hub/data.php')`, si réponse non OK ou non JSON → `fetch('/tools.json')`.
- `saveHubData(next: ToolsData): Promise<SaveResult>` avec `type SaveResult = { ok: true; data: ToolsData } | { ok: false; status: number; message: string }` — POST JSON `credentials: 'include'` ; si OK, remplace l'état local par `data` renvoyé.
- Fonctions pures conservées et exportées : `createToolFromDraft`, `createCategoryFromDraft`, `buildToolUrl`, `slugify` (nouvel export), `getPublicTools`, `getCategories`, `getAllTools`, `countToolsInCategory`.
- Supprimés : `persistData`, `readLocalOverride`, `clearLocalOverride`, `addTool`/`updateTool`/`removeTool`/`addCategory`/`updateCategory`/`removeCategory` (l'admin construit le nouvel état puis appelle `saveHubData`), `exportHubJson`/`importHubJson` et leurs alias.
- Au premier chargement : `localStorage.removeItem` des deux anciennes clés (dans un `try`).

- [ ] **Étape 1 : modifier** le fichier ; `SectionCreations.vue` n'utilise que `loadHubData`, `getCategories`, `getPublicTools` : inchangé.
- [ ] **Étape 2 : vérifier** `pnpm type-check` (échouera tant que l'admin utilise les anciennes fonctions : à faire passer à la Tâche 4).
- [ ] **Étape 3 : commit** avec la Tâche 4 (le dépôt doit compiler à chaque commit).

### Tâche 4 : `AdminView.vue` en page unique

**Files :** Modify : `src/views/AdminView.vue` ; Create si le fichier dépasse ~400 lignes : `src/components/admin/AdminToolForm.vue`, `src/components/admin/AdminCategories.vue`.

**Interfaces — Consumes :** Tâche 3 (`saveHubData`, `SaveResult`, fonctions pures) ; `useAuth` inchangé ; `AVAILABLE_ICONS`, `resolveCategoryIcon`, `readSvgFile`, `isCustomIcon` inchangés.

Comportement (spec, section « Page admin ») :
- En-tête : titre, avatar + nom Discord, « Déconnexion », lien « Voir le site ».
- Section Créations : lignes (nom, catégorie, statut, badge « Privée »), boutons « Modifier » / « Retirer » (confirmation). Bouton « Nouvelle création » ouvre le formulaire (au-dessus de la liste).
- Formulaire : nom, description, adresse = un champ sous-domaine + un champ URL complète (l'un ou l'autre ; si sous-domaine rempli, URL déduite), catégorie, statut, technologies (virgules), repo, « Visible sur le site ». `<details>` « Options avancées » : domaine de l'icône (vide = déduit). Boutons « Enregistrer » et « Annuler ».
- Section Catégories : liste compacte (icône, nom, nombre de créations, « Modifier », « Supprimer » désactivé si utilisée) + formulaire en ligne nom + choix d'icône + import SVG. Clé = `slugify(nom)` à la création, refus si déjà prise.
- Chaque action : construire le nouvel état → `saveHubData` → bouton désactivé pendant l'envoi → message `role="status"` « Enregistré, en ligne » (disparaît après 4 s) ou erreur. Erreur 401 → « Session expirée, reconnectez-vous » et `checkAuth()`. Autre erreur → message du serveur et `loadHubData(true)`.
- Supprimés : onglets, section Données, export / import / réinitialisation.
- Styles : garder `.admin-card`, `.admin-input`, `.custom-button` existants.

- [ ] **Étape 1 : réécrire** le template et le script.
- [ ] **Étape 2 : vérifier** `pnpm type-check` et `pnpm build-only` → aucune erreur.
- [ ] **Étape 3 : commit** `feat(admin): page unique enregistrée sur le serveur` (inclut la Tâche 3).

### Tâche 5 : vérification dans le navigateur

Dans le dossier scratch (jamais commité) : copie de `dist/`, `api/discord/config.php` de test (`allowed_user_id` = `test`, `site_url` = `http://localhost:8099`, `data_dir` = dossier scratch), un routeur `php -S` qui sert les fichiers, renvoie `index.html` pour `/admin`, et une page `__login.php` qui crée la session de test. Si le cookie `__Host-` en `secure` est refusé sur `http://localhost`, le routeur de test surcharge `session_set_cookie_params` en ne touchant que la copie scratch de `bootstrap.php`.

- [ ] Admin : ajouter, modifier, retirer une création ; ajouter, renommer, supprimer une catégorie ; message « Enregistré, en ligne » ; fichier de données et sauvegardes écrits.
- [ ] Page publique (`/`) : reflète les changements dans un autre onglet sans `localStorage`.
- [ ] Session supprimée puis action → message de session expirée.
- [ ] `pnpm dev` : la page publique s'affiche (repli sur `/tools.json`).
- [ ] Capture d'écran de l'admin.

### Tâche 6 : documentation

**Files :** Modify : `docs/deploiement.md` (dossier de données, commande `sudo install -d -o www-data -g www-data -m 750 /srv/www/soratix.fr-data`, sauvegardes, comment restaurer une sauvegarde à la main).

- [ ] Rédiger, commit `docs: dossier de données de l'admin`.

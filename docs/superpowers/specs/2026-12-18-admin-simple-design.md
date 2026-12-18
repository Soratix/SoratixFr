# Admin simple, enregistrée sur le serveur — design

## Pourquoi

Aujourd'hui, l'admin (`/admin`) n'enregistre rien sur le serveur : `useTools.ts` écrit dans le
`localStorage` du navigateur de l'admin, et la page publique lit ce `localStorage` en priorité.
L'admin voit donc ses changements sur soratix.fr, mais personne d'autre. Publier demande
d'exporter le JSON, de remplacer `public/tools.json` et de pousser sur `main`.

But : ajouter, modifier ou retirer une création, et gérer les catégories, depuis `/admin`, avec un
résultat en ligne immédiatement, sans étape manuelle et sans complexité inutile.

## Objectifs, non-objectifs, anti-objectifs

- **Objectifs** : un clic « Enregistrer » met le site public à jour ; une page admin unique et
  courte ; une copie de la version précédente à chaque enregistrement.
- **Non-objectifs** : historique consultable dans l'admin, restauration en un clic, plusieurs
  administrateurs, réordonner les créations par glisser-déposer.
- **Anti-objectifs** : une modification qui semble enregistrée mais ne l'est pas ; un secret de
  plus sur le serveur ; un fichier de données écrasé par le déploiement.

## Approches considérées

1. **Enregistrement sur le serveur (PHP)** — retenue. En ligne immédiatement, aucun secret
   ajouté. En contrepartie, `public/tools.json` du dépôt n'est plus la source de vérité (il ne
   sert plus que de données de départ) et l'historique n'est pas dans git.
2. Commit GitHub depuis PHP : historique git, mais jeton en écriture sur le VPS et 1 à 2 min de
   délai.
3. Export manuel clarifié : aucune infra, mais publier reste une corvée.

## Stockage (choix de Claude)

- Fichier de données : `/srv/www/soratix.fr-data/tools.json`, **hors** du dossier du site.
  Conséquences : pas servi par Caddy, jamais touché par le `rsync --delete` du déploiement (la clé
  de la CI est limitée par rrsync à `/srv/www/soratix.fr`), et autorisé par l'`open_basedir` de
  PHP-FPM (`/srv/www/`). Chemin modifiable par une clé `data_dir` dans `config.php`.
- Mise en place une fois sur le VPS :
  `sudo install -d -o www-data -g www-data -m 750 /srv/www/soratix.fr-data` (documenté dans
  `docs/deploiement.md`).
- Tant que le fichier n'existe pas, la lecture renvoie le `tools.json` déployé avec le site : le
  premier enregistrement crée le fichier.
- Écriture atomique (fichier temporaire puis `rename`), sous verrou. Avant d'écrire, la version
  en place est copiée dans `backups/tools-AAAAMMJJ-HHMMSS.json` ; on garde les 30 dernières.

## API (choix de Claude)

- `GET /api/hub/data.php` — public, renvoie le JSON des créations (fichier de données, sinon
  `tools.json` du site).
- `POST /api/hub/save.php` — réservé à la session Discord de l'admin (`discord_current_user()`).
  Exige `Content-Type: application/json` et un en-tête `Origin` égal à `site_url` (protection
  CSRF, en plus du cookie `SameSite=Lax`). Valide tout côté serveur avant d'écrire : structure,
  types, longueurs maximales, statut parmi `live|dev|planned`, URLs en `https://`, clés de
  catégorie en slug et uniques, chaque création rattachée à une catégorie existante, icône =
  icône intégrée ou SVG en `data:image/svg+xml` de 100 Ko max. Renvoie les données enregistrées
  ou une erreur précise.
- Les deux scripts réutilisent `api/discord/bootstrap.php` (session, config, réponses JSON).

## Site public

- `loadHubData()` lit `/api/hub/data.php` ; en cas d'échec (par exemple `pnpm dev`, où PHP n'est
  pas servi), il se rabat sur `/tools.json`.
- Plus aucune lecture ni écriture du `localStorage` (l'ancienne clé est effacée au passage, pour
  ne pas laisser de données périmées dans le navigateur de l'admin).

## Page admin (validée par Soratix)

Une seule page, sans onglets :

- En-tête : titre, compte Discord connecté, Déconnexion, lien vers le site.
- **Créations** : une ligne par création (nom, catégorie, statut, « privée » si masquée) avec
  « Modifier » et « Retirer ». Un bouton « Nouvelle création » ouvre le formulaire.
- **Formulaire** : nom, description, adresse (sous-domaine *ou* URL complète), catégorie, statut,
  technologies, lien du repo, case « visible sur le site ». Le domaine de l'icône est rangé dans
  « Options avancées » et se déduit de l'adresse s'il est laissé vide.
- **Catégories** : bloc compact. Nom + icône (intégrée ou SVG importé). L'identifiant est créé
  à partir du nom, sans champ à remplir, et ne change plus ensuite. Suppression seulement si
  aucune création ne l'utilise.
- **Enregistrement (choix de Claude)** : chaque action enregistre tout de suite sur le serveur
  (valider le formulaire, retirer une création, ajouter / modifier / supprimer une catégorie).
  Pas d'état « non enregistré » à surveiller. Message clair après chaque action : « Enregistré,
  en ligne » ou l'erreur du serveur ; en cas d'erreur, l'admin recharge les données du serveur
  pour ne jamais afficher un état qui n'existe pas en ligne.
- Retirer une création demande une confirmation.
- Disparaissent : onglet Données, export / import JSON, « Réinitialiser depuis tools.json ».

## Ce qui reste au constructeur

Mise en forme exacte (rester dans le style du site, classes existantes), messages d'erreur,
découpage en composants si `AdminView.vue` reste trop long.

## Vérification

Build de production servi localement par `php -S` avec un `config.php` de test et une session
simulée, pour tester lecture, enregistrement, refus sans session, refus d'Origin étranger et
validation. Rien n'est poussé sur `main` sans accord.

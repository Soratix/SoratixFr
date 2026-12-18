# Déploiement de soratix.fr

Le site est hébergé sur le VPS (`ssh vps`), servi par le Caddy frontal (dépôt `Sites/vps-infra`) :

- fichiers statiques (build Vite) et API PHP de connexion Discord dans `/srv/www/soratix.fr` ;
- `www.soratix.fr` redirige vers `soratix.fr` ;
- `https://soratix.fr/ffxiv/repo.json` redirige vers le `repo.json` du dépôt GitHub ActionLangSwap
  (ancienne URL du repo Dalamud, gérée dans le Caddyfile du frontal).

Un push sur `main` (ou un lancement manuel dans l'onglet **Actions**) compile le site et
l'envoie sur le VPS par `rsync` sur SSH (`.github/workflows/deploy.yml`).

Le seul fichier **jamais** envoyé ni supprimé par le déploiement :

| Fichier sur le VPS       | Contenu                       | Déposé              |
| ------------------------ | ----------------------------- | ------------------- |
| `api/discord/config.php` | identifiants Discord (secret) | à la main, une fois |

Les créations et catégories modifiées depuis `/admin` ne sont pas dans le dépôt : elles sont
enregistrées sur le VPS, dans `/srv/www/soratix.fr-data/` (voir « Données de l'admin »).

## Mise en place (une fois)

Prérequis : l'installation de `Sites/vps-infra` (Caddy, PHP-FPM, dossier `/srv/www/soratix.fr`).

### 1. Clé SSH dédiée à la CI (sur le PC, Git Bash)

```bash
ssh-keygen -t ed25519 -N "" -C "github-actions soratix.fr" -f ~/.ssh/soratixfr-deploy
cat ~/.ssh/soratixfr-deploy.pub
```

### 2. Autoriser cette clé sur le VPS, limitée au dossier du site

Depuis le PC (Git Bash), ajouter la clé à `~/.ssh/authorized_keys` de `soratix` sur le VPS,
**sur sa propre ligne** (le `sed` ajoute d'abord un retour à la ligne final s'il manque : sans lui,
la clé serait collée à la ligne précédente et les deux clés deviendraient inutilisables) :

```bash
echo "command=\"/usr/bin/rrsync /srv/www/soratix.fr\",restrict $(cat ~/.ssh/soratixfr-deploy.pub)" |
  ssh vps 'sed -i -e "\$a\\" ~/.ssh/authorized_keys && cat >> ~/.ssh/authorized_keys'
```

La ligne ajoutée a cette forme :

```text
command="/usr/bin/rrsync /srv/www/soratix.fr",restrict ssh-ed25519 AAAA… github-actions soratix.fr
```

(`ssh-ed25519 AAAA… github-actions soratix.fr` = le contenu de `soratixfr-deploy.pub`.) Avec
`command=` et `restrict`, cette clé ne peut **que** faire un rsync dans `/srv/www/soratix.fr` :
ni shell, ni accès au reste du VPS, ni redirection de ports.

Empreinte du serveur, pour que la CI vérifie qu'elle parle bien au VPS (sur le VPS, remplacer
`IP_DU_VPS`) :

```bash
echo "IP_DU_VPS $(cut -d' ' -f1,2 /etc/ssh/ssh_host_ed25519_key.pub)"
```

### 3. Secrets GitHub

Dépôt SoratixFr → Settings → Secrets and variables → Actions :

| Secret            | Valeur                                                    |
| ----------------- | --------------------------------------------------------- |
| `VPS_HOST`        | IP du VPS                                                 |
| `VPS_USER`        | `soratix`                                                 |
| `VPS_SSH_KEY`     | contenu **complet** de `~/.ssh/soratixfr-deploy` (privée) |
| `VPS_KNOWN_HOSTS` | la ligne affichée à l'étape 2                             |

Supprimer les anciens secrets `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`. La clé privée peut
ensuite être supprimée du PC : elle n'est utile qu'à GitHub (en cas de perte, en refaire une).

### 4. Premier déploiement et fichiers manuels

1. Onglet **Actions** → « Deploy to VPS » → **Run workflow**.
2. Depuis le PC (Git Bash, à la racine du dépôt) :

   ```bash
   scp public/api/discord/config.php vps:/srv/www/soratix.fr/api/discord/
   ```

3. Sur le VPS : `chmod 640 /srv/www/soratix.fr/api/discord/config.php`.

Le `redirect_uri` de `config.php` (`https://soratix.fr/api/discord/callback.php`) ne change pas :
rien à modifier dans le Discord Developer Portal.

### 5. Dossier des données de l'admin

Sur le VPS (une fois) : dossier **à côté** du site, où seul PHP (`www-data`) peut écrire.

```bash
sudo install -d -o www-data -g www-data -m 750 /srv/www/soratix.fr-data
```

Hors de `/srv/www/soratix.fr` : Caddy ne le sert pas et le déploiement (`rsync --delete`) n'y
touche jamais. Un autre emplacement se règle avec la clé `data_dir` de `config.php`.

## Données de l'admin

- `/srv/www/soratix.fr-data/tools.json` : créations et catégories affichées sur le site, écrites
  par `api/hub/save.php` à chaque enregistrement dans `/admin`. Lues par `api/hub/data.php`.
- Tant que ce fichier n'existe pas (ou s'il est illisible), le site affiche le `tools.json` du
  dépôt (`public/tools.json`), qui ne sert plus que de données de départ.
- `/srv/www/soratix.fr-data/backups/` : la version précédente à chaque enregistrement
  (`tools-AAAAMMJJ-HHMMSS.json`, heure de PHP, UTC par défaut), les 7 dernières sont gardées.

Revenir à une sauvegarde (sur le VPS) :

```bash
ls /srv/www/soratix.fr-data/backups/
sudo -u www-data cp /srv/www/soratix.fr-data/backups/tools-AAAAMMJJ-HHMMSS.json /srv/www/soratix.fr-data/tools.json
```


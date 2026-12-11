# Flash FM — site autonome (sans WordPress)

Site de **Flash FM 107.2 FM — Couvin · Chimay**, repris du layout autonome d'UpRadio (branche `vibe/upradio-site-standalone-9f75aa`) et rebrandé aux couleurs de Flash FM (rouge `#B00020` / gris anthracite `#1F1F23`, logo `assets/logo-flashfm.png`).

## Déploiement (Virtualmin)

1. Copier le contenu de ce dépôt dans le `public_html` du domaine (Apache + PHP 8.x, FPM recommandé).
2. Le dossier `data/` est créé automatiquement au premier lancement (stockage JSON, verrou `flock`) et est protégé par un `.htaccess`. Optionnel : déplacer `data/` hors de la racine web via un fichier `config.php` contenant `<?php define('FREG_DATA_DIR', dirname(__DIR__) . '/flashfm-data');`.
3. Premier lancement : les données de départ sont seedées automatiquement (grille et émissions issues de flashfmlaradio.be/emissions, compte admin par défaut).

## Administration

- URL : `/admin.php` — compte par défaut `admin` / `flashfm107.2` (à changer dans « Utilisateurs »).
- Gestion : actus (avec podcasts audio), grille des programmes, émissions, équipe, partenaires, pages, player, textes du site.
- **Horoscope et Agenda désactivables** : dans « Textes du site », cases « Afficher la page Horoscope » et « Afficher la page Agenda » (désactivées par défaut pour l'instant). Quand une page est désactivée, elle n'apparaît plus dans le menu Services ni en pied de page, la section accueil est masquée et l'URL renvoie 404.

## Player (un seul stream)

- Flux : `http://flashfm.ice.infomaniak.ch/flashfm-128.mp3` (montage Icecast `flashfm-128.mp3`), réglable dans Admin → « Player & radios ».
- **Titre en cours de diffusion** : lu dans les métadonnées ICY du flux Icecast, via `https://flashfm.ice.infomaniak.ch/status-json.xsl` (champ `title`/`artist` du montage `flashfm-128.mp3`), mis en cache ~8 s et affiché dans le player, le bandeau « EN DIRECT » et le hero.
- **Historique « Trouver ce titre » / page Historique 48h** : lus dans `player.playlist_url` (URL `https://…` ou chemin local, ex. `data/playlist.json`) — format tableau d'objets `{ "station", "artist", "title", "played_at", "duration" }`. Bouton « Tester » dans l'admin pour vérifier la source.
- Pochette du titre en cours : lookup automatique iTunes/Deezer (`lookup_art`), mise en cache 12 h.

## Agenda

La page **Agenda** lit le fichier `/opt/agenda/events.json` (chemin surchargeable via `AGENDA_FILE` dans `config.php`).

## Horoscope du jour

Page `/horoscope` qui reprend chaque jour l'article publié chez le partenaire (par défaut `https://sergeducas.be`, modifiable dans « Textes du site »), via l'API REST WordPress, avec cache 30 min.

## Concours, preroll publicitaire, layout saisonnier « fêtes », comptes annuels (PDF)

Fonctionnalités identiques au site UpRadio d'origine (voir admin) : concours multiples avec participations par e-mail, spots preroll en rotation avant le direct, layout festif activable en un clic, PDF des comptes annuels publié dans les mentions légales.

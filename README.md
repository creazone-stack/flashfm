# Flash FM — site autonome (sans WordPress)

Site de **Flash FM 107.2 FM — Couvin · Chimay**, repris du layout autonome d'UpRadio (branche `vibe/upradio-site-standalone-9f75aa`) et rebrandé aux couleurs de Flash FM (rouge `#B00020` / gris anthracite `#1F1F23`, logo `assets/logo-flashfm.png`).

## Déploiement (Virtualmin)

1. Copier le contenu de ce dépôt dans le `public_html` du domaine (Apache + PHP 8.x, FPM recommandé).
2. Le dossier `data/` est créé automatiquement au premier lancement (stockage JSON, verrou `flock`) et est protégé par un `.htaccess`. Optionnel : déplacer `data/` hors de la racine web via un fichier `config.php` contenant `<?php define('FREG_DATA_DIR', dirname(__DIR__) . '/flashfm-data');`.
3. Premier lancement : les données de départ sont seedées automatiquement (grille et émissions issues de flashfmlaradio.be/emissions, compte admin par défaut).

## Illustrations (uploads/)

Les illustrations déposées dans `uploads/` sont associées automatiquement par nom de fichier :
`emission-<slug>.<ext>` pour les émissions (grille), `animateur-<slug>.<ext>` pour les photos d'animateurs,
`couverture-*.png` comme illustration de la page Publicité, `banner-*.jpg` comme fond du hero.

## Administration

- URL : `/admin.php` — compte par défaut `admin` / `flashfm107.2` (à changer dans « Utilisateurs »).
- Gestion : **articles / podcasts** (chaque article embarque un fichier audio), grille des programmes, émissions, équipe, partenaires, pages, player, textes du site.
- **Uploads indépendants avec barre de progression** (podcast MP3 jusqu’à 60 Mo via `action=upload_audio`, image à la une 5 Mo via `action=upload_image`) : XHR + réponse JSON, pré-contrôle de taille côté client, champ fichier vidé après succès (pas de double envoi), repli sur l’upload classique au submit si JS indisponible. Si le POST dépasse `post_max_size`, l’API répond **413 JSON** avec l’explication au lieu d’une erreur muette. Limites PHP : `.user.ini` (FPM) et `php_value` dans `.htaccess` (mod_php) montées à 64M/70M.
- **Layout** : switch thème sombre/clair + thème de Noël (neige, 🎄, bannière personnalisée, couleur d'accent).
- **Notifications (SMTP)** : hôte, port, chiffrement (STARTTLS/SSL/aucun), login, mot de passe, adresse/nom d'envoi + bouton de test vers une destination choisie. Utilisé par tous les envois de mail du site.
- **Horoscope et Agenda désactivables** : dans « Textes du site », cases « Afficher la page Horoscope » et « Afficher la page Agenda » (désactivées par défaut pour l'instant). Quand une page est désactivée, elle n'apparaît plus dans le menu Services ni en pied de page, la section accueil est masquée et l'URL renvoie 404.

## Player (un seul stream)

- Flux : `http://flashfm.ice.infomaniak.ch/flashfm-128.mp3` (montage Icecast `flashfm-128.mp3`), réglable dans Admin → « Player & radios ».
- **Titre en cours de diffusion** : lu d'abord dans les métadonnées ICY Icecast (`https://flashfm.ice.infomaniak.ch/status-json.xsl`, montage `flashfm-128.mp3`), puis, si le serveur ne les expose pas, **directement dans le flux audio** (`stream_audio_metadata()` : tag ID3 embarqué dans le MP3 — TIT2/TPE1 — ou bloc ICY `StreamTitle`), mis en cache 5 s et affiché dans le player, le bandeau « EN DIRECT » et le hero.
- **Historique « Trouver ce titre » / page Historique 48h** : lus dans `player.playlist_url` (URL `https://…` ou chemin local, ex. `data/playlist.json`) — format tableau d'objets `{ "station", "artist", "title", "played_at", "duration" }`. Bouton « Tester » dans l'admin pour vérifier la source.
- Pochette du titre en cours : lookup automatique iTunes/Deezer (`lookup_art`), mise en cache 12 h.

## Agenda

La page **Agenda** lit le fichier `/opt/agenda/events.json` (chemin surchargeable via `AGENDA_FILE` dans `config.php`).

## Horoscope du jour

Page `/horoscope` qui reprend chaque jour l'article publié chez le partenaire (par défaut `https://sergeducas.be`, modifiable dans « Textes du site »), via l'API REST WordPress, avec cache 30 min.

## Concours, preroll publicitaire, layout saisonnier « fêtes », comptes annuels (PDF)

Fonctionnalités identiques au site UpRadio d'origine (voir admin) : concours multiples avec participations par e-mail, spots preroll en rotation avant le direct, layout festif activable en un clic, PDF des comptes annuels publié dans les mentions légales.

<?php
/**
 * Flash FM — site autonome (sans WordPress)
 * lib.php : stockage JSON, auth, helpers, seed, proxy API streaming.
 */

error_reporting( E_ALL );
ini_set( 'display_errors', '0' );
date_default_timezone_set( 'Europe/Brussels' );

define( 'SITE_ROOT', __DIR__ );
// config.php optionnel (non versionné) : permet de déplacer data/ hors de la racine web
//   <?php define('FREG_DATA_DIR', dirname(__DIR__) . '/flashfm-data');
if ( is_file( __DIR__ . '/config.php' ) ) {
	require_once __DIR__ . '/config.php';
}
if ( ! defined( 'DATA_DIR' ) )   { define( 'DATA_DIR', defined( 'FREG_DATA_DIR' ) ? FREG_DATA_DIR : SITE_ROOT . '/data' ); }
if ( ! defined( 'UPLOAD_DIR' ) ) { define( 'UPLOAD_DIR', SITE_ROOT . '/uploads' ); }
if ( ! defined( 'CACHE_DIR' ) )  { define( 'CACHE_DIR', DATA_DIR . '/cache' ); }
if ( ! defined( 'AGENDA_FILE' ) ) { define( 'AGENDA_FILE', '/opt/agenda/events.json' ); }

foreach ( array( DATA_DIR, UPLOAD_DIR, CACHE_DIR ) as $dir ) {
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir, 0775, true );
	}
}

/* ============================================================
 * Stockage JSON (fichiers data/*.json, verrou flock)
 * ============================================================ */
function store_path( $name ) {
	return DATA_DIR . '/' . preg_replace( '/[^a-z0-9_\-]/i', '', $name ) . '.json';
}
function store_load( $name, $default = array() ) {
	$path = store_path( $name );
	if ( ! is_file( $path ) ) {
		return $default;
	}
	$fp = fopen( $path, 'r' );
	if ( ! $fp ) {
		return $default;
	}
	flock( $fp, LOCK_SH );
	$raw = stream_get_contents( $fp );
	flock( $fp, LOCK_UN );
	fclose( $fp );
	$data = json_decode( (string) $raw, true );
	return is_array( $data ) ? $data : $default;
}
function store_save( $name, $data ) {
	$path = store_path( $name );
	$fp = fopen( $path, 'c' );
	if ( ! $fp ) {
		return false;
	}
	flock( $fp, LOCK_EX );
	ftruncate( $fp, 0 );
	fwrite( $fp, json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) );
	flock( $fp, LOCK_UN );
	fclose( $fp );
	return true;
}

/* ============================================================
 * Helpers généraux
 * ============================================================ */
function e( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function base_url() {
	$https = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] );
	$scheme = $https ? 'https' : 'http';
	$host = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : 'localhost';
	$dir = rtrim( str_replace( '\\', '/', dirname( $_SERVER['SCRIPT_NAME'] ?? '/' ) ), '/' );
	return $scheme . '://' . $host . ( '/' === $dir ? '' : $dir );
}
function url( $path = '' ) {
	$path = '/' . ltrim( $path, '/' );
	return base_url() . ( '/' === $path ? '' : $path );
}
function asset( $file ) { return url( 'assets/' . $file ); }
function upload_url( $file ) { return url( 'uploads/' . rawurlencode( $file ) ); }

/* Comptes annuels (PDF, obligation CSA) : nom de fichier fixe dans uploads/ (servi tel quel, data/ restant bloqué). */
function comptes_pdf_name() { return 'comptes-annuels.pdf'; }
function comptes_pdf_path() { return UPLOAD_DIR . '/' . comptes_pdf_name(); }
function comptes_pdf_info() {
	$p = comptes_pdf_path();
	if ( is_file( $p ) && is_readable( $p ) ) {
		return array(
			'size'  => (int) filesize( $p ),
			'mtime' => (int) filemtime( $p ),
			'url'   => upload_url( comptes_pdf_name() ),
		);
	}
	return null;
}
function redirect( $path ) {
	header( 'Location: ' . ( 0 === strpos( $path, 'http' ) ? $path : url( ltrim( $path, '/' ) ) ) );
	exit;
}
function slugify( $s ) {
	$s = iconv( 'UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $s );
	$s = strtolower( trim( preg_replace( '/[^a-zA-Z0-9]+/', '-', (string) $s ), '-' ) );
	return '' === $s ? 'item' : $s;
}
function now_ts() { return time(); }
function fmt_date( $ts ) { return date( 'd/m/Y', $ts ); }
function fmt_duration( $secs ) { $secs = max( 0, (int) $secs ); return $secs >= 3600 ? gmdate( 'H:i:s', $secs ) : gmdate( 'i:s', $secs ); }

/* ============================================================
 * Sessions, CSRF, auth
 * ============================================================ */
function site_session_start() {
	if ( session_status() === PHP_SESSION_NONE ) {
		session_name( 'FREGSITE' );
		session_start();
	}
}
function csrf_token() {
	site_session_start();
	if ( empty( $_SESSION['csrf'] ) ) {
		$_SESSION['csrf'] = bin2hex( random_bytes( 16 ) );
	}
	return $_SESSION['csrf'];
}
function csrf_field() {
	return '<input type="hidden" name="csrf" value="' . e( csrf_token() ) . '">';
}
function csrf_check() {
	site_session_start();
	return ! empty( $_POST['csrf'] ) && ! empty( $_SESSION['csrf'] ) && hash_equals( $_SESSION['csrf'], (string) $_POST['csrf'] );
}
function current_user() {
	site_session_start();
	if ( empty( $_SESSION['uid'] ) ) {
		return null;
	}
	foreach ( store_load( 'users', array() ) as $u ) {
		if ( (int) $u['id'] === (int) $_SESSION['uid'] ) {
			return $u;
		}
	}
	return null;
}
function require_login() {
	if ( ! current_user() ) {
		redirect( 'admin.php?section=login' );
	}
}
function require_admin() {
	$u = current_user();
	if ( ! $u ) {
		redirect( 'admin.php?section=login' );
	}
	if ( 'admin' !== $u['role'] ) {
		http_response_code( 403 );
		echo 'Accès réservé aux administrateurs.';
		exit;
	}
}
function do_login( $username, $password ) {
	foreach ( store_load( 'users', array() ) as $u ) {
		if ( strtolower( $u['username'] ) === strtolower( $username ) && password_verify( $password, $u['hash'] ) ) {
			site_session_start();
			session_regenerate_id( true );
			$_SESSION['uid'] = (int) $u['id'];
			return true;
		}
	}
	return false;
}

/* ============================================================
 * Seed : contenu Flash FM (grille & émissions flashfmlaradio.be) + compte admin par défaut
 * ============================================================ */
function seed_if_empty() {
	if ( is_file( store_path( 'settings' ) ) ) {
		return;
	}
	store_save( 'users', array(
		array(
			'id'       => 1,
			'username' => 'admin',
			'hash'     => password_hash( 'flashfm107.2', PASSWORD_DEFAULT ),
			'role'     => 'admin',
			'created'  => now_ts(),
		),
	) );

	$settings = array(
		'site_name'     => 'Flash FM',
		'site_slogan'   => 'La bande son de votre région !',
		'hero_title'    => 'Couvin · Chimay, en direct !',
		'hero_slogan'   => 'Flash FM 107.2 FM — Couvin & Chimay : le meilleur de la musique, les infos locales et les rendez-vous de votre région, en direct et sur le net.',
		'logo_url'      => 'assets/logo-flashfm.png',
		'hero_img'      => '',
		'img_dancefloor'=> '',
		'img_animateur' => '',
		'img_pub'       => '',
		'address'       => 'Flash FM — 107.2 FM — Couvin · Chimay',
		'address2'      => '',
		'phone'         => '',
		'phone2'        => '',
		'email'         => 'contact@flashfmlaradio.be',
		'pub_contact'   => 'contact@flashfmlaradio.be',
		'facebook'      => 'https://www.facebook.com/flashfmlaradio/',
		'facebook_dfs'  => '',
		'mail_to'       => 'contact@flashfmlaradio.be',
		'mail_publicite'  => 'contact@flashfmlaradio.be',
		'mail_partenariat' => 'contact@flashfmlaradio.be',
		'bloc_dancefloor_kicker' => 'Tous les jours',
		'bloc_dancefloor_title'  => 'Flash FM',
		'bloc_dancefloor_text'   => 'Le meilleur de la musique sur Flash FM 107.2 FM : hits, nouveautés et grands classiques, en direct de Couvin et Chimay.',
		'bloc_animateur_title'   => 'Devient animateur sur Flash FM',
		'bloc_animateur_text'   => 'Rejoins l’équipe de Flash FM, bénéficie d’un encadrement et anime ta propre émission depuis nos studios.',
		'bloc_animateur_mail'    => 'contact@flashfmlaradio.be',
		'bandeau_pub_title'      => 'Boostez la visibilité de votre activité !',
		'bandeau_pub_text'       => 'La radio reste le seul et unique moyen de toucher en même temps un maximum de personnes. Campagne courte ou de notoriété : nous construisons ensemble la stratégie qui maximise votre impact.',
		'marquee_text'  => 'EN DIRECT 107.2 FM|Flash FM|Couvin · Chimay|Infos locales · Musique · Hits',
		'actus_fallback'         => 'Retrouvez les infos sur Flash FM : en direct sur 107.2 FM (Couvin · Chimay) et sur flashfmlaradio.be.',
		'horoscope_enabled'      => 0,
		'agenda_enabled'         => 0,
		'horoscope_source'       => 'https://sergeducas.be',
		'fete_enabled'           => 0,
		'fete_label'             => '🎄 Joyeuses fêtes 2026 — 2027 ! 🎁',
		'fete_accent'            => '#B00020',
		'player'        => array(
			'server_base'  => '',
			'icecast_url'  => 'https://flashfm.ice.infomaniak.ch/status-json.xsl',
			'refresh'      => 10,
			'cast_enabled' => 1,
			'ajax_nav'     => 1,
			'playlist_url' => DATA_DIR . '/playlist.json',
			'stations'     => array(
				array( 'name' => 'Flash FM', 'slug' => 'flashfm', 'freq' => '107.2 FM', 'stream_url' => 'http://flashfm.ice.infomaniak.ch/flashfm-128.mp3', 'mount' => 'flashfm-128.mp3', 'color' => '#B00020', 'accent' => '#1F1F23', 'logo_url' => 'assets/logo-flashfm.png', 'enabled' => 1 ),
			),
		),
	);
	store_save( 'settings', $settings );

	$posts = array(
		array(
			'id' => 1, 'slug' => 'bienvenue-sur-flashfm', 'title' => 'Bienvenue sur le nouveau site de Flash FM !',
			'date' => now_ts(),
			'excerpt' => 'Flash FM, la bande son de votre région : écoutez-nous sur 107.2 FM à Couvin et Chimay.',
			'content' => '<p>Bienvenue sur le nouveau site de Flash FM, la bande son de votre région ! Retrouvez ici toute l’actualité, la grille des programmes et notre équipe d’animateurs.</p><p>Écoutez-nous en direct sur <strong>107.2 FM</strong> (Couvin · Chimay) et en webradio sur www.flashfmlaradio.be.</p>',
			'image' => '',
			'audio' => '',
			'audio_duration' => 0,
			'created' => now_ts(),
		),
	);
	store_save( 'posts', $posts );

	$animateurs = array(
		array( 'id' => 1, 'slug' => 'gil',                 'name' => 'Gil',                'role' => 'Animateur',  'bio' => 'Le drive (lun–ven 10h–12h) et Flash Indé (lun–ven 18h–18h30).', 'photo' => '' ),
		array( 'id' => 2, 'slug' => 'severine',            'name' => 'Séverine',           'role' => 'Animatrice', 'bio' => 'Le 12/14 (lun–ven 12h–14h).', 'photo' => '' ),
		array( 'id' => 3, 'slug' => 'charles',             'name' => 'Charles',            'role' => 'Animateur',  'bio' => 'La matinale du dimanche (10h–12h), Le 17/18 (sam 17h–18h) et 100% dance (sam 18h–19h).', 'photo' => '' ),
		array( 'id' => 4, 'slug' => 'philippe-dujardin',   'name' => 'Philippe Dujardin',  'role' => 'Animateur',  'bio' => 'Le 16/18 (lun–ven 16h–18h).', 'photo' => '' ),
		array( 'id' => 5, 'slug' => 'jihem',               'name' => 'Jihem',              'role' => 'Animateur',  'bio' => 'Pop Rock Time (dim 17h–18h).', 'photo' => '' ),
		array( 'id' => 6, 'slug' => 'fred-macnzo',         'name' => 'Fred Macnzo',        'role' => 'DJ',         'bio' => 'Fred Macnzo (dim 18h–19h) : Electronic Reworks.', 'photo' => '' ),
		array( 'id' => 7, 'slug' => 'olivier-pregardien',  'name' => 'Olivier Prégardien', 'role' => 'Animateur',  'bio' => 'Génération vinyle, l’émission (sam 21h–24h).', 'photo' => '' ),
		array( 'id' => 8, 'slug' => 'alex',                 'name' => 'Alex',               'role' => 'Animateur',  'bio' => '', 'photo' => '' ),
		array( 'id' => 9, 'slug' => 'gerald',               'name' => 'Gérald',             'role' => 'Animateur',  'bio' => '', 'photo' => '' ),
		array( 'id' => 10, 'slug' => 'renaud',              'name' => 'Renaud',             'role' => 'Animateur',  'bio' => '', 'photo' => '' ),
		array( 'id' => 11, 'slug' => 'olivier',             'name' => 'Olivier',            'role' => 'Animateur',  'bio' => '', 'photo' => '' ),
	);
	store_save( 'animateurs', $animateurs );

	$emissions = array(
		array( 'id' => 1,  'slug' => 'le-drive',               'name' => 'Le drive',                       'description' => 'Gil vous accompagne en musique et vous donne un max de bonne humeur, du lundi au vendredi de 10h à 12h.', 'image' => '', 'animateur_id' => 1 ),
		array( 'id' => 2,  'slug' => 'le-12-14-avec-severine',  'name' => 'Le 12/14 avec Séverine',         'description' => 'Bons plans de la région, infos, people, ciné, radars, horoscope… du lundi au vendredi de 12h à 14h.', 'image' => '', 'animateur_id' => 2 ),
		array( 'id' => 3,  'slug' => 'le-16-18',                'name' => 'Le 16/18',                       'description' => 'Toute la bonne humeur de Philippe Dujardin, du lundi au vendredi de 16h à 18h.', 'image' => '', 'animateur_id' => 4 ),
		array( 'id' => 4,  'slug' => 'flash-inde',             'name' => 'Flash Indé',                     'description' => 'À la découverte des nouveaux talents, du lundi au vendredi de 18h à 18h30 avec Gil Vasa.', 'image' => '', 'animateur_id' => 1 ),
		array( 'id' => 5,  'slug' => 'la-matinale-du-dimanche', 'name' => 'La matinale du dimanche',        'description' => 'Infos, météo, horoscope… pour bien démarrer la journée avec Charles, le dimanche de 10h à 12h.', 'image' => '', 'animateur_id' => 3 ),
		array( 'id' => 6,  'slug' => 'le-zoom-region',          'name' => 'Le zoom région',                 'description' => 'Toutes les infos de la région tous les samedis de 10h à 12h. Envoyez vos infos à contact@flashfmlaradio.be.', 'image' => '', 'animateur_id' => 0 ),
		array( 'id' => 7,  'slug' => 'flash-back',              'name' => 'flash-back',                     'description' => 'Les grands hits des années 80, 90… le samedi de 14h à 16h.', 'image' => '', 'animateur_id' => 0 ),
		array( 'id' => 8,  'slug' => 'top-of-the-pop',          'name' => 'Top of the pop',                 'description' => 'Les meilleurs titres pop et dance des années 70 à 90, le samedi de 16h à 17h.', 'image' => '', 'animateur_id' => 0 ),
		array( 'id' => 9,  'slug' => 'le-17-18-avec-charles',   'name' => 'Le 17/18 avec Charles',           'description' => 'Toute la musique que vous aimez le samedi de 17h à 18h avec Charles (puis 100% dance à 18h).', 'image' => '', 'animateur_id' => 3 ),
		array( 'id' => 10, 'slug' => '100-dance',               'name' => '100% dance',                     'description' => 'Le warm up du samedi soir : les meilleurs morceaux dance, de 18h à 19h avec Charles.', 'image' => '', 'animateur_id' => 3 ),
		array( 'id' => 11, 'slug' => 'generation-vinyle',       'name' => 'Génération vinyle, l’émission',   'description' => 'Le meilleur des années 80 pendant 3 heures, le samedi de 21h à 24h avec Olivier Prégardien.', 'image' => '', 'animateur_id' => 7 ),
		array( 'id' => 12, 'slug' => 'pop-rock-time',           'name' => 'Pop Rock Time',                  'description' => 'Le meilleur de la pop et du rock, le dimanche de 17h à 18h avec Jihem.', 'image' => '', 'animateur_id' => 5 ),
		array( 'id' => 13, 'slug' => 'fred-macnzo',            'name' => 'Fred Macnzo',                    'description' => 'Un mix de 60 minutes consacré aux Electronic Reworks, le dimanche de 18h à 19h.', 'image' => '', 'animateur_id' => 6 ),
		array( 'id' => 14, 'slug' => 'non-stop-musique',       'name' => 'Non-stop musique',               'description' => 'Flash FM en continu : la musique ne s’arrête jamais.', 'image' => '', 'animateur_id' => 0 ),
	);
	store_save( 'emissions', $emissions );

	$weekday = array(
		array( '00:00', '10:00', 14 ),
		array( '10:00', '12:00', 1 ),
		array( '12:00', '14:00', 2 ),
		array( '14:00', '16:00', 14 ),
		array( '16:00', '18:00', 3 ),
		array( '18:00', '18:30', 4 ),
		array( '18:30', '24:00', 14 ),
	);
	$grille = array(
		1 => $weekday,
		2 => $weekday,
		3 => $weekday,
		4 => $weekday,
		5 => $weekday,
		6 => array(
			array( '00:00', '10:00', 14 ),
			array( '10:00', '12:00', 6 ),
			array( '12:00', '14:00', 14 ),
			array( '14:00', '16:00', 7 ),
			array( '16:00', '17:00', 8 ),
			array( '17:00', '18:00', 9 ),
			array( '18:00', '19:00', 10 ),
			array( '19:00', '21:00', 14 ),
			array( '21:00', '24:00', 11 ),
		),
		7 => array(
			array( '00:00', '10:00', 14 ),
			array( '10:00', '12:00', 5 ),
			array( '12:00', '17:00', 14 ),
			array( '17:00', '18:00', 12 ),
			array( '18:00', '19:00', 13 ),
			array( '19:00', '24:00', 14 ),
		),
	);
	store_save( 'grille', $grille );

	$partenaires = array();
	store_save( 'partenaires', $partenaires );

	$pages = array(
		'publicite' => array(
			'title' => 'Publicité',
			'intro' => 'Vous souhaitez faire connaître votre entreprise et attirer de nouveaux clients ? Optez pour une campagne publicitaire courte ou de notoriété adaptée à vos besoins. Nous vous accompagnons dans la création d’une stratégie efficace pour maximiser votre impact.',
		),
		'partenariat' => array(
			'title' => 'Devenez ambassadeur de Flash FM !',
			'intro' => 'Vous organisez un événement dans la région de Couvin ou Chimay ? Devenez ambassadeur de la radio : nous parlons de votre événement à l’antenne et sur nos réseaux.',
		),
		'cookies' => array(
			'title' => 'À quoi servent nos cookies ?',
		),
				'mentions-legales' => array(
			'title' => 'Mentions légales',
			'content' => '<p><strong>Éditeur du site :</strong> Flash FM — 107.2 FM — Couvin · Chimay — <a href="mailto:contact@flashfmlaradio.be">contact@flashfmlaradio.be</a> — www.flashfmlaradio.be</p><p><strong>Service de média :</strong> Flash FM, radio indépendante diffusée sur Couvin 107.2 FM et Chimay, ainsi qu’en webradio.</p><p>L’ensemble des contenus (textes, logos, illustrations, musiques diffusées) est protégé par le droit d’auteur. Toute reproduction sans autorisation est interdite.</p><p>Pour toute question : <a href="mailto:contact@flashfmlaradio.be">contact@flashfmlaradio.be</a>.</p>',
		),
		'contact' => array(
			'title' => 'Contact',
		),
		'annonceurs' => array(
			'title' => 'Annonceurs & Partenaires',
			'intro' => 'Merci à nos annonceurs et partenaires qui soutiennent Flash FM !',
		),
	);
	store_save( 'pages', $pages );

	store_save( 'messages', array() );
}

/* ============================================================
 * Accès aux données
 * ============================================================ */
function settings() { return store_load( 'settings', array() ); }
function setting( $key, $default = '' ) { $s = settings(); return isset( $s[ $key ] ) ? $s[ $key ] : $default; }

/* Layout saisonnier « fêtes 2026/2027 » (activable dans Textes du site) */
function fete_active() { return ! empty( setting( 'fete_enabled' ) ); }
function fete_accent() {
	$c = (string) setting( 'fete_accent', '#C8102E' );
	return preg_match( '/^#[0-9a-fA-F]{6}$/', $c ) ? $c : '#C8102E';
}
function fete_label() { $l = trim( (string) setting( 'fete_label', '' ) ); return '' !== $l ? $l : '🎄 Joyeuses fêtes 2026 — 2027 ! 🎁'; }
function player_cfg() { $s = settings(); return isset( $s['player'] ) && is_array( $s['player'] ) ? $s['player'] : array(); }
function posts() { $p = store_load( 'posts', array() ); usort( $p, function ( $a, $b ) { return $b['date'] - $a['date']; } ); return $p; }
function find_post( $slug ) { foreach ( posts() as $p ) { if ( $p['slug'] === $slug ) return $p; } return null; }
function emissions() { return store_load( 'emissions', array() ); }
function find_emission( $id ) { foreach ( emissions() as $em ) { if ( (int) $em['id'] === (int) $id ) return $em; } return null; }
function find_emission_by_name( $name ) { foreach ( emissions() as $em ) { if ( mb_strtolower( $em['name'] ) === mb_strtolower( $name ) ) return $em; } return null; }
function animateurs() { return store_load( 'animateurs', array() ); }
function find_animateur( $id ) { foreach ( animateurs() as $a ) { if ( (int) $a['id'] === (int) $id ) return $a; } return null; }
function find_animateur_slug( $slug ) { foreach ( animateurs() as $a ) { if ( $a['slug'] === $slug ) return $a; } return null; }
function partenaires() { return store_load( 'partenaires', array() ); }
function grille() { $g = store_load( 'grille', array() ); for ( $d = 1; $d <= 7; $d++ ) { if ( ! isset( $g[ $d ] ) ) $g[ $d ] = array(); } ksort( $g ); return $g; }
function pages_cfg() { return store_load( 'pages', array() ); }
function page_cfg( $slug ) { $p = pages_cfg(); return isset( $p[ $slug ] ) ? $p[ $slug ] : array(); }
function messages() { $m = store_load( 'messages', array() ); usort( $m, function ( $a, $b ) { return $b['date'] - $a['date']; } ); return $m; }

/* ============================================================
 * Agenda (/opt/agenda/events.json) — événements à venir
 * ============================================================ */
function station_logo_url( $st ) {
	$logo = isset( $st['logo_url'] ) ? (string) $st['logo_url'] : '';
	if ( '' === $logo && isset( $st['slug'] ) ) {
		$defaults = array( 'flashfm' => 'assets/logo-flashfm.png' );
		if ( isset( $defaults[ $st['slug'] ] ) ) { $logo = $defaults[ $st['slug'] ]; }
	}
	if ( '' !== $logo && ! preg_match( '#^https?://#', $logo ) ) { return url( ltrim( $logo, '/' ) ); }
	return $logo;
}

/* ============================================================
 * Illustrations déposées dans uploads/ (émissions, animateurs,
 * couverture, bannière) : résolution par nom de fichier.
 * ============================================================ */
function uploads_normalize( $s ) {
	$s = remove_accents_local( strtolower( (string) $s ) );
	return preg_replace( '/[^a-z0-9]+/', '', $s );
}
function uploads_find( $prefix, $name ) {
	static $index = null;
	if ( null === $index ) {
		$index = array();
		foreach ( glob( UPLOAD_DIR . '/*' ) ?: array() as $f ) {
			$base = basename( $f );
			if ( preg_match( '/^([a-z]+)-(.+)\.([a-z0-9]+)$/i', $base, $m ) ) {
				$index[ strtolower( $m[1] ) ][ uploads_normalize( $m[2] ) ] = $base;
			}
		}
	}
	if ( empty( $index[ $prefix ] ) ) { return ''; }
	$want = uploads_normalize( $name );
	$aliases = array(
		'emission'   => array(
			'le1214aveceseverine' => '1214severine',
			'le1618'               => 'philippedujardin',
			'le1718aveccharles'    => 'charles1718',
			'poprocktime'          => 'rocktime',
			'100dance'             => 'dancefloor',
		),
		'animateur' => array( 'gil' => 'gilvasa' ),
	);
	if ( isset( $aliases[ $prefix ][ $want ] ) ) { $want = $aliases[ $prefix ][ $want ]; }
	if ( isset( $index[ $prefix ][ $want ] ) ) { return upload_url( $index[ $prefix ][ $want ] ); }
	foreach ( $index[ $prefix ] as $k => $file ) {
		if ( '' !== $want && 0 === strpos( $k, $want ) ) { return upload_url( $file ); }
	}
	return '';
}
function emission_image( $em ) {
	if ( ! empty( $em['image'] ) ) { return $em['image']; }
	return uploads_find( 'emission', isset( $em['slug'] ) ? $em['slug'] : '' );
}
function animateur_photo( $a ) {
	if ( ! empty( $a['photo'] ) ) { return $a['photo']; }
	return uploads_find( 'animateur', isset( $a['slug'] ) ? $a['slug'] : '' );
}
function pub_cover_image() {
	$s = setting( 'img_pub' );
	if ( '' !== $s ) { return $s; }
	foreach ( glob( UPLOAD_DIR . '/couverture-*' ) ?: array() as $f ) { return upload_url( basename( $f ) ); }
	return '';
}
function hero_bg_image() {
	$s = setting( 'hero_img' );
	if ( '' !== $s ) { return $s; }
	foreach ( glob( UPLOAD_DIR . '/banner-*' ) ?: array() as $f ) { return upload_url( basename( $f ) ); }
	return '';
}

function agenda_raw() {
	if ( ! is_file( AGENDA_FILE ) || ! is_readable( AGENDA_FILE ) ) { return array(); }
	$data = json_decode( (string) file_get_contents( AGENDA_FILE ), true );
	if ( ! is_array( $data ) ) { return array(); }
	// Format groupé par commune : { "updated_at": ..., "communes": { "Couvin": [ ...events... ], ... } }
	if ( isset( $data['communes'] ) && is_array( $data['communes'] ) ) {
		$events = array();
		foreach ( $data['communes'] as $commune => $list ) {
			if ( ! is_array( $list ) ) { continue; }
			foreach ( $list as $ev ) {
				if ( is_array( $ev ) && empty( $ev['commune'] ) ) { $ev['commune'] = (string) $commune; }
				$events[] = $ev;
			}
		}
		return $events;
	}
	// Format plat : [ ...events... ]
	return $data;
}
function agenda_upcoming( $limit = 0 ) {
	// À partir de 19h, l'agenda affiché commence au lendemain
	$now_min = (int) date( 'G' ) * 60 + (int) date( 'i' );
	$today = $now_min >= 19 * 60 ? date( 'Y-m-d', strtotime( 'tomorrow' ) ) : date( 'Y-m-d' );
	$out = array();
	foreach ( agenda_raw() as $ev ) {
		if ( empty( $ev['title'] ) || empty( $ev['dates'] ) || ! is_array( $ev['dates'] ) ) { continue; }
		foreach ( $ev['dates'] as $d ) {
			$date = isset( $d['date'] ) ? (string) $d['date'] : '';
			if ( '' !== $date && $date >= $today ) {
				$out[] = array(
					'title'       => (string) $ev['title'],
					'date'        => $date,
					'start'       => isset( $d['start'] ) ? (string) $d['start'] : '',
					'end'         => isset( $d['end'] ) ? (string) $d['end'] : '',
					'commune'     => isset( $ev['commune'] ) ? (string) $ev['commune'] : '',
					'village'     => isset( $ev['village'] ) ? (string) $ev['village'] : '',
					'address'     => isset( $ev['address'] ) ? (string) $ev['address'] : '',
					'link'        => isset( $ev['link'] ) ? (string) $ev['link'] : '',
					'description' => isset( $ev['description'] ) ? (string) $ev['description'] : '',
					'image_url'   => isset( $ev['image_url'] ) ? (string) $ev['image_url'] : '',
				);
			}
		}
	}
	usort( $out, function ( $a, $b ) { return strcmp( $a['date'] . ' ' . $a['start'], $b['date'] . ' ' . $b['start'] ); } );
	return $limit > 0 ? array_slice( $out, 0, $limit ) : $out;
}
function agenda_time_label( $ev ) {
	if ( ! $ev['start'] ) { return ''; }
	if ( '00:00' === $ev['start'] && ( '' === $ev['end'] || '00:00' === $ev['end'] ) ) { return 'Toute la journée'; }
	return $ev['end'] ? $ev['start'] . ' – ' . $ev['end'] : $ev['start'];
}
function agenda_fmt_date( $ev ) {
	$ts = strtotime( $ev['date'] );
	$s = $ts ? date( 'd/m/Y', $ts ) : $ev['date'];
	$all_day = ( '00:00' === $ev['start'] && ( '' === $ev['end'] || '00:00' === $ev['end'] ) );
	if ( $ev['start'] && ! $all_day ) { $s .= ' — ' . $ev['start']; if ( $ev['end'] ) { $s .= ' à ' . $ev['end']; } }
	return $s;
}

function grille_slot_resolved( $slot ) {
	$em = find_emission( $slot[2] );
	return array(
		'start' => $slot[0],
		'end'   => $slot[1],
		'emission' => $em,
	);
}

function h2m( $t ) { $p = explode( ':', $t ); return (int) $p[0] * 60 + (int) $p[1]; }
function current_show() {
	$day = (int) date( 'N' );
	$mins = (int) date( 'G' ) * 60 + (int) date( 'i' );
	$slots = grille();
	$shows = isset( $slots[ $day ] ) ? $slots[ $day ] : array();
	$current = null; $next = null;
	foreach ( $shows as $s ) {
		if ( $mins >= h2m( $s[0] ) && $mins < h2m( $s[1] ) ) { $current = $s; }
		elseif ( h2m( $s[0] ) > $mins && null === $next ) { $next = $s; }
	}
	if ( null === $current && $shows ) { $current = $shows[0]; }
	if ( null === $next && $shows ) { $next = $shows[0]; }
	return array( 'current' => $current, 'next' => $next, 'day' => $day );
}

/* Emoji de secours par émission (comme l'ancien thème) */
function emission_emoji( $name ) {
	$map = array(
		'dj' => '🎧', 'mix' => '🛝', 'vinyle' => '💿', 'nuit' => '🌙', 'sport' => '⚽',
		'dance' => '🕺', 'funk' => '🎷', 'soul' => '🎷', 'chanson' => '🎤', 'tube' => '📼',
		'80' => '📼', 'gold' => '🏆', 'love' => '💛', 'party' => '🎉', 'tekno' => '⚡',
		'remix' => '🔥', 'rock' => '🎸', 'pop' => '✨', 'hit' => '🔥',
	);
	$lower = mb_strtolower( (string) $name );
	foreach ( $map as $needle => $emoji ) {
		if ( false !== mb_strpos( $lower, $needle ) ) { return $emoji; }
	}
	return '🎶';
}

/* ============================================================
 * HTTP sortant + cache fichier (remplace les transients WP)
 * ============================================================ */
function http_get( $url, $timeout = 10 ) {
	if ( function_exists( 'curl_init' ) ) {
		$ch = curl_init( $url );
		curl_setopt_array( $ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => $timeout,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_HTTPHEADER     => array( 'Accept: application/json' ),
		) );
		// Some hosts need a UA
		curl_setopt( $ch, CURLOPT_USERAGENT, 'FlashFM-Site/1.0' );
		$body = curl_exec( $ch );
		$code = curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
		$err  = curl_error( $ch );
		curl_close( $ch );
		if ( false === $body ) { return array( 'error' => $err, 'code' => 0 ); }
		return array( 'code' => (int) $code, 'body' => $body );
	}
	$ctx = stream_context_create( array( 'http' => array( 'timeout' => $timeout, 'header' => 'Accept: application/json' ) ) );
	$body = @file_get_contents( $url, false, $ctx );
	if ( false === $body ) { return array( 'error' => 'fetch failed', 'code' => 0 ); }
	return array( 'code' => 200, 'body' => $body );
}
function cache_get( $key ) {
	$path = CACHE_DIR . '/' . md5( $key ) . '.json';
	if ( ! is_file( $path ) ) { return null; }
	$c = json_decode( (string) file_get_contents( $path ), true );
	if ( ! is_array( $c ) || $c['exp'] < time() ) { return null; }
	return $c['data'];
}
function cache_set( $key, $data, $ttl ) {
	file_put_contents( CACHE_DIR . '/' . md5( $key ) . '.json', json_encode( array( 'exp' => time() + $ttl, 'data' => $data ) ) );
}

function clean_title( $title ) {
	$title = trim( (string) $title );
	if ( '' === $title ) { return ''; }
	$clean = trim( preg_replace( '/\s*\([^)]*\)\s*/', ' ', $title ) );
	$clean = trim( preg_replace( '/\s{2,}/', ' ', $clean ) );
	return '' !== $clean ? $clean : $title;
}

function lookup_art( $artist, $title ) {
	$artist = trim( (string) $artist );
	$title  = trim( (string) $title );
	if ( '' === $title ) { return ''; }
	$key = 'art_' . md5( strtolower( $artist . '|' . $title ) );
	$cached = cache_get( $key );
	if ( null !== $cached ) { return $cached; }
	$bare = clean_title( $title );
	if ( '' === $bare ) { $bare = $title; }
	$norm = function ( $s ) { return strtolower( preg_replace( '/[^a-z0-9]/', '', remove_accents_local( (string) $s ) ) ); };
	$nb = $norm( $bare ); $na = $norm( $artist );
	$art = '';
	$resp = http_get( 'https://itunes.apple.com/search?term=' . rawurlencode( trim( $artist . ' ' . $bare ) ) . '&entity=song&limit=5', 8 );
	if ( 200 === $resp['code'] ) {
		$json = json_decode( $resp['body'], true );
		foreach ( ( isset( $json['results'] ) ? $json['results'] : array() ) as $r ) {
			$t = isset( $r['trackName'] ) ? $r['trackName'] : '';
			$a = isset( $r['artistName'] ) ? $r['artistName'] : '';
			$nt = $norm( $t );
			if ( '' !== $nb && ( false !== strpos( $nt, $nb ) || false !== strpos( $nb, $nt ) )
				&& ( '' === $na || false !== strpos( $norm( $a ), $na ) || false !== strpos( $na, $norm( $a ) ) )
				&& ! empty( $r['artworkUrl100'] ) ) {
				$art = str_replace( '100x100bb', '600x600bb', $r['artworkUrl100'] );
				break;
			}
		}
	}
	if ( '' === $art ) {
		$resp = http_get( 'https://api.deezer.com/search?q=' . rawurlencode( trim( $artist . ' ' . $bare ) ) . '&limit=5', 8 );
		if ( 200 === $resp['code'] ) {
			$json = json_decode( $resp['body'], true );
			foreach ( ( isset( $json['data'] ) ? $json['data'] : array() ) as $r ) {
				$t = isset( $r['title'] ) ? $r['title'] : '';
				$a = isset( $r['artist']['name'] ) ? $r['artist']['name'] : '';
				$nt = $norm( $t );
				if ( '' !== $nb && ( false !== strpos( $nt, $nb ) || false !== strpos( $nb, $nt ) )
					&& ( '' === $na || false !== strpos( $norm( $a ), $na ) || false !== strpos( $na, $norm( $a ) ) )
					&& ! empty( $r['album']['cover_big'] ) ) {
					$art = $r['album']['cover_big'];
					break;
				}
			}
		}
	}
	cache_set( $key, $art, $art ? 12 * 3600 : 6 * 3600 );
	return $art;
}
function remove_accents_local( $s ) {
	if ( function_exists( 'iconv' ) ) {
		$r = iconv( 'UTF-8', 'ASCII//TRANSLIT//IGNORE', $s );
		return false === $r ? $s : $r;
	}
	return $s;
}

/* ============================================================
 * API interne : nowplaying + playlist (proxy AzuraCast / Icecast)
 * ============================================================ */

/* ============================================================
 * Métadonnées « now playing » lues directement dans le flux audio
 * (tag ID3 embarqué dans le MP3 ou bloc ICY StreamTitle).
 * ============================================================ */
function id3_frame_text( $tag, $id ) {
	$pos = 10;
	$len = strlen( $tag );
	while ( $pos + 10 <= $len ) {
		$fid = substr( $tag, $pos, 4 );
		if ( ! preg_match( '/^[A-Z0-9]{4}$/', $fid ) ) { break; }
		$fsz = unpack( 'N', substr( $tag, $pos + 4, 4 ) )[1];
		if ( $fsz <= 0 || $pos + 10 + $fsz > $len ) { break; }
		if ( $fid === $id && $fsz > 1 ) {
			$enc = ord( substr( $tag, $pos + 10, 1 ) );
			$val = substr( $tag, $pos + 11, $fsz - 1 );
			if ( ( 1 === $enc || 2 === $enc ) && function_exists( 'mb_convert_encoding' ) ) {
				$val = mb_convert_encoding( $val, 'UTF-8', 2 === $enc ? 'UTF-16BE' : 'UTF-16' );
			}
			return trim( $val );
		}
		$pos += 10 + $fsz;
	}
	return '';
}
function stream_audio_metadata( $stream_url ) {
	$key = 'streammeta_' . md5( (string) $stream_url );
	$cached = cache_get( $key );
	if ( null !== $cached && is_array( $cached ) ) { return $cached; }
	$out = array( 'title' => '', 'artist' => '', 'server' => '' );
	$p = parse_url( (string) $stream_url );
	if ( empty( $p['host'] ) ) { return $out; }
	$scheme = isset( $p['scheme'] ) ? strtolower( $p['scheme'] ) : 'http';
	$port = ! empty( $p['port'] ) ? (int) $p['port'] : ( 'https' === $scheme ? 443 : 80 );
	$path = isset( $p['path'] ) && '' !== $p['path'] ? $p['path'] : '/';
	if ( ! empty( $p['query'] ) ) { $path .= '?' . $p['query']; }
	$fp = @stream_socket_client( ( 'https' === $scheme ? 'ssl://' : 'tcp://' ) . $p['host'] . ':' . $port, $errno, $errstr, 5 );
	if ( ! $fp ) { cache_set( $key, $out, 10 ); return $out; }
	stream_set_timeout( $fp, 6 );
	fwrite( $fp, "GET {$path} HTTP/1.0\r\nHost: {$p['host']}\r\nUser-Agent: FlashFM-Site/1.0\r\nIcy-MetaData: 1\r\nAccept: */*\r\nConnection: close\r\n\r\n" );
	$headers = '';
	while ( ! feof( $fp ) ) {
		$line = fgets( $fp );
		if ( false === $line ) { break; }
		$headers .= $line;
		if ( "\r\n" === $line || "\n" === $line ) { break; }
	}
	$metaint = 0;
	if ( preg_match( '/icy-metaint:\s*(\d+)/i', $headers, $m ) ) { $metaint = (int) $m[1]; }
	if ( preg_match( '/icy-name:[^\r\n]*/i', $headers, $m ) ) { $out['server'] = trim( preg_replace( '/^icy-name:\s*/i', '', $m[0] ) ); }
	$read = '';
	while ( strlen( $read ) < 65536 && ! feof( $fp ) ) {
		$chunk = fread( $fp, 65536 - strlen( $read ) );
		if ( false === $chunk || '' === $chunk ) { break; }
		$read .= $chunk;
	}
	fclose( $fp );
	// 1) tag ID3v2 embarqué au début du MP3 (titre embarqué dans le fichier)
	if ( 'ID3' === substr( $read, 0, 3 ) && strlen( $read ) > 10 ) {
		$sz = ( ( ord( $read[6] ) & 0x7F ) << 21 ) | ( ( ord( $read[7] ) & 0x7F ) << 14 ) | ( ( ord( $read[8] ) & 0x7F ) << 7 ) | ( ord( $read[9] ) & 0x7F );
		$tag = substr( $read, 0, min( 10 + $sz, strlen( $read ) ) );
		$t = id3_frame_text( $tag, 'TIT2' );
		if ( '' !== $t ) {
			$out['title'] = $t;
			$out['artist'] = id3_frame_text( $tag, 'TPE1' );
		}
	}
	// 2) bloc de métadonnées ICY (StreamTitle='...')
	if ( '' === $out['title'] && $metaint > 0 && strlen( $read ) > $metaint + 1 ) {
		$meta = substr( $read, $metaint + 1 );
		if ( preg_match( "/StreamTitle='([^']*)'/i", $meta, $m ) ) {
			$t = trim( $m[1] );
			if ( '' !== $t ) {
				if ( preg_match( '/^(.*?)\s+-\s+(.+)$/', $t, $mm ) ) { $out['artist'] = trim( $mm[1] ); $t = trim( $mm[2] ); }
				$out['title'] = $t;
			}
		}
	}
	cache_set( $key, $out, 5 );
	return $out;
}

function api_nowplaying( $slug ) {
	$cfg = player_cfg();
	$stations = isset( $cfg['stations'] ) ? $cfg['stations'] : array();
	$station = null;
	foreach ( $stations as $s ) {
		if ( isset( $s['slug'] ) && $s['slug'] === $slug ) { $station = $s; break; }
	}
	if ( ! $station && isset( $stations[0] ) ) { $station = $stations[0]; }
	if ( ! $station ) { return array( 'error' => 'unknown station' ); }
	$refresh = isset( $cfg['refresh'] ) ? max( 5, (int) $cfg['refresh'] ) : 10;
	$mount = ! empty( $station['mount'] ) ? strtolower( $station['mount'] ) : strtolower( $station['slug'] );

	// Source 1 : Icecast status-json.xsl (métadonnées propres à chaque montage)
	if ( $mount && ! empty( $cfg['icecast_url'] ) ) {
		$cache_key = 'ice_' . $mount;
		$cached = cache_get( $cache_key );
		if ( null !== $cached ) {
			if ( isset( $cached['none'] ) ) { /* montage introuvable récemment : on retombe sur AzuraCast */ }
			else { return $cached; }
		}
		$resp = http_get( $cfg['icecast_url'], 10 );
		if ( 200 === $resp['code'] ) {
			$ice = json_decode( $resp['body'], true );
			$sources = isset( $ice['icestats']['source'] ) ? $ice['icestats']['source'] : array();
			if ( isset( $sources['listenurl'] ) ) { $sources = array( $sources ); }
			foreach ( (array) $sources as $src ) {
				$lis = isset( $src['listenurl'] ) ? strtok( $src['listenurl'], '?' ) : '';
				$suffix = $lis ? substr( $lis, -1 * ( strlen( $mount ) + 1 ) ) : '';
				if ( $suffix && strtolower( $suffix ) === '/' . $mount ) {
					$title = clean_title( isset( $src['title'] ) ? $src['title'] : '' );
					if ( '' !== $title ) {
						$payload = array(
							'station' => $station['slug'],
							'title'   => $title,
							'artist'  => isset( $src['artist'] ) ? trim( $src['artist'] ) : '',
							'art'     => lookup_art( isset( $src['artist'] ) ? $src['artist'] : '', $title ),
							'show'    => isset( $src['server_description'] ) ? trim( $src['server_description'] ) : '',
							'is_live' => false,
							'listeners' => isset( $src['listeners'] ) ? (int) $src['listeners'] : 0,
							'history' => array(),
							'source'  => 'icecast',
						);
						cache_set( $cache_key, $payload, max( 5, $refresh - 2 ) );
						return $payload;
					}
				}
			}
		}
		cache_set( $cache_key, array( 'none' => true ), 20 );
	}

	// Source 1b : métadonnées lues directement dans le flux (ID3 embarqué / ICY)
	if ( ! empty( $station['stream_url'] ) ) {
		$meta = stream_audio_metadata( $station['stream_url'] );
		if ( '' !== $meta['title'] ) {
			$title = clean_title( $meta['title'] );
			$payload = array(
				'station'   => $station['slug'],
				'title'     => $title,
				'artist'    => $meta['artist'],
				'art'       => lookup_art( $meta['artist'], $title ),
				'show'      => $meta['server'],
				'is_live'   => false,
				'listeners' => 0,
				'history'   => array(),
				'source'    => 'stream',
			);
			cache_set( 'np_' . $station['slug'], $payload, max( 5, $refresh - 2 ) );
			return $payload;
		}
	}

	// Source 2 : API AzuraCast
	$cache_key = 'np_' . $station['slug'];
	$cached = cache_get( $cache_key );
	if ( null !== $cached ) { return $cached; }
	$base = isset( $cfg['server_base'] ) ? $cfg['server_base'] : '';
	$p = parse_url( $base );
	if ( ! empty( $p['host'] ) ) {
		$base = ( empty( $p['scheme'] ) ? 'https' : $p['scheme'] ) . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}
	$resp = http_get( rtrim( $base, '/' ) . '/api/nowplaying/' . rawurlencode( $station['slug'] ), 10 );
	if ( 200 !== $resp['code'] ) {
		return array( 'station' => $station['slug'], 'title' => '', 'artist' => '', 'art' => '', 'show' => '', 'is_live' => false, 'listeners' => 0, 'history' => array(), 'error' => 'HTTP ' . $resp['code'] );
	}
	$data = json_decode( $resp['body'], true );
	if ( ! is_array( $data ) ) { return array( 'error' => 'bad response' ); }
	$song = isset( $data['now_playing']['song'] ) ? $data['now_playing']['song'] : array();
	$live = isset( $data['live'] ) ? $data['live'] : array();
	$art = isset( $song['art'] ) ? $song['art'] : '';
	if ( $art && 0 === strpos( $art, '/' ) ) { $art = $base . $art; }
	$history = array();
	if ( ! empty( $data['song_history'] ) && is_array( $data['song_history'] ) ) {
		foreach ( array_slice( $data['song_history'], 0, 30 ) as $item ) {
			$h_art = isset( $item['song']['art'] ) ? $item['song']['art'] : '';
			if ( $h_art && 0 === strpos( $h_art, '/' ) ) { $h_art = $base . $h_art; }
			$history[] = array(
				'played_at' => isset( $item['played_at'] ) ? (int) $item['played_at'] : 0,
				'title'     => isset( $item['song']['title'] ) ? $item['song']['title'] : '',
				'artist'    => isset( $item['song']['artist'] ) ? $item['song']['artist'] : '',
				'art'       => $h_art,
			);
		}
	}
	$payload = array(
		'station'   => $station['slug'],
		'title'     => isset( $song['title'] ) ? $song['title'] : '',
		'artist'    => isset( $song['artist'] ) ? $song['artist'] : '',
		'art'       => $art,
		'show'      => ( ! empty( $live['is_live'] ) && ! empty( $live['streamer_name'] ) ) ? $live['streamer_name'] : ( isset( $data['now_playing']['playlist']['name'] ) ? $data['now_playing']['playlist']['name'] : '' ),
		'is_live'   => ! empty( $live['is_live'] ),
		'listeners' => isset( $data['listeners']['current'] ) ? (int) $data['listeners']['current'] : 0,
		'history'   => $history,
	);
	cache_set( $cache_key, $payload, max( 5, $refresh - 2 ) );
	return $payload;
}

function api_playlist( $station = '' ) {
	$cfg = player_cfg();
	$key = 'playlist_' . ( '' !== $station ? $station : 'all' );
	$cached = cache_get( $key );
	if ( null !== $cached ) { return $cached; }
	$url = ! empty( $cfg['playlist_url'] ) ? $cfg['playlist_url'] : '';
	if ( '' === $url ) { return array(); }
	if ( '/' === $url[0] ) {
		if ( ! is_file( $url ) || ! is_readable( $url ) ) { return array(); }
		$resp = array( 'code' => 200, 'body' => (string) file_get_contents( $url ) );
	} else {
		$resp = http_get( $url, 10 );
	}
	if ( 200 !== $resp['code'] ) { return array(); }
	$data = json_decode( $resp['body'], true );
	if ( ! is_array( $data ) ) { return array(); }
	$norm = function ( $s ) { return strtolower( preg_replace( '/[^a-z0-9]/', '', remove_accents_local( (string) $s ) ) ); };
	$out = array();
	foreach ( $data as $item ) {
		if ( ! is_array( $item ) ) { continue; }
		$st = isset( $item['station'] ) ? trim( $item['station'] ) : '';
		if ( '' !== $station && '' !== $st && $norm( $st ) !== $norm( $station ) ) { continue; }
		$out[] = array(
			'station'   => $st,
			'artist'    => isset( $item['artist'] ) ? trim( $item['artist'] ) : '',
			'title'     => isset( $item['title'] ) ? trim( $item['title'] ) : '',
			'played_at' => isset( $item['played_at'] ) ? (int) $item['played_at'] : 0,
			'duration'  => isset( $item['duration'] ) ? (int) $item['duration'] : 0,
		);
	}
	usort( $out, function ( $a, $b ) { return $b['played_at'] - $a['played_at']; } );
	$out = array_slice( $out, 0, 200 );
	cache_set( $key, $out, 30 );
	return $out;
}

/* ============================================================
 * Upload d'images (admin)
 * ============================================================ */
/* Upload d'un fichier audio (podcast) : 60 Mo max, extension + en-tête vérifiés.
   $error (passé par référence) reçoit le motif du refus pour l'API d'upload indépendante. */
function handle_audio_upload( $field, $prefix = 'audio', $max_bytes = 62914560, &$error = null ) {
	$error = null;
	if ( empty( $_FILES[ $field ] ) || UPLOAD_ERR_NO_FILE === $_FILES[ $field ]['error'] ) {
		return '';
	}
	if ( UPLOAD_ERR_OK !== $_FILES[ $field ]['error'] ) {
		$error = 'Erreur PHP à l’envoi du fichier (code ' . (int) $_FILES[ $field ]['error'] . ' — limite serveur atteinte ? voir upload_max_filesize / post_max_size).';
		return '';
	}
	if ( isset( $_FILES[ $field ]['size'] ) && $_FILES[ $field ]['size'] > $max_bytes ) {
		$error = 'Fichier trop volumineux : 60 Mo maximum (' . round( $max_bytes / 1048576 ) . ' Mo).';
		return '';
	}
	$allowed = array( 'mp3', 'wav', 'ogg', 'oga', 'm4a', 'aac', 'flac', 'opus', 'webm', 'mp4' );
	$ext = strtolower( pathinfo( (string) $_FILES[ $field ]['name'], PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, $allowed, true ) ) {
		$error = 'Extension non acceptée (autorisées : MP3, WAV, OGG, M4A, AAC, FLAC, OPUS).';
		return '';
	}
	$tmp = $_FILES[ $field ]['tmp_name'];
	$head = (string) @file_get_contents( $tmp, false, null, 0, 12 );
	$ok = false;
	if ( 'mp3' === $ext || 'aac' === $ext ) {
		$ok = ( 0 === strpos( $head, 'ID3' ) ) || ( isset( $head[0], $head[1] ) && "\xFF" === $head[0] && 0xE0 === ( ord( $head[1] ) & 0xE0 ) );
	} elseif ( 'wav' === $ext ) {
		$ok = ( 0 === strpos( $head, 'RIFF' ) );
	} elseif ( in_array( $ext, array( 'ogg', 'oga', 'opus' ), true ) ) {
		$ok = ( 0 === strpos( $head, 'OggS' ) );
	} elseif ( in_array( $ext, array( 'm4a', 'mp4', 'webm' ), true ) ) {
		$ok = ( false !== strpos( substr( $head, 4, 4 ), 'ftyp' ) ) || ( 0 === strpos( $head, "\x1A\x45\xDF\xA3" ) );
	} elseif ( 'flac' === $ext ) {
		$ok = ( 0 === strpos( $head, 'fLaC' ) );
	}
	if ( ! $ok ) {
		$error = 'En-tête du fichier non reconnu comme un flux audio valide.';
		return '';
	}
	$safe = $prefix . '-' . date( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 4 ) ) . '.' . $ext;
	if ( ! move_uploaded_file( $tmp, UPLOAD_DIR . '/' . $safe ) ) {
		$error = 'Écriture impossible dans uploads/ (chmod -R 775 uploads).';
		return '';
	}
	return $safe;
}

function handle_upload( $field, $prefix = 'img', &$error = null ) {
	$error = null;
	if ( empty( $_FILES[ $field ] ) || UPLOAD_ERR_NO_FILE === $_FILES[ $field ]['error'] ) {
		return '';
	}
	if ( UPLOAD_ERR_OK !== $_FILES[ $field ]['error'] ) {
		$error = 'Erreur PHP à l’envoi du fichier (code ' . (int) $_FILES[ $field ]['error'] . ' — limite serveur atteinte ?).';
		return '';
	}
	// Limite de taille : 5 Mo max
	if ( isset( $_FILES[ $field ]['size'] ) && $_FILES[ $field ]['size'] > 5 * 1024 * 1024 ) {
		$error = 'Image trop volumineuse : 5 Mo maximum.';
		return '';
	}
	$allowed = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif', 'svg' => 'image/svg+xml' );
	$name = $_FILES[ $field ]['name'];
	$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	if ( ! isset( $allowed[ $ext ] ) ) {
		$error = 'Extension non acceptée (JPG, PNG, GIF, WEBP, AVIF, SVG).';
		return '';
	}
	$tmp = $_FILES[ $field ]['tmp_name'];
	if ( 'svg' !== $ext && function_exists( 'getimagesize' ) && ! @getimagesize( $tmp ) ) {
		$error = 'Fichier non reconnu comme une image valide.';
		return '';
	}
	$safe = $prefix . '-' . date( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 4 ) ) . '.' . $ext;
	if ( ! move_uploaded_file( $tmp, UPLOAD_DIR . '/' . $safe ) ) {
		return '';
	}
	return $safe;
}

/* ============================================================
 * Prerolls MP3 (publicités jouées en alternance avant le direct)
 * ============================================================ */
function prerolls_cfg() {
	$d = store_load( 'prerolls', array() );
	if ( ! is_array( $d ) ) { $d = array(); }
	if ( ! isset( $d['next'] ) || ! is_int( $d['next'] ) ) { $d['next'] = 0; }
	if ( ! isset( $d['files'] ) || ! is_array( $d['files'] ) ) { $d['files'] = array(); }
	return $d;
}
/* Prochain preroll à jouer : rotation serveur (1, 2, 3, 1, 2, 3…) + compteur de diffusions. */
function api_preroll_next() {
	$cfg = prerolls_cfg();
	$files = array_values( $cfg['files'] );
	if ( ! empty( $files ) ) {
		$i = ( (int) $cfg['next'] ) % count( $files );
		$files[ $i ]['plays'] = ( isset( $files[ $i ]['plays'] ) ? (int) $files[ $i ]['plays'] : 0 ) + 1;
		$files[ $i ]['last']  = now_ts();
		$url   = upload_url( $files[ $i ]['file'] );
		$label = isset( $files[ $i ]['label'] ) ? $files[ $i ]['label'] : '';
		$dur   = isset( $files[ $i ]['duration'] ) ? round( (float) $files[ $i ]['duration'], 1 ) : 0;
		$cfg['files'] = $files;
		$cfg['next']  = $i + 1;
		store_save( 'prerolls', $cfg );
		return array( 'url' => $url, 'label' => $label, 'plays' => (int) $files[ $i ]['plays'], 'duration' => $dur );
	}
	$pc = player_cfg();
	$legacy = isset( $pc['preroll_url'] ) ? (string) $pc['preroll_url'] : '';
	if ( '' !== $legacy ) {
		return array( 'url' => $legacy, 'label' => '', 'plays' => 0, 'duration' => 0 );
	}
	return array( 'url' => '', 'label' => '', 'plays' => 0, 'duration' => 0 );
}

/* Upload d'un spot audio : réencodage MP3 128 kbps si ffmpeg est dispo,
   sinon MP3/WAV acceptés tels quels. Retourne array( 'file' => ..., 'duration' => ... )
   ou array( 'error' => code ) — codes : ext, size, encode, duree, ffmpeg, move. */
function preroll_audio_upload( $tmp, $orig_name ) {
	$ext = strtolower( pathinfo( (string) $orig_name, PATHINFO_EXTENSION ) );
	$allowed = array( 'mp3', 'wav', 'ogg', 'oga', 'm4a', 'aac', 'flac', 'opus', 'webm' );
	if ( ! in_array( $ext, $allowed, true ) ) {
		return array( 'error' => 'ext' );
	}
	if ( ! is_file( $tmp ) || ! is_readable( $tmp ) ) {
		return array( 'error' => 'move' );
	}
	$base = 'preroll-' . date( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 4 ) );
	$ffmpeg = trim( (string) @shell_exec( 'command -v ffmpeg 2>/dev/null' ) );
	if ( '' !== $ffmpeg ) {
		$out = $base . '.mp3';
		$cmd = $ffmpeg . ' -y -i ' . escapeshellarg( $tmp ) . ' -vn -acodec libmp3lame -b:a 128k -ar 44100 ' . escapeshellarg( UPLOAD_DIR . '/' . $out ) . ' 2>/dev/null';
		@exec( $cmd, $o, $rc );
		if ( 0 !== $rc || ! is_file( UPLOAD_DIR . '/' . $out ) || filesize( UPLOAD_DIR . '/' . $out ) < 1000 ) {
			@unlink( UPLOAD_DIR . '/' . $out );
			return array( 'error' => 'encode' );
		}
		$dur = audio_duration( UPLOAD_DIR . '/' . $out );
		if ( $dur <= 0 ) {
			@unlink( UPLOAD_DIR . '/' . $out );
			return array( 'error' => 'duree' );
		}
		return array( 'file' => $out, 'duration' => $dur );
	}
	if ( 'mp3' === $ext ) {
		$dur = mp3_duration_estimate( $tmp );
		$out = $base . '.mp3';
	} elseif ( 'wav' === $ext ) {
		$dur = wav_duration( $tmp );
		$out = $base . '.wav';
	} else {
		return array( 'error' => 'ffmpeg' );
	}
	if ( $dur <= 0 ) {
		return array( 'error' => 'duree' );
	}
	if ( ! @move_uploaded_file( $tmp, UPLOAD_DIR . '/' . $out ) ) {
		return array( 'error' => 'move' );
	}
	return array( 'file' => $out, 'duration' => $dur );
}
/* Durée exacte si ffprobe dispo, sinon lecture de l'en-tête du fichier */
function audio_duration( $path ) {
	$ffprobe = trim( (string) @shell_exec( 'command -v ffprobe 2>/dev/null' ) );
	if ( '' !== $ffprobe ) {
		$out = @shell_exec( $ffprobe . ' -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . escapeshellarg( $path ) . ' 2>/dev/null' );
		if ( is_numeric( trim( (string) $out ) ) ) {
			return (float) $out;
		}
	}
	if ( preg_match( '/\.mp3$/i', $path ) ) {
		return mp3_duration_estimate( $path );
	}
	if ( preg_match( '/\.wav$/i', $path ) ) {
		return wav_duration( $path );
	}
	return 0;
}
/* Durée MP3 estimée : taille / débit de la première trame valide
   (exacte en CBR ; ffprobe reste la source exacte quand il est dispo). */
function mp3_duration_estimate( $path ) {
	$size = @filesize( $path );
	if ( ! $size ) {
		return 0;
	}
	$fp = @fopen( $path, 'rb' );
	if ( ! $fp ) {
		return 0;
	}
	$head = fread( $fp, 10 );
	if ( 'ID3' === substr( $head, 0, 3 ) && strlen( $head ) === 10 ) {
		$sz = ( ( ord( $head[6] ) & 0x7F ) << 21 ) | ( ( ord( $head[7] ) & 0x7F ) << 14 ) | ( ( ord( $head[8] ) & 0x7F ) << 7 ) | ( ord( $head[9] ) & 0x7F );
		fseek( $fp, 10 + $sz );
	} else {
		rewind( $fp );
	}
	$bitrate = 0;
	$br_mpeg1_l3 = array( 0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 0 );
	$br_mpeg2_l3 = array( 0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160, 0 );
	$buf = fread( $fp, 65536 );
	fclose( $fp );
	$len = strlen( $buf );
	for ( $i = 0; $i + 4 <= $len; $i++ ) {
		if ( 0xFF !== ord( $buf[ $i ] ) || 0xE0 !== ( ord( $buf[ $i + 1 ] ) & 0xE0 ) ) {
			continue;
		}
		$b1 = ord( $buf[ $i + 1 ] );
		$b2 = ord( $buf[ $i + 2 ] );
		$ver = ( $b1 >> 3 ) & 0x3;   // 3 = MPEG1, 2 = MPEG2, 0 = MPEG2.5
		$layer = ( $b1 >> 1 ) & 0x3; // 1 = Layer III
		$idx = ( $b2 >> 4 ) & 0xF;
		if ( 1 !== $layer || 0 === $idx || 15 === $idx ) {
			continue;
		}
		$bitrate = ( 3 === $ver ) ? $br_mpeg1_l3[ $idx ] : $br_mpeg2_l3[ $idx ];
		break;
	}
	if ( $bitrate <= 0 ) {
		return 0;
	}
	return $size * 8 / ( $bitrate * 1000 );
}
/* Durée WAV exacte via les chunks RIFF (fmt -> byteRate, data -> taille) */
function wav_duration( $path ) {
	$fp = @fopen( $path, 'rb' );
	if ( ! $fp ) {
		return 0;
	}
	$riff = fread( $fp, 12 );
	if ( strlen( $riff ) < 12 || 'RIFF' !== substr( $riff, 0, 4 ) || 'WAVE' !== substr( $riff, 8, 4 ) ) {
		fclose( $fp );
		return 0;
	}
	$byte_rate = 0;
	$data_size = 0;
	while ( ! feof( $fp ) ) {
		$hdr = fread( $fp, 8 );
		if ( strlen( $hdr ) < 8 ) {
			break;
		}
		$id = substr( $hdr, 0, 4 );
		$sz = unpack( 'V', substr( $hdr, 4, 4 ) )[1];
		if ( 'fmt ' === $id ) {
			$fmt = fread( $fp, min( $sz, 40 ) );
			if ( strlen( $fmt ) >= 12 ) {
				$byte_rate = unpack( 'V', substr( $fmt, 8, 4 ) )[1];
			}
			if ( $sz > 40 ) {
				fseek( $fp, $sz - 40, SEEK_CUR );
			}
			if ( $sz % 2 ) {
				fseek( $fp, 1, SEEK_CUR );
			}
		} elseif ( 'data' === $id ) {
			$data_size = $sz;
			fseek( $fp, $sz + ( $sz % 2 ), SEEK_CUR );
		} else {
			fseek( $fp, $sz + ( $sz % 2 ), SEEK_CUR );
		}
	}
	fclose( $fp );
	return $byte_rate > 0 ? $data_size / $byte_rate : 0;
}

/* ============================================================
 * Horoscope du jour (partenaire sergeducas.be, mis à jour chaque jour)
 * ============================================================ */
function horoscope_slug_today() {
	$jours = array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
	$mois  = array( 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	$slug = strtolower( remove_accents_local( $jours[ (int) date( 'w' ) ] ) . '-' . date( 'j' ) . '-' . remove_accents_local( $mois[ (int) date( 'n' ) - 1 ] ) );
	return $slug;
}
/* Assainit le HTML reçu de la source externe (on n'affiche que du texte mis en forme). */
function horoscope_sanitize( $html ) {
	$html = strip_tags( (string) $html, '<p><br><strong><b><em><i><u><a><ul><ol><li><h1><h2><h3><h4>' );
	$html = preg_replace( '/\s(class|style|id)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html );
	$html = preg_replace( '/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html );
	$html = preg_replace( '/(href)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1="#"', $html );
	$html = preg_replace( '#<a\s+([^>]*href="https?://[^"]*"[^>]*)>#i', '<a $1 target="_blank" rel="noopener noreferrer">', $html );
	return trim( $html );
}
/* Récupère l'horoscope du jour chez la source (API REST WordPress, repli page HTML),
   avec cache fichier de 30 min. Retourne array( title, html, link, date ). */
function horoscope_today() {
	$empty = array( 'title' => '', 'html' => '', 'link' => '', 'date' => date( 'Y-m-d' ) );
	if ( ! setting( 'horoscope_enabled', 1 ) ) {
		return $empty;
	}
	$key = 'horo_' . date( 'Y-m-d' );
	$cached = cache_get( $key );
	if ( null !== $cached && is_array( $cached ) ) {
		return $cached;
	}
	$source = rtrim( (string) setting( 'horoscope_source', 'https://sergeducas.be' ), '/' );
	if ( '' === $source ) {
		$source = 'https://sergeducas.be';
	}
	$slug = horoscope_slug_today();
	$out = $empty;
	$out['link'] = $source . '/';
	// 1) API REST WordPress : contenu propre + lien de l'article du jour
	$resp = http_get( $source . '/wp-json/wp/v2/posts?slug=' . rawurlencode( $slug ) . '&_fields=title,link,date,content', 10 );
	if ( 200 === $resp['code'] ) {
		$posts = json_decode( $resp['body'], true );
		if ( is_array( $posts ) && ! empty( $posts[0] ) && is_array( $posts[0] ) ) {
			$p = $posts[0];
			$out['title'] = isset( $p['title']['rendered'] ) ? trim( strip_tags( (string) $p['title']['rendered'] ) ) : '';
			$out['html']  = isset( $p['content']['rendered'] ) ? horoscope_sanitize( (string) $p['content']['rendered'] ) : '';
			$out['link']  = isset( $p['link'] ) && '' !== $p['link'] ? (string) $p['link'] : $source . '/' . $slug . '/';
			$out['date']  = isset( $p['date'] ) ? substr( (string) $p['date'], 0, 10 ) : date( 'Y-m-d' );
			if ( '' !== $out['html'] ) {
				cache_set( $key, $out, 30 * 60 );
				return $out;
			}
		}
	}
	// 2) Repli : page HTML du jour (entry-content si dispo)
	$resp = http_get( $source . '/' . $slug . '/', 10 );
	if ( 200 === $resp['code'] ) {
		$html = (string) $resp['body'];
		$body = $html;
		if ( preg_match( '#<div[^>]*class="[^"]*entry-content[^"]*"[^>]*>(.*?)</div>#is', $html, $m ) ) {
			$body = $m[1];
		}
		$out['html'] = horoscope_sanitize( $body );
		if ( preg_match( '#<h1[^>]*>(.*?)</h1>#is', $html, $m ) ) {
			$out['title'] = trim( strip_tags( $m[1] ) );
		}
		$out['link'] = $source . '/' . $slug . '/';
		if ( '' !== $out['html'] ) {
			cache_set( $key, $out, 30 * 60 );
			return $out;
		}
	}
	// rien publié pour aujourd'hui : cache négatif court pour ne pas solliciter la source à chaque visite
	cache_set( $key, $out, 10 * 60 );
	return $out;
}

/* ============================================================
 * Concours (plusieurs concours administrables ; un seul « à la une »
 * affiché sur l'accueil, chacun avec son illustration éventuelle)
 * ============================================================ */
function concours_items() {
	$c = store_load( 'concours', array() );
	if ( ! is_array( $c ) ) { return array(); }
	// Migration : ancien format « concours unique » (clés title/enabled/…) -> liste
	if ( ! isset( $c['items'] ) && ( isset( $c['title'] ) || isset( $c['enabled'] ) || isset( $c['question'] ) ) ) {
		$c = array( 'items' => array( array(
			'id'       => 1,
			'enabled'  => ! empty( $c['enabled'] ) ? 1 : 0,
			'featured' => 1,
			'title'    => isset( $c['title'] ) ? (string) $c['title'] : '',
			'prize'    => isset( $c['prize'] ) ? (string) $c['prize'] : '',
			'question' => isset( $c['question'] ) ? (string) $c['question'] : '',
			'rules'    => isset( $c['rules'] ) ? (string) $c['rules'] : '',
			'start'    => isset( $c['start'] ) ? (string) $c['start'] : '',
			'end'      => isset( $c['end'] ) ? (string) $c['end'] : '',
			'mail_to'  => isset( $c['mail_to'] ) ? (string) $c['mail_to'] : '',
			'image'    => '',
			'created'  => now_ts(),
		) ) );
		store_save( 'concours', $c );
	}
	if ( ! isset( $c['items'] ) || ! is_array( $c['items'] ) ) { return array(); }
	return array_values( $c['items'] );
}
function concours_get( $id ) {
	foreach ( concours_items() as $c ) {
		if ( (int) $c['id'] === (int) $id ) { return $c; }
	}
	return null;
}
/* off = désactivé · upcoming = avant la date de début · open = participations ouvertes · closed = après la fin */
function concours_phase( $c ) {
	if ( empty( $c['enabled'] ) ) {
		return 'off';
	}
	$today = date( 'Y-m-d' );
	if ( ! empty( $c['start'] ) && $today < $c['start'] ) {
		return 'upcoming';
	}
	if ( ! empty( $c['end'] ) && $today > $c['end'] ) {
		return 'closed';
	}
	return 'open';
}
function concours_visible_items() {
	return array_values( array_filter( concours_items(), function ( $c ) { return 'off' !== concours_phase( $c ); } ) );
}
function concours_visible() {
	return count( concours_visible_items() ) > 0;
}
/* Concours « à la une » sur l'accueil : le premier marqué featured, sinon le premier visible */
function concours_featured() {
	$vis = concours_visible_items();
	foreach ( $vis as $c ) {
		if ( ! empty( $c['featured'] ) ) { return $c; }
	}
	return isset( $vis[0] ) ? $vis[0] : null;
}

/* Envoi de mail (formulaires) — SMTP si configuré (admin « Notifications »), sinon mail() du serveur */
function send_mail( $to, $subject, $body, $reply_to = '' ) {
	$s = settings();
	$smtp = isset( $s['smtp'] ) && is_array( $s['smtp'] ) ? $s['smtp'] : array();
	if ( ! empty( $smtp['enabled'] ) && ! empty( $smtp['host'] ) && ! empty( $smtp['from'] ) ) {
		$res = smtp_send( $smtp, $to, $subject, $body, $reply_to );
		return ! empty( $res['ok'] );
	}
	$headers = "Content-Type: text/plain; charset=UTF-8\r\nFrom: " . $to . "\r\n";
	if ( $reply_to ) {
		$headers .= 'Reply-To: ' . $reply_to . "\r\n";
	}
	return @mail( $to, '=?UTF-8?B?' . base64_encode( $subject ) . '?=', $body, $headers );
}
/* Client SMTP minimal (EHLO/HELO, STARTTLS, AUTH LOGIN, MAIL/RCPT/DATA) */
function smtp_send( $cfg, $to, $subject, $body, $reply_to = '' ) {
	$host = (string) $cfg['host'];
	$enc  = isset( $cfg['encryption'] ) ? $cfg['encryption'] : 'tls';
	$port = ! empty( $cfg['port'] ) ? (int) $cfg['port'] : ( 'ssl' === $enc ? 465 : 587 );
	$fp = @stream_socket_client( ( 'ssl' === $enc ? 'ssl://' : 'tcp://' ) . $host . ':' . $port, $errno, $errstr, 10 );
	if ( ! $fp ) { return array( 'ok' => false, 'error' => 'Connexion impossible : ' . $errstr . ' (' . $errno . ')' ); }
	stream_set_timeout( $fp, 15 );
	$read = function () use ( $fp ) {
		$buf = '';
		while ( ! feof( $fp ) ) {
			$l = fgets( $fp, 515 );
			if ( false === $l ) { break; }
			$buf .= $l;
			if ( isset( $l[3] ) && ' ' === $l[3] ) { break; }
		}
		return $buf;
	};
	$cmd = function ( $c ) use ( $fp, $read ) {
		fwrite( $fp, $c . "\r\n" );
		return $read();
	};
	$fail = function ( $msg ) use ( $fp ) {
		@fwrite( $fp, "QUIT\r\n" );
		@fclose( $fp );
		return array( 'ok' => false, 'error' => $msg );
	};
	$localhost = isset( $_SERVER['HTTP_HOST'] ) && '' !== $_SERVER['HTTP_HOST'] ? $_SERVER['HTTP_HOST'] : 'localhost';
	$r = $read();
	if ( 220 !== (int) substr( $r, 0, 3 ) ) { return $fail( 'Salutation SMTP refusée : ' . trim( $r ) ); }
	$r = $cmd( 'EHLO ' . $localhost );
	if ( (int) substr( $r, 0, 3 ) < 200 || (int) substr( $r, 0, 3 ) >= 300 ) {
		$r = $cmd( 'HELO ' . $localhost );
		if ( (int) substr( $r, 0, 3 ) < 200 || (int) substr( $r, 0, 3 ) >= 300 ) { return $fail( 'EHLO/HELO refusé : ' . trim( $r ) ); }
	}
	if ( 'tls' === $enc ) {
		$r = $cmd( 'STARTTLS' );
		if ( 220 !== (int) substr( $r, 0, 3 ) ) { return $fail( 'STARTTLS refusé : ' . trim( $r ) ); }
		if ( ! @stream_socket_enable_crypto( $fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT ) ) { return $fail( 'Échec du chiffrement TLS' ); }
		$cmd( 'EHLO ' . $localhost );
	}
	$user = isset( $cfg['user'] ) ? (string) $cfg['user'] : '';
	$pass = isset( $cfg['pass'] ) ? (string) $cfg['pass'] : '';
	if ( '' !== $user ) {
		$r = $cmd( 'AUTH LOGIN' );
		if ( 334 !== (int) substr( $r, 0, 3 ) ) { return $fail( 'AUTH LOGIN non supporté : ' . trim( $r ) ); }
		$r = $cmd( base64_encode( $user ) );
		if ( 334 !== (int) substr( $r, 0, 3 ) ) { return $fail( 'Identifiant refusé : ' . trim( $r ) ); }
		$r = $cmd( base64_encode( $pass ) );
		if ( 235 !== (int) substr( $r, 0, 3 ) ) { return $fail( 'Mot de passe refusé : ' . trim( $r ) ); }
	}
	$from = ! empty( $cfg['from'] ) ? (string) $cfg['from'] : $user;
	$r = $cmd( 'MAIL FROM:<' . $from . '>' );
	if ( (int) substr( $r, 0, 3 ) < 200 || (int) substr( $r, 0, 3 ) >= 300 ) { return $fail( 'MAIL FROM refusé : ' . trim( $r ) ); }
	$r = $cmd( 'RCPT TO:<' . $to . '>' );
	if ( (int) substr( $r, 0, 3 ) < 200 || (int) substr( $r, 0, 3 ) >= 300 ) { return $fail( 'RCPT TO refusé : ' . trim( $r ) ); }
	$r = $cmd( 'DATA' );
	if ( 354 !== (int) substr( $r, 0, 3 ) ) { return $fail( 'DATA refusé : ' . trim( $r ) ); }
	$from_name = ! empty( $cfg['from_name'] ) ? (string) $cfg['from_name'] : 'Flash FM';
	$headers = 'From: =?UTF-8?B?' . base64_encode( $from_name ) . '?= <' . $from . ">\r\n"
		. 'To: ' . $to . "\r\n"
		. 'Subject: =?UTF-8?B?' . base64_encode( $subject ) . "?=\r\n"
		. "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
	if ( $reply_to ) { $headers .= 'Reply-To: ' . $reply_to . "\r\n"; }
	fwrite( $fp, $headers . "\r\n" . str_replace( "\r\n.", "\r\n..", $body ) . "\r\n.\r\n" );
	$r = $read();
	@fwrite( $fp, "QUIT\r\n" );
	@fclose( $fp );
	if ( (int) substr( $r, 0, 3 ) >= 200 && (int) substr( $r, 0, 3 ) < 300 ) { return array( 'ok' => true ); }
	return array( 'ok' => false, 'error' => 'Envoi refusé : ' . trim( $r ) );
}

/* Démarrage : seed au premier lancement */
seed_if_empty();


<?php
/**
 * Flash FM — administration autonome.
 * Compte par défaut : admin / flashfm107.2 (créé au premier lancement).
 * Accès : /admin.php
 */

require __DIR__ . '/lib.php';
require __DIR__ . '/admin-views/layout.php';

/* L'admin non plus ne doit jamais être servi depuis un cache navigateur/proxy */
header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
header( 'Pragma: no-cache' );

site_session_start();
$section = isset( $_GET['section'] ) ? preg_replace( '/[^a-z0-9_\-]/i', '', $_GET['section'] ) : 'dash';
$action  = isset( $_POST['action'] ) ? preg_replace( '/[^a-z0-9_\-]/i', '', $_POST['action'] ) : '';
$flash   = isset( $_GET['msg'] ) ? (string) $_GET['msg'] : '';

/* ---------- Auth (avec limite de tentatives : 5 essais / 10 min / IP) ---------- */
if ( 'login' === $action && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
	$u = isset( $_POST['username'] ) ? trim( (string) $_POST['username'] ) : '';
	$p = isset( $_POST['password'] ) ? (string) $_POST['password'] : '';
	$rl_key = 'login_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '0' ) . '|' . strtolower( $u ) );
	$rl = (int) ( cache_get( $rl_key ) ?: 0 );
	if ( $rl >= 5 ) {
		redirect( 'admin.php?section=login&msg=rate' );
	}
	if ( do_login( $u, $p ) ) {
		cache_set( $rl_key, 0, 600 );
		redirect( 'admin.php?section=dash&msg=connecte' );
	}
	cache_set( $rl_key, $rl + 1, 600 );
	redirect( 'admin.php?section=login&msg=erreur' );
}
if ( 'logout' === $action ) {
	session_destroy();
	redirect( 'admin.php?section=login' );
}
if ( 'login' === $section ) {
	if ( current_user() ) {
		redirect( 'admin.php?section=dash' );
	}
	require __DIR__ . '/admin-views/login.php';
	exit;
}
require_login();

/* ---------- Actions POST ---------- */
// Les formulaires postent vers admin.php sans ?section= : on récupère la
// section courante via le Referer pour rediriger au bon endroit.
if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && '' === ( $_GET['section'] ?? '' ) ) {
	$ref = isset( $_SERVER['HTTP_REFERER'] ) ? (string) parse_url( $_SERVER['HTTP_REFERER'], PHP_URL_QUERY ) : '';
	parse_str( $ref, $rq );
	if ( ! empty( $rq['section'] ) ) {
		$section = preg_replace( '/[^a-z0-9_\-]/i', '', (string) $rq['section'] );
	}
}
if ( $action && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
	if ( ! csrf_check() ) {
		redirect( 'admin.php?section=' . $section . '&msg=csrf' );
	}
	admin_handle_action( $action, $section );
	// admin_handle_action redirige toujours
	exit;
}

/* ---------- Rendu ---------- */
admin_header( $section, $flash );
$view = __DIR__ . '/admin-views/' . $section . '.php';
if ( ! is_file( $view ) ) {
	$view = __DIR__ . '/admin-views/dash.php';
}
require $view;
admin_footer();

/* ============================================================
 * Actions
 * ============================================================ */
/* store_save avec signalement d'erreur : si le dossier data/ n'est pas
   accessible en écriture, on redirige avec un message explicite au lieu
   d'échouer silencieusement. */
function store_save_checked( $name, $data ) {
	if ( ! store_save( $name, $data ) ) {
		redirect( 'admin.php?section=dash&msg=ecriture' );
	}
}
function admin_handle_action( $action, $section ) {
	$f = function ( $k ) { return isset( $_POST[ $k ] ) ? trim( (string) $_POST[ $k ] ) : ''; };

	switch ( $action ) {

		case 'save_textes':
			$s = settings();
			foreach ( array( 'site_name','site_slogan','hero_title','hero_slogan','logo_url','hero_img','img_dancefloor','img_animateur','img_pub','address','address2','phone','phone2','email','pub_contact','facebook','facebook_dfs','mail_to','mail_publicite','mail_partenariat','bloc_dancefloor_kicker','bloc_dancefloor_title','bloc_dancefloor_text','bloc_animateur_title','bloc_animateur_text','bloc_animateur_mail','bandeau_pub_title','bandeau_pub_text','marquee_text','actus_fallback','horoscope_source' ) as $k ) {
				$s[ $k ] = $f( $k );
			}
			$s['horoscope_enabled'] = ! empty( $_POST['horoscope_enabled'] ) ? 1 : 0;
			$s['agenda_enabled'] = ! empty( $_POST['agenda_enabled'] ) ? 1 : 0;
			store_save_checked( 'settings', $s );
			redirect( 'admin.php?section=textes&msg=ok' );

		case 'save_layout':
			$s = settings();
			$theme = $f( 'theme' );
			$s['theme'] = in_array( $theme, array( 'dark', 'light' ), true ) ? $theme : 'dark';
			$s['fete_enabled'] = ! empty( $_POST['fete_enabled'] ) ? 1 : 0;
			$s['fete_label'] = $f( 'fete_label' );
			$accent = $f( 'fete_accent' );
			$s['fete_accent'] = preg_match( '/^#[0-9a-fA-F]{6}$/', $accent ) ? $accent : '#B00020';
			store_save_checked( 'settings', $s );
			redirect( 'admin.php?section=theme&msg=ok' );

		case 'save_smtp':
			$s = settings();
			$smtp = isset( $s['smtp'] ) && is_array( $s['smtp'] ) ? $s['smtp'] : array();
			$smtp['enabled'] = ! empty( $_POST['smtp_enabled'] ) ? 1 : 0;
			$smtp['host'] = $f( 'smtp_host' );
			$smtp['port'] = max( 1, (int) $f( 'smtp_port' ) );
			$enc = $f( 'smtp_encryption' );
			$smtp['encryption'] = in_array( $enc, array( 'none', 'tls', 'ssl' ), true ) ? $enc : 'tls';
			$smtp['user'] = $f( 'smtp_user' );
			if ( '' !== $f( 'smtp_pass' ) ) { $smtp['pass'] = $f( 'smtp_pass' ); }
			$smtp['from'] = $f( 'smtp_from' );
			$smtp['from_name'] = $f( 'smtp_from_name' );
			$s['smtp'] = $smtp;
			store_save_checked( 'settings', $s );
			redirect( 'admin.php?section=smtp&msg=ok' );

		case 'smtp_test':
			$to = isset( $_POST['smtp_test_to'] ) ? trim( (string) $_POST['smtp_test_to'] ) : '';
			$res = array( 'ok' => false, 'error' => '' );
			if ( ! filter_var( $to, FILTER_VALIDATE_EMAIL ) ) {
				$res['error'] = 'Adresse de destination invalide.';
			} else {
				$ss = settings();
				$smtp = isset( $ss['smtp'] ) && is_array( $ss['smtp'] ) ? $ss['smtp'] : array();
				if ( empty( $smtp['enabled'] ) || empty( $smtp['host'] ) || empty( $smtp['from'] ) ) {
					$res['error'] = 'SMTP non configuré : cochez « utiliser SMTP » et renseignez hôte + adresse d’envoi, puis enregistrez.';
				} else {
					$res = smtp_send( $smtp, $to, '[Flash FM] Test d’envoi SMTP', "Ceci est un e-mail de test envoyé depuis l’administration du site Flash FM.\nSi vous recevez ce message, la configuration SMTP est correcte.\n", '' );
				}
			}
			cache_set( 'smtp_test_result', $res, 300 );
			redirect( 'admin.php?section=smtp&msg=' . ( ! empty( $res['ok'] ) ? 'test_ok' : 'erreur' ) );

		case 'save_player':
			$s = settings();
			$p = isset( $s['player'] ) && is_array( $s['player'] ) ? $s['player'] : array();
			$p['server_base']  = $f( 'server_base' );
			$p['icecast_url']  = $f( 'icecast_url' );
			$p['refresh']      = max( 5, (int) $f( 'refresh' ) );
			$p['cast_enabled'] = ! empty( $_POST['cast_enabled'] ) ? 1 : 0;
			$p['ajax_nav']     = ! empty( $_POST['ajax_nav'] ) ? 1 : 0;
			$p['playlist_url'] = $f( 'playlist_url' );
			$p['preroll_url'] = esc_url( $f( 'preroll_url' ) );
			$p['stations'] = array();
			if ( ! empty( $_POST['stations'] ) && is_array( $_POST['stations'] ) ) {
				foreach ( $_POST['stations'] as $st ) {
					if ( empty( $st['name'] ) || empty( $st['slug'] ) || empty( $st['stream_url'] ) ) { continue; }
					$p['stations'][] = array(
						'name' => sanitize_label( $st['name'] ),
						'slug' => slugify( $st['slug'] ),
						'freq' => sanitize_label( isset( $st['freq'] ) ? $st['freq'] : '' ),
						'stream_url' => esc_url( $st['stream_url'] ),
						'mount' => sanitize_label( isset( $st['mount'] ) ? $st['mount'] : '' ),
						'color' => sanitize_hex( isset( $st['color'] ) ? $st['color'] : '#B00020' ),
						'accent' => sanitize_hex( isset( $st['accent'] ) ? $st['accent'] : '#424242' ),
						'logo_url' => esc_url( isset( $st['logo_url'] ) ? $st['logo_url'] : '' ),
						'enabled' => ! empty( $st['enabled'] ) ? 1 : 0,
					);
				}
			}
			if ( ! $p['stations'] ) { $p['stations'] = player_cfg_stations_default(); }
			$s['player'] = $p;
			store_save_checked( 'settings', $s );
			redirect( 'admin.php?section=player&msg=ok' );

		case 'test_playlist':
			// Aperçu du contenu de la source playlist (URL ou chemin local) pour l'historique « Trouver ce titre »
			$src = isset( $_POST['playlist_test_url'] ) ? trim( (string) $_POST['playlist_test_url'] ) : '';
			if ( '' === $src ) {
				$pc = player_cfg();
				$src = isset( $pc['playlist_url'] ) ? (string) $pc['playlist_url'] : '';
			}
			$prev = array( 'source' => $src, 'count' => 0, 'items' => array(), 'error' => '' );
			$body = '';
			if ( '' === $src ) {
				$prev['error'] = 'Aucune source renseignée.';
			} elseif ( '/' === $src[0] ) {
				if ( is_file( $src ) && is_readable( $src ) ) {
					$body = (string) file_get_contents( $src );
				} else {
					$prev['error'] = 'Fichier introuvable ou non lisible par le serveur web : ' . $src;
				}
			} else {
				$resp = http_get( $src, 10 );
				if ( 200 === $resp['code'] ) {
					$body = (string) $resp['body'];
				} else {
					$prev['error'] = 'HTTP ' . (int) $resp['code'] . ' en appelant ' . $src . ( ! empty( $resp['error'] ) ? ' (' . $resp['error'] . ')' : '' );
				}
			}
			if ( '' === $prev['error'] ) {
				$data = json_decode( $body, true );
				if ( ! is_array( $data ) ) {
					$prev['error'] = 'Le contenu n’est pas un JSON valide (tableau attendu).';
				} else {
					$prev['count'] = count( $data );
					foreach ( array_slice( $data, 0, 8 ) as $row ) {
						if ( ! is_array( $row ) ) { continue; }
						$prev['items'][] = array(
							'station'   => isset( $row['station'] ) ? (string) $row['station'] : '',
							'artist'    => isset( $row['artist'] ) ? (string) $row['artist'] : '',
							'title'     => isset( $row['title'] ) ? (string) $row['title'] : '',
							'played_at' => isset( $row['played_at'] ) ? (int) $row['played_at'] : 0,
						);
					}
				}
			}
			cache_set( 'playlist_test', $prev, 600 );
			redirect( 'admin.php?section=player&msg=test' );

		case 'preroll_upload':
			$cfg = prerolls_cfg();
			$ok = 0;
			$bad = 0;
			if ( ! empty( $_FILES['preroll_files'] ) && is_array( $_FILES['preroll_files']['name'] ) ) {
				foreach ( array_keys( $_FILES['preroll_files']['name'] ) as $k ) {
					if ( UPLOAD_ERR_OK !== (int) $_FILES['preroll_files']['error'][ $k ] ) { continue; }
					if ( (int) $_FILES['preroll_files']['size'][ $k ] > 20 * 1024 * 1024 ) { $bad++; continue; }
					// Encodage (ffmpeg -> MP3 128 kbps si dispo, sinon MP3/WAV natifs) + durée mesurée
					$up = preroll_audio_upload( $_FILES['preroll_files']['tmp_name'][ $k ], $_FILES['preroll_files']['name'][ $k ] );
					if ( ! empty( $up['error'] ) ) { $bad++; continue; }
					// Un preroll doit faire 5 à 15 s (7-10 s conseillé)
					if ( $up['duration'] < 5 || $up['duration'] > 15 ) {
						@unlink( UPLOAD_DIR . '/' . $up['file'] );
						$bad++;
						continue;
					}
					$cfg['files'][] = array(
						'file'     => $up['file'],
						'label'    => sanitize_label( pathinfo( (string) $_FILES['preroll_files']['name'][ $k ], PATHINFO_FILENAME ) ),
						'duration' => round( $up['duration'], 1 ),
						'plays'    => 0,
						'last'     => 0,
					);
					$ok++;
				}
			}
			store_save_checked( 'prerolls', $cfg );
			redirect( 'admin.php?section=player&msg=' . ( $ok ? ( $bad ? 'partiel' : 'ok' ) : ( $bad ? 'refus' : 'erreur' ) ) );

		case 'preroll_save':
			$cfg = prerolls_cfg();
			foreach ( $cfg['files'] as $i => $fl ) {
				$key = $fl['file'];
				if ( isset( $_POST['preroll_label'][ $key ] ) ) { $cfg['files'][ $i ]['label'] = sanitize_label( (string) $_POST['preroll_label'][ $key ] ); }
				if ( ! empty( $_POST['preroll_reset'][ $key ] ) ) { $cfg['files'][ $i ]['plays'] = 0; $cfg['files'][ $i ]['last'] = 0; }
			}
			if ( ! empty( $_POST['preroll_del'] ) && is_array( $_POST['preroll_del'] ) ) {
				foreach ( $cfg['files'] as $i => $fl ) {
					if ( ! empty( $_POST['preroll_del'][ $fl['file'] ] ) ) {
						@unlink( UPLOAD_DIR . '/' . $fl['file'] );
						unset( $cfg['files'][ $i ] );
					}
				}
				$cfg['files'] = array_values( $cfg['files'] );
				if ( (int) $cfg['next'] >= count( $cfg['files'] ) ) { $cfg['next'] = 0; }
			}
			store_save_checked( 'prerolls', $cfg );
			redirect( 'admin.php?section=player&msg=ok' );

		case 'concours_save':
			$items = concours_items();
			$id = (int) $f( 'id' );
			$start = $f( 'start' );
			$end   = $f( 'end' );
			$start = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ? $start : '';
			$end   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ? $end : '';
			if ( '' !== $start && '' !== $end && $start > $end ) {
				redirect( 'admin.php?section=concours&msg=erreur' );
			}
			$img = $f( 'image' );
			$up = handle_upload( 'image_file', 'concours' );
			if ( $up ) { $img = upload_url( $up ); }
			$item = array(
				'id'       => $id ?: ( count( $items ) ? max( array_column( $items, 'id' ) ) + 1 : 1 ),
				'enabled'  => ! empty( $_POST['enabled'] ) ? 1 : 0,
				'featured' => ! empty( $_POST['featured'] ) ? 1 : 0,
				'title'    => sanitize_label( $f( 'title' ) ),
				'prize'    => sanitize_label( $f( 'prize' ) ),
				'question' => sanitize_label( $f( 'question' ) ),
				'rules'    => wp_kses_lite( $f( 'rules' ) ),
				'start'    => $start,
				'end'      => $end,
				'mail_to'  => filter_var( $f( 'mail_to' ), FILTER_SANITIZE_EMAIL ),
				'image'    => $img,
				'created'  => now_ts(),
			);
			if ( $id ) {
				$found = false;
				foreach ( $items as $i => $c ) {
					if ( (int) $c['id'] === $id ) {
						$item['created'] = isset( $c['created'] ) ? $c['created'] : now_ts();
						$items[ $i ] = $item;
						$found = true;
					}
				}
				if ( ! $found ) { $items[] = $item; }
			} else {
				$items[] = $item;
			}
			// Un seul concours « à la une » à la fois
			if ( ! empty( $item['featured'] ) ) {
				foreach ( $items as $i => $c ) {
					if ( (int) $c['id'] !== (int) $item['id'] ) { $items[ $i ]['featured'] = 0; }
				}
			}
			store_save_checked( 'concours', array( 'items' => array_values( $items ) ) );
			redirect( 'admin.php?section=concours&msg=ok' );

		case 'concours_delete':
			$id = (int) $f( 'id' );
			foreach ( concours_items() as $c ) {
				if ( (int) $c['id'] === $id && ! empty( $c['image'] ) ) {
					$base = basename( (string) $c['image'] );
					if ( 0 === strpos( $base, 'concours-' ) ) { @unlink( UPLOAD_DIR . '/' . $base ); }
				}
			}
			$items = array_values( array_filter( concours_items(), function ( $c ) use ( $id ) { return (int) $c['id'] !== $id; } ) );
			store_save_checked( 'concours', array( 'items' => $items ) );
			redirect( 'admin.php?section=concours&msg=suppr' );

		case 'upload_audio':
			// Upload indépendant (XHR + barre de progression) : renvoie du JSON, n'enregistre pas l'article
			// POST trop gros pour post_max_size : $_POST/$_FILES sont alors vides -> réponse JSON explicite
			if ( (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 && empty( $_POST ) && empty( $_FILES ) ) {
				header( 'Content-Type: application/json; charset=utf-8' );
				http_response_code( 413 );
				echo json_encode( array( 'ok' => false, 'error' => 'POST vide côté serveur : post_max_size / upload_max_filesize PHP est inférieure à la taille envoyée. Montez-les à 70M / 64M (.user.ini avec FPM, php_value dans .htaccess avec mod_php).' ) );
				exit;
			}
			header( 'Content-Type: application/json; charset=utf-8' );
			$err = null;
			$file = handle_audio_upload( 'audio_file', 'audio', 62914560, $err );
			if ( ! $file ) {
				http_response_code( 422 );
				echo json_encode( array( 'ok' => false, 'error' => $err ?: 'Upload refusé.' ) );
				exit;
			}
			echo json_encode( array(
				'ok'       => true,
				'url'      => upload_url( $file ),
				'file'     => $file,
				'size'     => (int) @filesize( UPLOAD_DIR . '/' . $file ),
				'duration' => (int) round( audio_duration( UPLOAD_DIR . '/' . $file ) ),
			) );
			exit;

		case 'upload_image':
			// Upload d'image à la une, indépendant (XHR + barre de progression), 5 Mo max
			// POST trop gros pour post_max_size : $_POST/$_FILES sont alors vides -> réponse JSON explicite
			if ( (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 && empty( $_POST ) && empty( $_FILES ) ) {
				header( 'Content-Type: application/json; charset=utf-8' );
				http_response_code( 413 );
				echo json_encode( array( 'ok' => false, 'error' => 'POST vide côté serveur : post_max_size / upload_max_filesize PHP est inférieure à la taille envoyée. Montez-les à 70M / 64M (.user.ini avec FPM, php_value dans .htaccess avec mod_php).' ) );
				exit;
			}
			header( 'Content-Type: application/json; charset=utf-8' );
			$err = null;
			$file = handle_upload( 'image_file', 'post', $err );
			if ( ! $file ) {
				http_response_code( 422 );
				echo json_encode( array( 'ok' => false, 'error' => $err ?: 'Upload refusé.' ) );
				exit;
			}
			echo json_encode( array(
				'ok'   => true,
				'url'  => upload_url( $file ),
				'file' => $file,
				'size' => (int) @filesize( UPLOAD_DIR . '/' . $file ),
			) );
			exit;

		case 'save_article':
			$posts = store_load( 'posts', array() );
			$id = (int) $f( 'id' );
			$old = null;
			foreach ( $posts as $p ) { if ( (int) $p['id'] === $id ) { $old = $p; } }
			$slug = slugify( $f( 'slug' ) ? $f( 'slug' ) : $f( 'title' ) );
			foreach ( $posts as $p ) { if ( $p['slug'] === $slug && (int) $p['id'] !== $id ) { $slug .= '-' . substr( md5( $slug . time() ), 0, 4 ); break; } }
			$img = $f( 'image' );
			$up = handle_upload( 'image_file', 'post' );
			if ( $up ) { $img = upload_url( $up ); }
			$audio = $f( 'audio' );
			$aup = handle_audio_upload( 'audio_file', 'audio' );
			if ( $aup ) { $audio = upload_url( $aup ); }
			// Audio local remplacé ou supprimé : on nettoie l'ancien fichier uploadé
			if ( $old && ! empty( $old['audio'] ) && $old['audio'] !== $audio ) {
				$ob = basename( (string) $old['audio'] );
				if ( 0 === strpos( $ob, 'audio-' ) ) { @unlink( UPLOAD_DIR . '/' . $ob ); }
			}
			$audio_dur = ( $old && isset( $old['audio_duration'] ) ) ? (int) $old['audio_duration'] : 0;
			if ( $aup ) { $audio_dur = (int) round( audio_duration( UPLOAD_DIR . '/' . $aup ) ); }
			elseif ( '' === $audio ) { $audio_dur = 0; }
			$item = array(
				'id' => $id ?: ( count( $posts ) ? max( array_column( $posts, 'id' ) ) + 1 : 1 ),
				'slug' => $slug,
				'title' => sanitize_label( $f( 'title' ) ),
				'date' => $f( 'date' ) ? strtotime( $f( 'date' ) ) : now_ts(),
				'excerpt' => sanitize_label( $f( 'excerpt' ) ),
				'content' => wp_kses_lite( $f( 'content' ) ),
				'image' => $img,
				'audio' => $audio,
				'audio_duration' => $audio_dur,
				'created' => now_ts(),
			);
			if ( $id ) {
				foreach ( $posts as $i => $p ) { if ( (int) $p['id'] === $id ) { $posts[ $i ] = $item; } }
			} else {
				$posts[] = $item;
			}
			store_save_checked( 'posts', $posts );
			redirect( 'admin.php?section=articles&msg=ok' );

		case 'delete_article':
			$id = (int) $f( 'id' );
			foreach ( store_load( 'posts', array() ) as $p ) {
				if ( (int) $p['id'] === $id && ! empty( $p['audio'] ) ) {
					$ab = basename( (string) $p['audio'] );
					if ( 0 === strpos( $ab, 'audio-' ) ) { @unlink( UPLOAD_DIR . '/' . $ab ); }
				}
			}
			$posts = array_values( array_filter( store_load( 'posts', array() ), function ( $p ) use ( $id ) { return (int) $p['id'] !== $id; } ) );
			store_save_checked( 'posts', $posts );
			redirect( 'admin.php?section=articles&msg=suppr' );

		case 'save_emission':
			$ems = store_load( 'emissions', array() );
			$id = (int) $f( 'id' );
			$slug = slugify( $f( 'name' ) );
			$img = $f( 'image' );
			$up = handle_upload( 'image_file', 'emission' );
			if ( $up ) { $img = upload_url( $up ); }
			$item = array(
				'id' => $id ?: ( count( $ems ) ? max( array_column( $ems, 'id' ) ) + 1 : 1 ),
				'slug' => $slug,
				'name' => sanitize_label( $f( 'name' ) ),
				'description' => sanitize_label( $f( 'description' ) ),
				'image' => $img,
				'animateur_id' => (int) $f( 'animateur_id' ),
			);
			if ( $id ) {
				foreach ( $ems as $i => $e ) { if ( (int) $e['id'] === $id ) { $ems[ $i ] = $item; } }
			} else {
				$ems[] = $item;
			}
			store_save_checked( 'emissions', $ems );
			redirect( 'admin.php?section=emissions&msg=ok' );

		case 'delete_emission':
			$id = (int) $f( 'id' );
			$ems = array_values( array_filter( store_load( 'emissions', array() ), function ( $e ) use ( $id ) { return (int) $e['id'] !== $id; } ) );
			store_save_checked( 'emissions', $ems );
			// On retire aussi les créneaux de grille qui pointaient vers cette émission
			$g = grille();
			foreach ( $g as $d => $slots ) {
				$g[ $d ] = array_values( array_filter( $slots, function ( $s ) use ( $id ) { return (int) $s[2] !== $id; } ) );
			}
			store_save_checked( 'grille', $g );
			redirect( 'admin.php?section=emissions&msg=suppr' );

		case 'save_grille':
			$g = array();
			for ( $d = 1; $d <= 7; $d++ ) {
				$g[ $d ] = array();
				$rows = isset( $_POST['slots'][ $d ] ) && is_array( $_POST['slots'][ $d ] ) ? $_POST['slots'][ $d ] : array();
				foreach ( $rows as $r ) {
					$start = sanitize_hhmm( isset( $r['start'] ) ? $r['start'] : '' );
					$end = sanitize_hhmm( isset( $r['end'] ) ? $r['end'] : '' );
					$emid = (int) ( isset( $r['emission'] ) ? $r['emission'] : 0 );
					if ( $start && $end && $emid ) { $g[ $d ][] = array( $start, $end, $emid ); }
				}
				usort( $g[ $d ], function ( $a, $b ) { return strcmp( $a[0], $b[0] ); } );
			}
			store_save_checked( 'grille', $g );
			redirect( 'admin.php?section=grille&msg=ok' );

		case 'save_animateur':
			$all = store_load( 'animateurs', array() );
			$id = (int) $f( 'id' );
			$slug = slugify( $f( 'name' ) );
			$photo = $f( 'photo' );
			$up = handle_upload( 'photo_file', 'anim' );
			if ( $up ) { $photo = upload_url( $up ); }
			$item = array(
				'id' => $id ?: ( count( $all ) ? max( array_column( $all, 'id' ) ) + 1 : 1 ),
				'slug' => $slug,
				'name' => sanitize_label( $f( 'name' ) ),
				'role' => sanitize_label( $f( 'role' ) ),
				'bio' => sanitize_label( $f( 'bio' ) ),
				'photo' => $photo,
			);
			if ( $id ) {
				foreach ( $all as $i => $a ) { if ( (int) $a['id'] === $id ) { $all[ $i ] = $item; } }
			} else {
				$all[] = $item;
			}
			store_save_checked( 'animateurs', $all );
			redirect( 'admin.php?section=equipe&msg=ok' );

		case 'delete_animateur':
			$id = (int) $f( 'id' );
			$all = array_values( array_filter( store_load( 'animateurs', array() ), function ( $a ) use ( $id ) { return (int) $a['id'] !== $id; } ) );
			store_save_checked( 'animateurs', $all );
			redirect( 'admin.php?section=equipe&msg=suppr' );

		case 'save_partenaire':
			$all = store_load( 'partenaires', array() );
			$id = (int) $f( 'id' );
			$img = $f( 'image' );
			$up = handle_upload( 'image_file', 'partenaire' );
			if ( $up ) { $img = upload_url( $up ); }
			$item = array(
				'id' => $id ?: ( count( $all ) ? max( array_column( $all, 'id' ) ) + 1 : 1 ),
				'name' => sanitize_label( $f( 'name' ) ),
				'tag' => sanitize_label( $f( 'tag' ) ),
				'url' => esc_url( $f( 'url' ) ),
				'description' => sanitize_label( $f( 'description' ) ),
				'image' => $img,
			);
			if ( $id ) {
				foreach ( $all as $i => $p ) { if ( (int) $p['id'] === $id ) { $all[ $i ] = $item; } }
			} else {
				$all[] = $item;
			}
			store_save_checked( 'partenaires', $all );
			redirect( 'admin.php?section=partenaires&msg=ok' );

		case 'delete_partenaire':
			$id = (int) $f( 'id' );
			$all = array_values( array_filter( store_load( 'partenaires', array() ), function ( $p ) use ( $id ) { return (int) $p['id'] !== $id; } ) );
			store_save_checked( 'partenaires', $all );
			redirect( 'admin.php?section=partenaires&msg=suppr' );

		case 'upload_comptes':
			// PDF des comptes annuels (obligation CSA), publié dans les mentions légales. Nom fixe : uploads/comptes-annuels.pdf
			if ( ! empty( $_POST['comptes_del'] ) ) {
				@unlink( comptes_pdf_path() );
				$s = settings(); unset( $s['comptes_pdf_name'] ); store_save( 'settings', $s );
				redirect( 'admin.php?section=pages&msg=comptes_suppr' );
			}
			$err = '';
			if ( empty( $_FILES['comptes_pdf'] ) || UPLOAD_ERR_NO_FILE === (int) $_FILES['comptes_pdf']['error'] ) {
				$err = 'Aucun fichier reçu.';
			} else {
				$up = $_FILES['comptes_pdf'];
				if ( UPLOAD_ERR_OK !== (int) $up['error'] ) {
					$err = 'Erreur d’envoi (code ' . (int) $up['error'] . ') — le fichier dépasse peut-être la limite PHP (upload_max_filesize = ' . ini_get( 'upload_max_filesize' ) . ', post_max_size = ' . ini_get( 'post_max_size' ) . ').';
				} elseif ( (int) $up['size'] > 10 * 1024 * 1024 ) {
					$err = 'Fichier trop volumineux : 10 Mo maximum.';
				} else {
					$ext_ok = '.pdf' === substr( strtolower( (string) $up['name'] ), -4 );
					$mime = '';
					if ( function_exists( 'finfo_open' ) ) {
						$fi = finfo_open( FILEINFO_MIME_TYPE );
						$mime = (string) finfo_file( $fi, $up['tmp_name'] );
						finfo_close( $fi );
					}
					$head = (string) file_get_contents( $up['tmp_name'], false, null, 0, 5 );
					if ( ! $ext_ok || ( '' !== $mime && 'application/pdf' !== $mime ) || '%PDF-' !== $head ) {
						$err = 'Le fichier doit être un PDF valide (extension .pdf, type application/pdf, en-tête %PDF-).';
					} else {
						if ( ! is_dir( UPLOAD_DIR ) ) { @mkdir( UPLOAD_DIR, 0775, true ); }
						if ( is_writable( UPLOAD_DIR ) && move_uploaded_file( $up['tmp_name'], comptes_pdf_path() ) ) {
							@chmod( comptes_pdf_path(), 0644 );
							$s = settings();
							$s['comptes_pdf_name'] = (string) $up['name'];
							store_save( 'settings', $s );
							redirect( 'admin.php?section=pages&msg=comptes_ok' );
						}
						$err = 'Impossible d’écrire dans uploads/ — vérifiez les droits (chmod -R 775 uploads).';
					}
				}
			}
			cache_set( 'comptes_err_detail', $err, 120 );
			redirect( 'admin.php?section=pages&msg=comptes_err' );

		case 'save_page':
			$slug = preg_replace( '/[^a-z0-9_\-]/i', '', $f( 'page_slug' ) );
			$pages = pages_cfg();
			$cur = isset( $pages[ $slug ] ) ? $pages[ $slug ] : array();
			$cur['title'] = sanitize_label( $f( 'title' ) );
			if ( isset( $_POST['intro'] ) ) { $cur['intro'] = sanitize_label( $f( 'intro' ) ); }
			if ( isset( $_POST['content'] ) ) { $cur['content'] = wp_kses_lite( $f( 'content' ) ); }
			$pages[ $slug ] = $cur;
			store_save_checked( 'pages', $pages );
			redirect( 'admin.php?section=pages&msg=ok' );

		case 'save_user':
			require_admin();
			$users = store_load( 'users', array() );
			$id = (int) $f( 'id' );
			$username = preg_replace( '/[^a-z0-9_\-]/i', '', $f( 'username' ) );
			$role = in_array( $f( 'role' ), array( 'admin', 'editor' ), true ) ? $f( 'role' ) : 'editor';
			$pw = $f( 'password' );
			if ( '' === $username ) { redirect( 'admin.php?section=users&msg=erreur' ); }
			foreach ( $users as $u ) {
				if ( strtolower( $u['username'] ) === strtolower( $username ) && (int) $u['id'] !== $id ) {
					redirect( 'admin.php?section=users&msg=existe' );
				}
			}
			$item = array(
				'id' => $id ?: ( count( $users ) ? max( array_column( $users, 'id' ) ) + 1 : 1 ),
				'username' => $username,
				'hash' => '' !== $pw ? password_hash( $pw, PASSWORD_DEFAULT ) : ( $id ? $users[ array_search( $id, array_column( $users, 'id' ) ) ]['hash'] : password_hash( 'flashfm107.2', PASSWORD_DEFAULT ) ),
				'role' => $role,
				'created' => now_ts(),
			);
			if ( $id ) {
				foreach ( $users as $i => $u ) { if ( (int) $u['id'] === $id ) { $item['created'] = $u['created']; $users[ $i ] = $item; } }
			} else {
				$users[] = $item;
			}
			store_save_checked( 'users', $users );
			redirect( 'admin.php?section=users&msg=ok' );

		case 'delete_user':
			require_admin();
			$id = (int) $f( 'id' );
			$me = current_user();
			if ( $me && (int) $me['id'] === $id ) { redirect( 'admin.php?section=users&msg=moi' ); }
			$users = array_values( array_filter( store_load( 'users', array() ), function ( $u ) use ( $id ) { return (int) $u['id'] !== $id; } ) );
			store_save_checked( 'users', $users );
			redirect( 'admin.php?section=users&msg=suppr' );

		case 'del_message':
			$id = (int) $f( 'id' );
			$all = array_values( array_filter( messages(), function ( $m ) use ( $id ) { return (int) $m['id'] !== $id; } ) );
			store_save_checked( 'messages', $all );
			redirect( 'admin.php?section=messages&msg=suppr' );
	}
	redirect( 'admin.php?section=' . $section . '&msg=erreur' );
}

/* ---------- Helpers admin ---------- */
function sanitize_label( $s ) { return trim( preg_replace( '/\s+/', ' ', (string) $s ) ); }
function sanitize_hhmm( $s ) { return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $s ) ? $s : ( preg_match( '/^24:00$/', $s ) ? '24:00' : '' ); }
function sanitize_hex( $s ) { return preg_match( '/^#[0-9a-fA-F]{6}$/', $s ) ? $s : '#B00020'; }
function esc_url( $s ) { $s = trim( (string) $s ); return filter_var( $s, FILTER_VALIDATE_URL ) ? $s : ( '' === $s ? '' : $s ); }
function wp_kses_lite( $html ) {
	// Balises sûres de base pour le contenu saisi dans l'admin, + assainissement
	// des attributs dangereux (on*, javascript:) pour éviter le XSS stocké.
	$html = strip_tags( (string) $html, '<p><br><strong><em><b><i><u><a><ul><ol><li><h2><h3><h4><img><blockquote>' );
	$html = preg_replace( '/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html );
	$html = preg_replace( '/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1="#"', $html );
	return $html;
}
function player_cfg_stations_default() {
	$s = settings();
	return isset( $s['player']['stations'] ) ? $s['player']['stations'] : array();
}


<?php
/**
 * Flash FM — site autonome (thème 2027) : contrôleur frontal.
 * Routes propres via .htaccess (fallback ?p=... accepté).
 */

require __DIR__ . '/lib.php';
require __DIR__ . '/views/layout.php';

/* Session démarrée avant tout affichage : les jetons CSRF des formulaires publics
   sont alors persistés même si la page dépasse le buffer de sortie. */
site_session_start();

/* Pas de cache navigateur/proxy : les contenus sont édités dans l'admin
   et doivent apparaître immédiatement. */
header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
header( 'Pragma: no-cache' );

/* ---------- Résolution de la route ---------- */
$path = '';
if ( isset( $_GET['p'] ) ) {
	$path = trim( (string) $_GET['p'], '/' );
} else {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '/';
	$base = rtrim( str_replace( '\\', '/', dirname( $_SERVER['SCRIPT_NAME'] ?? '/' ) ), '/' );
	$path = trim( preg_replace( '#^' . preg_quote( $base, '#' ) . '#', '', (string) $uri ), '/' );
}
$segments = '' === $path ? array() : explode( '/', $path );
$route = isset( $segments[0] ) ? $segments[0] : '';

/* ============================================================
 * API JSON interne (player)
 * ============================================================ */
if ( 'api' === $route ) {
	header( 'Content-Type: application/json; charset=utf-8' );
	$sub = isset( $segments[1] ) ? $segments[1] : '';
	if ( 'nowplaying' === $sub && isset( $segments[2] ) ) {
		echo json_encode( api_nowplaying( rawurldecode( $segments[2] ) ), JSON_UNESCAPED_UNICODE );
	} elseif ( 'playlist' === $sub ) {
		$st = isset( $_GET['station'] ) ? preg_replace( '/[^a-z0-9\-]/i', '', $_GET['station'] ) : '';
		echo json_encode( api_playlist( $st ), JSON_UNESCAPED_UNICODE );
	} elseif ( 'schedule' === $sub ) {
		$out = array();
		foreach ( grille() as $day => $slots ) {
			$out[ $day ] = array();
			foreach ( $slots as $slot ) {
				$em = find_emission( $slot[2] );
				$out[ $day ][] = array( $slot[0], $slot[1], $em ? $em['name'] : '' );
			}
		}
		echo json_encode( $out, JSON_UNESCAPED_UNICODE );
	} elseif ( 'preroll' === $sub ) {
		echo json_encode( api_preroll_next(), JSON_UNESCAPED_UNICODE );
	} else {
		http_response_code( 404 );
		echo json_encode( array( 'error' => 'not found' ) );
	}
	exit;
}

/* ============================================================
 * Formulaires publics (publicité / partenariat) — POST
 * ============================================================ */
function sanitize_text( $s ) { return trim( preg_replace( '/[<>]/', '', (string) $s ) ); }

function handle_public_form( $type ) {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) { return; }
	if ( empty( $_POST['freg_form'] ) || $_POST['freg_form'] !== $type ) { return; }
	if ( ! csrf_check() ) { return; }
	if ( ! empty( $_POST['freg_website'] ) ) { return; } // honeypot
	$f = function ( $k ) { return isset( $_POST[ $k ] ) ? trim( (string) $_POST[ $k ] ) : ''; };
	$email = isset( $_POST['freg_email'] ) ? filter_var( trim( (string) $_POST['freg_email'] ), FILTER_SANITIZE_EMAIL ) : '';
	$msg = array(
		'id' => count( messages() ) + 1,
		'type' => $type,
		'date' => now_ts(),
		'data' => array(
			'entreprise'   => $f( 'freg_entreprise' ),
			'nom'          => $f( 'freg_nom' ),
			'email'        => $email,
			'tel'          => $f( 'freg_tel' ),
			'organisation' => $f( 'freg_organisation' ),
			'souhaits'     => isset( $_POST['freg_souhaits'] ) && is_array( $_POST['freg_souhaits'] ) ? array_map( 'sanitize_text', $_POST['freg_souhaits'] ) : array(),
			'budget'       => $f( 'freg_budget' ),
			'type_event'   => $f( 'freg_type_event' ),
			'date_event'   => $f( 'freg_date_event' ),
			'lieu'         => $f( 'freg_lieu' ),
			'message'      => $f( 'freg_message' ),
		),
	);
	$all = messages();
	$all[] = $msg;
	$ok = store_save( 'messages', $all );

	$lines = array();
	foreach ( $msg['data'] as $k => $v ) {
		if ( is_array( $v ) ) { $v = implode( ', ', $v ); }
		if ( '' !== trim( (string) $v ) ) { $lines[] = ucfirst( $k ) . ' : ' . $v; }
	}
	$subject = ( 'publicite' === $type ? '[Site] Demande de publicité' : '[Site] Demande de partenariat ambassadeur' )
		. ' — ' . ( $msg['data']['entreprise'] ?: $msg['data']['nom'] ?: 'Nouveau message' );
	$to = setting( 'mail_' . $type, '' );
	if ( '' === $to ) { $to = setting( 'mail_to', setting( 'email', 'contact@flashfmlaradio.be' ) ); }
	send_mail( $to, $subject, implode( "\n", $lines ), $email );

	redirect( $ok ? $type . '?envoye=1' : $type . '?erreur=1' );
}

/* Formulaire public d'un concours : nom, prénom, commune, e-mail (+ réponse à la question) -> message stocké + e-mail */
function handle_concours_form() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) { return; }
	if ( empty( $_POST['freg_form'] ) || 'concours' !== $_POST['freg_form'] ) { return; }
	if ( ! empty( $_POST['freg_website'] ) ) { return; } // honeypot : silence total pour les bots
	if ( ! csrf_check() ) { redirect( 'concours?erreur=1' ); }
	$cid = isset( $_POST['freg_concours_id'] ) ? (int) $_POST['freg_concours_id'] : 0;
	$c = $cid > 0 ? concours_get( $cid ) : null;
	if ( ! $c ) {
		// Ancien formulaire (sans id, ex. page en cache) : repli sur le concours à la une, sinon le premier ouvert
		$c = concours_featured();
		if ( $c && 'open' !== concours_phase( $c ) ) { $c = null; }
		if ( ! $c ) {
			foreach ( concours_visible_items() as $cc ) {
				if ( 'open' === concours_phase( $cc ) ) { $c = $cc; break; }
			}
		}
	}
	if ( ! $c ) { redirect( 'concours?erreur=1' ); } // aucun concours recevable
	if ( 'open' !== concours_phase( $c ) ) { redirect( 'concours#concours-' . (int) $c['id'] ); } // la page affichera « clôturé »
	$f = function ( $k ) { return isset( $_POST[ $k ] ) ? trim( (string) $_POST[ $k ] ) : ''; };
	$email = filter_var( $f( 'freg_email' ), FILTER_SANITIZE_EMAIL );
	$reponse = sanitize_text( $f( 'freg_reponse' ) );
	$anchor = '#concours-' . (int) $c['id'];
	if ( '' === $f( 'freg_nom' ) || '' === $f( 'freg_prenom' ) || '' === $f( 'freg_commune' ) || ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
		redirect( 'concours?erreur=1' . $anchor );
	}
	if ( ! empty( $c['question'] ) && '' === $reponse ) {
		redirect( 'concours?erreur=1' . $anchor );
	}
	$msg = array(
		'id' => count( messages() ) + 1,
		'type' => 'concours',
		'date' => now_ts(),
		'data' => array(
			'nom'      => sanitize_text( $f( 'freg_nom' ) ),
			'prenom'   => sanitize_text( $f( 'freg_prenom' ) ),
			'commune'  => sanitize_text( $f( 'freg_commune' ) ),
			'email'    => $email,
			'reponse'  => $reponse,
			'concours' => isset( $c['title'] ) ? (string) $c['title'] : '',
		),
	);
	$all = messages();
	$all[] = $msg;
	$ok = store_save( 'messages', $all );

	$lines = array();
	foreach ( $msg['data'] as $k => $v ) {
		if ( '' !== trim( (string) $v ) ) { $lines[] = ucfirst( $k ) . ' : ' . $v; }
	}
	$to = ! empty( $c['mail_to'] ) ? $c['mail_to'] : setting( 'mail_to', setting( 'email', 'contact@flashfmlaradio.be' ) );
	$subject = '[Site] Participation au concours' . ( ! empty( $c['title'] ) ? ' — ' . $c['title'] : '' ) . ' — ' . $msg['data']['prenom'] . ' ' . $msg['data']['nom'];
	send_mail( $to, $subject, implode( "\n", $lines ), $email );

	redirect( $ok ? 'concours?envoye=1' . $anchor : 'concours?erreur=2' . $anchor );
}

if ( 'publicite' === $route ) { handle_public_form( 'publicite' ); }
if ( 'partenariat' === $route ) { handle_public_form( 'partenariat' ); }
if ( 'concours' === $route ) { handle_concours_form(); }

/* ============================================================
 * Pages
 * ============================================================ */
switch ( $route ) {
	case '':
		view_home();
		break;
	case 'actus':
		isset( $segments[1] ) ? view_actu( rawurldecode( $segments[1] ) ) : view_actus();
		break;
	case 'agenda':
		if ( setting( 'agenda_enabled', 1 ) ) { view_agenda(); } else { http_response_code( 404 ); view_404(); }
		break;
	case 'horoscope':
		if ( setting( 'horoscope_enabled', 1 ) ) { view_horoscope(); } else { http_response_code( 404 ); view_404(); }
		break;
	case 'grille':
		view_grille();
		break;
	case 'equipe':
		isset( $segments[1] ) ? view_animateur( rawurldecode( $segments[1] ) ) : view_equipe();
		break;
	case 'publicite':
		view_publicite();
		break;
	case 'partenariat':
		view_partenariat();
		break;
	case 'concours':
		view_concours();
		break;
	case 'cookies':
		view_cookies();
		break;
	case 'mentions-legales':
		view_page_static( 'mentions-legales', 'Mentions légales', 'Informations légales' );
		break;
	case 'contact':
		view_contact();
		break;
	case 'annonceurs':
		view_annonceurs();
		break;
	case 'recherche':
		view_recherche();
		break;
	case 'historique':
		view_historique();
		break;
	default:
		http_response_code( 404 );
		view_404();
		break;
}

/* ============================================================
 * Vues
 * ============================================================ */
function view_home() {
	$cs = current_show();
	$cur_em = $cs['current'] ? find_emission( $cs['current'][2] ) : null;
	$next_em = $cs['next'] ? find_emission( $cs['next'][2] ) : null;
	$posts = array_slice( posts(), 0, 3 );
	$stations = player_cfg_stations();
	fe_header( '', '' );
	?>
	<section class="fe-hero" id="fe-ecouter">
		<div class="fe-hero__bg" aria-hidden="true"></div>
		<div class="fe-hero__fx" aria-hidden="true"></div>
		<div class="fe-hero__eq" id="fe-hero-eq" aria-hidden="true"></div>
		<div class="fe-container fe-hero__inner">
			<span class="fe-hero__badge"><span class="fe-dot"></span> En direct — <?php echo date( 'H:i' ); ?></span>
			<h1><?php echo e( setting( 'hero_title', 'La radio qui bouge avec vous' ) ); ?></h1>
			<p class="fe-hero__slogan"><?php echo e( setting( 'hero_slogan' ) ); ?></p>
			<div class="fe-hero__cta">
				<a class="fe-btn" href="<?php echo url( '/#fe-ecouter' ); ?>" data-fe-stream="<?php echo e( isset( $stations[0]['slug'] ) ? $stations[0]['slug'] : 'flashfm' ); ?>">
					<svg viewBox="0 0 24 24" fill="currentColor" style="width:16px;height:16px"><path d="M8 5v14l11-7z"/></svg> Écouter en direct
				</a>
				<a class="fe-btn fe-btn--ghost" href="<?php echo url( 'grille' ); ?>">Voir la grille des programmes</a>
			</div>

			<div class="fe-hero__np" id="fe-hero-np">
				<img id="fe-hero-art" alt="" hidden>
				<div class="fe-hero__vinyl" id="fe-hero-vinyl" aria-hidden="true" hidden><i></i></div>
				<div class="fe-hero__np-body">
					<span class="fe-hero__np-label"><span class="fe-eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span> En direct maintenant</span>
					<div class="fe-hero__np-title" id="fe-hero-song">Flash FM 107.2</div>
					<div class="fe-hero__np-show" id="fe-hero-show"><?php echo $cur_em ? e( $cur_em['name'] ) : ''; ?></div>
					<div class="fe-hero__np-next" id="fe-hero-next"><?php echo $next_em ? 'Ensuite : ' . e( $next_em['name'] ) . ' à ' . e( $cs['next'][0] ) : ''; ?></div>
				</div>
			</div>
		</div>
		<div class="fe-marquee" aria-hidden="true">
			<div class="fe-marquee__track" id="fe-marquee-track">
				<?php foreach ( explode( '|', setting( 'marquee_text', 'EN DIRECT 107.2 FM|Flash FM|Couvin · Chimay|Infos locales · Musique · Hits' ) ) as $mq ) : ?>
					<span><?php echo e( trim( $mq ) ); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Concours « à la une » (si activé dans l'admin) -->
	<?php $concours_home = concours_featured(); if ( $concours_home ) : $phase_home = concours_phase( $concours_home ); ?>
	<section class="fe-band fe-band--concours">
		<div class="fe-container">
			<?php if ( ! empty( $concours_home['image'] ) ) : ?><img class="fe-band__img" src="<?php echo e( $concours_home['image'] ); ?>" alt="" loading="lazy"><?php endif; ?>
			<span class="fe-kicker" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.3);color:#fff">🎁 Concours</span>
			<h2><?php echo e( ! empty( $concours_home['title'] ) ? $concours_home['title'] : 'Grand concours' ); ?></h2>
			<?php if ( ! empty( $concours_home['prize'] ) ) : ?><p><strong>À gagner :</strong> <?php echo e( $concours_home['prize'] ); ?></p><?php endif; ?>
			<p><?php
				if ( 'open' === $phase_home ) { echo 'Les participations sont ouvertes — tentez votre chance !'; }
				elseif ( 'upcoming' === $phase_home && ! empty( $concours_home['start'] ) ) { echo 'Ouverture des participations le ' . e( date( 'd/m/Y', strtotime( $concours_home['start'] ) ) ) . '.'; }
				else { echo 'Les participations sont clôturées pour ce concours.'; }
			?></p>
			<a class="fe-btn" href="<?php echo url( 'concours' ) . '#concours-' . (int) $concours_home['id']; ?>"><?php echo 'open' === $phase_home ? 'Participer' : 'Voir le concours'; ?></a>
		</div>
	</section>
	<?php endif; ?>

	<!-- À suivre -->
	<section class="fe-section">
		<div class="fe-container">
			<div class="fe-upnext">
				<div class="fe-upnext__now">
					<span class="fe-kicker">En ce moment</span>
					<div class="fe-upnext__now-title" id="fe-now-name"><?php echo $cur_em ? e( $cur_em['name'] ) : 'Flash FM'; ?></div>
					<div class="fe-upnext__now-time" id="fe-now-time"><?php echo $cs['current'] ? e( $cs['current'][0] . ' – ' . $cs['current'][1] ) : ''; ?></div>
					<p id="fe-now-next"><?php echo $next_em ? 'Ensuite : ' . e( $next_em['name'] ) . ' à ' . e( $cs['next'][0] ) : ''; ?></p>
				</div>
				<div>
					<span class="fe-kicker">À suivre aujourd’hui</span>
					<div class="fe-upnext__list" id="fe-upnext-list">
						<?php
						$g = grille();
						$shown = 0;
						$mins = (int) date( 'G' ) * 60 + (int) date( 'i' );
						foreach ( $g[ (int) date( 'N' ) ] as $slot ) {
							if ( h2m( $slot[0] ) > $mins && $shown < 2 ) {
								$em = find_emission( $slot[2] );
								echo '<div class="fe-upnext__item"><span class="fe-upnext__time">' . e( $slot[0] . ' – ' . $slot[1] ) . '</span><span class="fe-upnext__name">' . e( $em ? $em['name'] : '' ) . '</span></div>';
								$shown++;
							}
						}
						if ( ! $shown ) {
							echo '<div class="fe-upnext__item"><span class="fe-upnext__time">Toute la nuit</span><span class="fe-upnext__name">Musique de Nuit</span></div>';
						}
						?>
					</div>
					<p class="fe-upnext__more"><a class="fe-btn fe-btn--ghost" href="<?php echo url( 'grille' ); ?>">Grille complète</a></p>
				</div>
			</div>
		</div>
	</section>

	<!-- Actus -->
	<section class="fe-section fe-section--alt">
		<div class="fe-container">
			<span class="fe-kicker">Actus</span>
			<h2>La vie de la région</h2>
			<div class="fe-actus">
				<?php if ( $posts ) : foreach ( $posts as $p ) : ?>
					<article class="fe-actu">
						<a class="fe-actu__thumbwrap" href="<?php echo url( 'actus/' . $p['slug'] ); ?>">
							<?php if ( ! empty( $p['image'] ) ) : ?>
								<img class="fe-actu__thumb" src="<?php echo e( $p['image'] ); ?>" alt="" loading="lazy">
							<?php else : ?>
								<div class="fe-actu__thumb--ph">📰</div>
							<?php endif; ?>
						</a>
						<div class="fe-actu__body">
							<span class="fe-actu__date"><?php echo e( fmt_date( $p['date'] ) ); ?></span>
							<h3 class="fe-actu__title"><a href="<?php echo url( 'actus/' . $p['slug'] ); ?>"><?php echo e( $p['title'] ); ?></a><?php if ( ! empty( $p['audio'] ) ) : ?> <span class="fe-actu__podcast" title="Podcast disponible">🎧</span><?php endif; ?></h3>
							<p><?php echo e( $p['excerpt'] ); ?></p>
						</div>
					</article>
				<?php endforeach; else : ?>
					<p style="color:var(--grey)"><?php echo e( setting( 'actus_fallback' ) ); ?></p>
				<?php endif; ?>
			</div>
			<div class="fe-actus__all"><a class="fe-btn fe-btn--ghost" href="<?php echo url( 'actus' ); ?>">Toutes les actus</a></div>
		</div>
	</section>

	<!-- Agenda -->
	<?php $agenda_home = setting( 'agenda_enabled', 1 ) ? agenda_upcoming( 3 ) : array(); if ( $agenda_home ) : ?>
	<section class="fe-section">
		<div class="fe-container">
			<span class="fe-kicker">Agenda</span>
			<h2>Les prochains événements</h2>
			<div class="fe-agenda">
				<?php foreach ( $agenda_home as $ev ) : render_agenda_card( $ev ); endforeach; ?>
			</div>
			<div class="fe-actus__all"><a class="fe-btn fe-btn--ghost" href="<?php echo url( 'agenda' ); ?>">Tout l'agenda</a></div>
		</div>
	</section>
	<?php endif; ?>

	<!-- Nos radios -->
	<section class="fe-section">
		<div class="fe-container">
			<span class="fe-kicker">Nos radios</span>
			<h2>Deux radios, une même énergie</h2>
			<div class="fe-radios">
				<?php
				$radio_desc = array(
					'flashfm' => 'Flash FM 107.2 FM — Couvin · Chimay : le son de votre région, en direct sur le net.',
				);
				foreach ( $stations as $st ) :
					$grad = 'linear-gradient(120deg,' . $st['color'] . ',' . ( isset( $st['accent'] ) ? $st['accent'] : $st['color'] ) . ')';
					$st_logo = station_logo_url( $st );
				?>
					<div class="fe-radio-card" style="--card-grad:<?php echo e( $grad ); ?>">
						<?php if ( $st_logo ) : ?><img class="fe-radio-card__logo" src="<?php echo e( $st_logo ); ?>" alt="<?php echo e( $st['name'] ); ?>"><?php endif; ?>
						<span class="fe-radio-card__freq"><?php echo e( $st['freq'] ); ?></span>
						<p><?php echo e( isset( $radio_desc[ $st['slug'] ] ) ? $radio_desc[ $st['slug'] ] : $st['name'] ); ?></p>
						<a class="fe-radio-card__listen" href="<?php echo url( '/#fe-ecouter' ); ?>" data-fe-stream="<?php echo e( $st['slug'] ); ?>">
							<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg> Écouter
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- DanceFloor System -->
	<section class="fe-section fe-section--alt">
		<div class="fe-container">
			<div class="fe-feature">
				<?php if ( setting( 'img_dancefloor' ) ) : ?><img class="fe-feature__img" src="<?php echo e( setting( 'img_dancefloor' ) ); ?>" alt="DanceFloor System — platines" loading="lazy"><?php endif; ?>
				<div class="fe-feature__overlay"></div>
				<div class="fe-feature__body">
					<span class="fe-kicker"><?php echo e( setting( 'bloc_dancefloor_kicker', 'Mercredi 19h → 23h30' ) ); ?></span>
					<h2><?php echo e( setting( 'bloc_dancefloor_title', 'DanceFloor System' ) ); ?></h2>
					<p><?php echo e( setting( 'bloc_dancefloor_text' ) ); ?></p>
					<?php if ( setting( 'facebook_dfs' ) ) : ?><a class="fe-btn" href="<?php echo e( setting( 'facebook_dfs' ) ); ?>" target="_blank" rel="noopener">La page de l’émission</a><?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<!-- Rejoignez-nous -->
	<section class="fe-section">
		<div class="fe-container">
			<div class="fe-split">
				<div class="fe-split__card fe-split__card--grad">
					<span class="fe-kicker">Rejoignez-nous</span>
					<h2><?php echo e( setting( 'bloc_animateur_title', 'Devient animateur sur Flash FM' ) ); ?></h2>
					<ul class="fe-checklist">
						<li>Tu aimes la musique ?</li>
						<li>Tu as un peu de temps libre à partager ?</li>
						<li>Tu t’exprimes correctement ?</li>
						<li>Tu as envie de devenir animateur radio ?</li>
					</ul>
					<p class="fe-lead"><?php echo e( setting( 'bloc_animateur_text' ) ); ?></p>
					<div class="fe-split__actions">
						<?php if ( setting( 'bloc_animateur_mail' ) ) : ?><a class="fe-btn fe-btn--blue" href="mailto:<?php echo e( setting( 'bloc_animateur_mail' ) ); ?>">Envoyer ma candidature</a><?php endif; ?>
					</div>
				</div>
				<div class="fe-split__card">
					<span class="fe-kicker">Événements</span>
					<h2>Devenez ambassadeur de la radio</h2>
					<p class="fe-lead">Vous organisez un événement dans la région ? Nous en parlons à l’antenne et sur nos réseaux : remplissez le formulaire de partenariat.</p>
					<div class="fe-split__actions">
						<a class="fe-btn" href="<?php echo url( 'partenariat' ); ?>">Demander un partenariat</a>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- Bandeau publicité -->
	<section class="fe-band">
		<div class="fe-container">
			<span class="fe-kicker" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.3);color:#fff">Annonceurs</span>
			<h2><?php echo e( setting( 'bandeau_pub_title', 'Boostez la visibilité de votre activité !' ) ); ?></h2>
			<p><?php echo e( setting( 'bandeau_pub_text' ) ); ?></p>
			<a class="fe-btn" href="<?php echo url( 'publicite' ); ?>">Demander une offre</a>
		</div>
	</section>

	<!-- Partenaires -->
	<section class="fe-section">
		<div class="fe-container">
			<span class="fe-kicker">Nos partenaires</span>
			<h2>Ils nous soutiennent</h2>
			<div class="fe-partners">
				<?php foreach ( partenaires() as $p ) : ?>
					<div class="fe-partner">
						<?php if ( ! empty( $p['image'] ) ) : ?><img class="fe-partner__logo" src="<?php echo e( $p['image'] ); ?>" alt="<?php echo e( $p['name'] ); ?>" loading="lazy"><?php endif; ?>
						<div class="fe-partner__name"><?php echo e( $p['name'] ); ?></div>
						<div class="fe-partner__tag"><?php echo e( $p['tag'] ); ?></div>
						<?php if ( ! empty( $p['url'] ) ) : ?><a href="<?php echo e( $p['url'] ); ?>" target="_blank" rel="noopener"><?php echo e( preg_replace( '#^https?://#', '', $p['url'] ) ); ?></a><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="fe-actus__all"><a class="fe-btn fe-btn--ghost" href="<?php echo url( 'annonceurs' ); ?>">Tous nos partenaires</a></div>
		</div>
	</section>
	<?php
	fe_footer();
}

function actu_card( $p ) {
	?>
	<article class="fe-actu">
		<a class="fe-actu__thumbwrap" href="<?php echo url( 'actus/' . $p['slug'] ); ?>">
			<?php if ( ! empty( $p['image'] ) ) : ?>
				<img class="fe-actu__thumb" src="<?php echo e( $p['image'] ); ?>" alt="" loading="lazy">
			<?php else : ?>
				<div class="fe-actu__thumb--ph">📰</div>
			<?php endif; ?>
		</a>
		<div class="fe-actu__body">
			<span class="fe-actu__date"><?php echo e( fmt_date( $p['date'] ) ); ?></span>
			<h3 class="fe-actu__title"><a href="<?php echo url( 'actus/' . $p['slug'] ); ?>"><?php echo e( $p['title'] ); ?></a><?php if ( ! empty( $p['audio'] ) ) : ?> <span class="fe-actu__podcast" title="Podcast disponible">🎧</span><?php endif; ?></h3>
			<p><?php echo e( $p['excerpt'] ); ?></p>
		</div>
	</article>
	<?php
}

function view_actus() {
	$all = posts();
	fe_header( 'Actus', 'actus' );
	page_title_block( 'Flash FM', 'Actus — La vie de la région' );
	?>
	<section class="fe-section">
		<div class="fe-container">
			<form method="get" action="<?php echo url( 'recherche' ); ?>" class="fe-form" style="margin-top:0;margin-bottom:10px;padding:14px 18px;display:flex;gap:10px">
				<input type="search" name="q" placeholder="Rechercher une actu…" style="flex:1;background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:12px;color:var(--ink);padding:11px 14px;font:inherit">
				<button type="submit" class="fe-btn" style="min-height:44px;padding:11px 22px">Rechercher</button>
			</form>
			<div class="fe-posts">
				<?php if ( $all ) : foreach ( $all as $p ) { actu_card( $p ); } else : ?>
					<p style="grid-column:1/-1;color:var(--grey)">Aucun article pour le moment.</p>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	fe_footer();
}

function view_actu( $slug ) {
	$p = find_post( $slug );
	if ( ! $p ) { http_response_code( 404 ); view_404(); return; }
	fe_header( $p['title'], 'actus' );
	page_title_block( fmt_date( $p['date'] ), $p['title'] );
	?>
	<div class="fe-content">
		<?php if ( ! empty( $p['image'] ) ) : ?><img src="<?php echo e( $p['image'] ); ?>" alt="<?php echo e( $p['title'] ); ?>"><?php endif; ?>
		<?php echo $p['content']; ?>
		<?php if ( ! empty( $p['audio'] ) ) : ?>
		<div class="fe-podcast">
			<div class="fe-podcast__head">
				<span class="fe-podcast__badge" aria-hidden="true">🎧</span>
				<div>
					<span class="fe-kicker">Podcast de l'actu</span>
					<strong class="fe-podcast__name"><?php echo e( $p['title'] ); ?></strong>
				</div>
			</div>
			<p class="fe-podcast__preroll" hidden>📣 Spot publicitaire…</p>
			<audio preload="none" src="<?php echo e( $p['audio'] ); ?>"></audio>
			<div class="fe-podcast__player">
				<button type="button" class="fe-podcast__play" aria-label="Lire le podcast">
					<svg class="ic-play" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
					<svg class="ic-pause" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
				</button>
				<div class="fe-podcast__bar" role="slider" tabindex="0" aria-label="Progression de la lecture" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
					<div class="fe-podcast__fill"></div>
					<div class="fe-podcast__knob"></div>
				</div>
				<span class="fe-podcast__time">0:00<?php if ( ! empty( $p['audio_duration'] ) ) : ?> / <?php echo e( fmt_duration( (int) $p['audio_duration'] ) ); ?><?php endif; ?></span>
			</div>
			<p class="fe-podcast__meta">Un spot de nos partenaires précède chaque lecture.</p>
		</div>
		<script src="<?php echo asset( 'podcast.js' ); ?>?v=2027.2" defer></script>
		<?php endif; ?>
		<p style="margin-top:32px"><a class="fe-btn fe-btn--ghost" href="<?php echo url( 'actus' ); ?>">← Toutes les actus</a></p>
	</div>
	<?php
	fe_footer();
}

function render_agenda_card( $ev ) {
	$ts = strtotime( $ev['date'] );
	$days = array( 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim' );
	$months = array( '', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.' );
	$wd = $ts ? $days[ (int) date( 'N', $ts ) - 1 ] : '';
	$day = $ts ? date( 'j', $ts ) : '';
	$month = $ts ? $months[ (int) date( 'n', $ts ) ] : '';
	$hue = abs( crc32( $ev['commune'] ? $ev['commune'] : $ev['title'] ) ) % 360;
	$href = $ev['link'];
	$loc = trim( $ev['village'] . ( $ev['village'] && $ev['commune'] && $ev['village'] !== $ev['commune'] ? ', ' : '' ) . $ev['commune'], ', ' );
	$place = $loc . ( $loc && $ev['address'] ? ' — ' . $ev['address'] : $ev['address'] );
	?>
	<article class="fe-agenda-card" style="--chip-h:<?php echo (int) $hue; ?>">
		<div class="fe-agenda-card__badge" aria-hidden="true">
			<span class="fe-agenda-card__wd"><?php echo e( $wd ); ?></span>
			<span class="fe-agenda-card__day"><?php echo e( $day ); ?></span>
			<span class="fe-agenda-card__month"><?php echo e( $month ); ?></span>
		</div>
		<div class="fe-agenda-card__body">
			<div class="fe-agenda-card__meta">
				<?php if ( $ev['commune'] ) : ?><span class="fe-agenda-card__commune"><?php echo e( $ev['commune'] ); ?></span><?php endif; ?>
				<?php if ( agenda_time_label( $ev ) ) : ?><span class="fe-agenda-card__time"><?php echo e( agenda_time_label( $ev ) ); ?></span><?php endif; ?>
			</div>
			<h3 class="fe-agenda-card__title"><?php if ( $href ) : ?><a href="<?php echo e( $href ); ?>" target="_blank" rel="noopener"><?php echo e( $ev['title'] ); ?></a><?php else : echo e( $ev['title'] ); endif; ?></h3>
			<?php if ( $place ) : ?><p class="fe-agenda-card__place">📍 <?php echo e( $place ); ?></p><?php endif; ?>
			<?php if ( $ev['description'] ) : ?><p class="fe-agenda-card__desc"><?php echo e( $ev['description'] ); ?></p><?php endif; ?>
			<?php if ( $href ) : ?><a class="fe-agenda-card__link" href="<?php echo e( $href ); ?>" target="_blank" rel="noopener">En savoir plus →</a><?php endif; ?>
		</div>
	</article>
	<?php
}

function view_agenda() {
	$events = agenda_upcoming();
	fe_header( 'Agenda', 'agenda' );
	page_title_block( 'Flash FM', 'Agenda — les événements à venir' );
	?>
	<section class="fe-section">
		<div class="fe-container">
			<?php if ( $events ) : ?>
			<div class="fe-agenda">
				<?php foreach ( $events as $ev ) : render_agenda_card( $ev ); endforeach; ?>
			</div>
			<?php else : ?>
			<p style="color:var(--grey)">Aucun événement à venir pour le moment. Revenez bientôt !</p>
			<?php endif; ?>
		</div>
	</section>
	<?php
	fe_footer();
}

function view_grille() {
	$days = array( 1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche' );
	$today = (int) date( 'N' );
	$g = grille();
	fe_header( 'Grille des programmes', 'grille' );
	?>
	<section class="fe-grille-intro">
		<div class="fe-container">
			<h1>La grille des programmes</h1>
			<p>7 jours de musique, d’émissions et de bons sons — clique sur un jour pour découvrir le programme.</p>
			<div class="fe-grille-days" id="fe-grille-days">
				<?php foreach ( $days as $num => $label ) : ?>
					<button class="fe-grille-day-btn<?php echo $num === $today ? ' is-active' : ''; ?>" data-day="<?php echo $num; ?>"><?php echo e( $label ); ?><?php echo $num === $today ? ' •' : ''; ?></button>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<div class="fe-grille-wrap">
		<?php foreach ( $days as $num => $label ) : ?>
			<div class="fe-grille__day<?php echo $num === $today ? ' is-active' : ''; ?>" id="fe-grille-day-<?php echo $num; ?>" data-daynum="<?php echo $num; ?>">
				<?php foreach ( $g[ $num ] as $slot ) :
					$em = find_emission( $slot[2] );
					$anim = $em && ! empty( $em['animateur_id'] ) ? find_animateur( $em['animateur_id'] ) : null;
					$live = ( $num === $today ) && ( (int) date( 'G' ) * 60 + (int) date( 'i' ) ) >= h2m( $slot[0] ) && ( (int) date( 'G' ) * 60 + (int) date( 'i' ) ) < h2m( $slot[1] );
				?>
					<div class="fe-slot<?php echo $live ? ' fe-slot--live' : ''; ?>" data-start="<?php echo e( $slot[0] ); ?>" data-end="<?php echo e( $slot[1] ); ?>">
						<span class="fe-slot__emoji"><?php if ( $em && ! empty( $em['image'] ) ) : ?><img src="<?php echo e( $em['image'] ); ?>" alt="" loading="lazy"><?php else : ?><?php echo $em ? emission_emoji( $em['name'] ) : '🎶'; ?><?php endif; ?></span>
						<span class="fe-slot__time"><?php echo e( $slot[0] . ' – ' . $slot[1] ); ?></span>
						<span class="fe-slot__name"><?php echo $em ? e( $em['name'] ) : ''; ?></span>
						<?php if ( $anim ) : ?><span class="fe-slot__anim">avec <a href="<?php echo url( 'equipe/' . $anim['slug'] ); ?>"><?php echo e( $anim['name'] ); ?></a></span><?php endif; ?>
						<?php if ( $em && ! empty( $em['description'] ) ) : ?><span class="fe-slot__desc"><?php echo e( $em['description'] ); ?></span><?php endif; ?>
						<span class="fe-slot__live-badge"<?php echo $live ? '' : ' hidden'; ?>><span class="fe-dot"></span> On air</span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	fe_footer();
}

function view_equipe() {
	fe_header( 'L’équipe', 'equipe' );
	page_title_block( 'Flash FM', 'Découvrez notre équipe d’animateurs' );
	?>
	<section class="fe-section">
		<div class="fe-container">
			<div class="fe-partners" style="grid-template-columns:repeat(4,1fr)">
				<?php foreach ( animateurs() as $a ) : ?>
					<div class="fe-partner">
						<a href="<?php echo url( 'equipe/' . $a['slug'] ); ?>">
							<?php if ( ! empty( $a['photo'] ) ) : ?><img src="<?php echo e( $a['photo'] ); ?>" alt="<?php echo e( $a['name'] ); ?>" style="width:100px;height:100px;border-radius:50%;object-fit:cover;margin:0 auto 12px" loading="lazy"><?php endif; ?>
							<div class="fe-partner__name"><?php echo e( $a['name'] ); ?></div>
						</a>
						<div class="fe-partner__tag"><?php echo e( $a['role'] ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
	fe_footer();
}

function view_animateur( $slug ) {
	$a = find_animateur_slug( $slug );
	if ( ! $a ) { http_response_code( 404 ); view_404(); return; }
	$ems = array();
	foreach ( emissions() as $em ) { if ( ! empty( $em['animateur_id'] ) && (int) $em['animateur_id'] === (int) $a['id'] ) { $ems[] = $em; } }
	fe_header( $a['name'], 'equipe' );
	page_title_block( 'L’équipe', $a['name'] );
	?>
	<div class="fe-content">
		<?php if ( ! empty( $a['photo'] ) ) : ?><img src="<?php echo e( $a['photo'] ); ?>" alt="<?php echo e( $a['name'] ); ?>" style="max-width:220px;border-radius:50%"><?php endif; ?>
		<p><strong><?php echo e( $a['role'] ); ?></strong></p>
		<?php if ( ! empty( $a['bio'] ) ) : ?><p><?php echo e( $a['bio'] ); ?></p><?php endif; ?>
		<?php if ( $ems ) : ?>
			<h2>Ses émissions</h2>
			<ul class="fe-bullets">
				<?php foreach ( $ems as $em ) : ?>
					<li><strong><?php echo e( $em['name'] ); ?></strong><?php if ( ! empty( $em['description'] ) ) : ?> — <?php echo e( $em['description'] ); ?><?php endif; ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<p style="margin-top:32px"><a class="fe-btn fe-btn--ghost" href="<?php echo url( 'equipe' ); ?>">← Toute l’équipe</a></p>
	</div>
	<?php
	fe_footer();
}

function form_success() {
	return isset( $_GET['envoye'] ) && '1' === $_GET['envoye'];
}

function view_publicite() {
	$cfg = page_cfg( 'publicite' );
	fe_header( isset( $cfg['title'] ) ? $cfg['title'] : 'Publicité', 'publicite' );
	page_title_block( 'Annonceurs', isset( $cfg['title'] ) ? $cfg['title'] : 'Publicité sur Flash FM' );
	?>
	<div class="fe-content" style="max-width:860px">
		<?php if ( ! empty( $cfg['intro'] ) ) : ?><p class="fe-lead"><?php echo e( $cfg['intro'] ); ?></p><?php endif; ?>
		<?php if ( setting( 'img_pub' ) ) : ?><img src="<?php echo e( setting( 'img_pub' ) ); ?>" alt="Publicité sur Flash FM"><?php endif; ?>
		<?php if ( setting( 'pub_contact' ) ) : ?><p><strong>Contactez notre responsable publicitaire</strong><br><?php echo e( setting( 'pub_contact' ) ); ?></p><?php endif; ?>

		<?php if ( form_success() ) : ?>
			<div class="fe-form__success" role="status">Merci ! Votre demande a bien été envoyée. Notre équipe commerciale vous recontactera rapidement.</div>
		<?php endif; ?>
		<?php if ( isset( $_GET['erreur'] ) ) : ?>
			<div class="fe-form__success" role="alert" style="background:rgba(210,23,35,.12);border:1px solid rgba(210,23,35,.5)">Votre demande n’a pas pu être enregistrée (problème d’écriture sur le serveur). Réessayez ou contactez-nous directement.</div>
		<?php endif; ?>

		<form class="fe-form" method="post" action="<?php echo url( 'publicite' ); ?>">
			<?php echo csrf_field(); ?>
			<input type="hidden" name="freg_form" value="publicite">
			<div class="fe-form__honeypot" aria-hidden="true"><label for="freg-website">Ne pas remplir ce champ</label><input type="text" id="freg-website" name="freg_website" tabindex="-1" autocomplete="off"></div>
			<div class="fe-form__row">
				<div class="fe-form__field"><label for="freg-entreprise">Nom de l’entreprise <span class="req">*</span></label><input type="text" id="freg-entreprise" name="freg_entreprise" required maxlength="150"></div>
				<div class="fe-form__field"><label for="freg-nom">Personne de contact <span class="req">*</span></label><input type="text" id="freg-nom" name="freg_nom" required maxlength="150"></div>
			</div>
			<div class="fe-form__row">
				<div class="fe-form__field"><label for="freg-email">E-mail <span class="req">*</span></label><input type="email" id="freg-email" name="freg_email" required maxlength="150"></div>
				<div class="fe-form__field"><label for="freg-tel">Téléphone</label><input type="tel" id="freg-tel" name="freg_tel" maxlength="40"></div>
			</div>
			<fieldset class="fe-form__field" style="border:0">
				<legend class="fe-form__checks-label">Vos souhaits</legend>
				<div class="fe-form__checks">
					<label class="fe-form__check"><input type="checkbox" name="freg_souhaits[]" value="Spot radio sur Flash FM 107.2 FM"> Spot radio sur Flash FM (107.2 FM)</label>
					<label class="fe-form__check"><input type="checkbox" name="freg_souhaits[]" value="Campagne sur Flash FM 107.2 FM"> Campagne sur Flash FM (107.2 FM)</label>
					<label class="fe-form__check"><input type="checkbox" name="freg_souhaits[]" value="Sponsoring d'émission"> Sponsoring d’émission</label>
					<label class="fe-form__check"><input type="checkbox" name="freg_souhaits[]" value="Visibilité sur le site web"> Visibilité sur le site web</label>
					<label class="fe-form__check"><input type="checkbox" name="freg_souhaits[]" value="Communication lors d'un événement"> Communication lors d’un événement</label>
				</div>
				<p class="fe-form__hint">Plusieurs choix possibles.</p>
			</fieldset>
			<div class="fe-form__field">
				<label for="freg-budget">Budget indicatif</label>
				<select id="freg-budget" name="freg_budget">
					<option value="">— Choisir —</option>
					<option>Moins de 500 €</option><option>500 € – 1 500 €</option><option>1 500 € – 5 000 €</option><option>Plus de 5 000 €</option>
				</select>
			</div>
			<div class="fe-form__field"><label for="freg-message">Votre projet, vos objectifs</label><textarea id="freg-message" name="freg_message" placeholder="Décrivez votre activité, votre cible et ce que vous attendez de la radio…"></textarea></div>
			<p class="fe-form__submit"><button type="submit" class="fe-btn">Envoyer ma demande</button></p>
		</form>

		<section class="fe-engagement">
			<h2>Notre engagement</h2>
			<p>Les médias de proximité visent un territoire moins étendu que les autres médias et peuvent donc promouvoir vos activités à un tarif bien plus abordable que les supports de grande envergure.</p>
			<p>Les nouveaux moyens techniques et le savoir-faire des supports de proximité permettent aujourd’hui de produire du contenu de grande qualité. La « radio locale » s’est professionnalisée, et le contenu dynamique et formaté sur internet est accessible à tous.</p>
		</section>
	</div>
	<?php
	fe_footer();
}

function view_partenariat() {
	$cfg = page_cfg( 'partenariat' );
	fe_header( isset( $cfg['title'] ) ? $cfg['title'] : 'Partenariat', 'partenariat' );
	page_title_block( 'Rejoignez-nous', isset( $cfg['title'] ) ? $cfg['title'] : 'Devenez ambassadeur de Flash FM !' );
	?>
	<div class="fe-content" style="max-width:860px">
		<?php if ( ! empty( $cfg['intro'] ) ) : ?><p class="fe-lead"><?php echo e( $cfg['intro'] ); ?></p><?php endif; ?>

		<?php if ( form_success() ) : ?>
			<div class="fe-form__success" role="status">Merci ! Votre demande de partenariat a bien été envoyée. Nous revenons vers vous très vite.</div>
		<?php endif; ?>
		<?php if ( isset( $_GET['erreur'] ) ) : ?>
			<div class="fe-form__success" role="alert" style="background:rgba(210,23,35,.12);border:1px solid rgba(210,23,35,.5)">Votre demande n’a pas pu être enregistrée (problème d’écriture sur le serveur). Réessayez ou contactez-nous directement.</div>
		<?php endif; ?>

		<form class="fe-form" method="post" action="<?php echo url( 'partenariat' ); ?>">
			<?php echo csrf_field(); ?>
			<input type="hidden" name="freg_form" value="partenariat">
			<div class="fe-form__honeypot" aria-hidden="true"><label for="freg-website">Ne pas remplir ce champ</label><input type="text" id="freg-website" name="freg_website" tabindex="-1" autocomplete="off"></div>
			<div class="fe-form__row">
				<div class="fe-form__field"><label for="freg-nom">Votre nom <span class="req">*</span></label><input type="text" id="freg-nom" name="freg_nom" required maxlength="150"></div>
				<div class="fe-form__field"><label for="freg-organisation">Organisation / association</label><input type="text" id="freg-organisation" name="freg_organisation" maxlength="150"></div>
			</div>
			<div class="fe-form__row">
				<div class="fe-form__field"><label for="freg-email">E-mail <span class="req">*</span></label><input type="email" id="freg-email" name="freg_email" required maxlength="150"></div>
				<div class="fe-form__field"><label for="freg-tel">Téléphone</label><input type="tel" id="freg-tel" name="freg_tel" maxlength="40"></div>
			</div>
			<div class="fe-form__row">
				<div class="fe-form__field">
					<label for="freg-type-event">Type d’événement souhaité <span class="req">*</span></label>
					<select id="freg-type-event" name="freg_type_event" required>
						<option value="">— Choisir —</option>
						<option>Concert / soirée musicale</option>
						<option>Compétition sportive</option>
						<option>Marché / brocante / fête locale</option>
						<option>Spectacle / théâtre</option>
						<option>Autre</option>
					</select>
				</div>
				<div class="fe-form__field"><label for="freg-date-event">Date de l’événement <span class="req">*</span></label><input type="date" id="freg-date-event" name="freg_date_event" required></div>
			</div>
			<div class="fe-form__field"><label for="freg-lieu">Lieu de l’événement</label><input type="text" id="freg-lieu" name="freg_lieu" maxlength="200" placeholder="Ex. : Salle des fêtes de Couvin"></div>
			<div class="fe-form__field"><label for="freg-message">Présentez votre événement</label><textarea id="freg-message" name="freg_message" placeholder="Nature de l’événement, programme, public attendu, ce dont vous avez besoin…"></textarea></div>
			<p class="fe-form__submit"><button type="submit" class="fe-btn">Envoyer ma demande de partenariat</button></p>
		</form>
	</div>
	<?php
	fe_footer();
}

function view_horoscope() {
	$horo = horoscope_today();
	$source = setting( 'horoscope_source', 'https://sergeducas.be' );
	$host = parse_url( $source, PHP_URL_HOST );
	fe_header( 'Horoscope du jour', 'horoscope' );
	page_title_block( 'Astrologie', 'Horoscope du jour' );
	?>
	<div class="fe-content" style="max-width:960px">
		<?php if ( ! empty( $horo['html'] ) ) : ?>
		<h2><?php echo ! empty( $horo['title'] ) ? e( $horo['title'] ) : 'Horoscope du ' . date( 'd/m/Y' ); ?></h2>
		<div class="fe-horo">
			<?php echo $horo['html']; ?>
		</div>
		<p class="fe-horo__src">Source : <a href="<?php echo e( $horo['link'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo e( $host ? $host : 'notre partenaire' ); ?></a> — <a href="<?php echo e( $horo['link'] ); ?>" target="_blank" rel="noopener noreferrer">lire l’horoscope complet chez notre partenaire</a></p>
		<?php else : ?>
		<p class="fe-lead">L’horoscope du jour sera publié un peu plus tard aujourd’hui. <a href="<?php echo e( $source ); ?>" target="_blank" rel="noopener noreferrer">Le retrouver directement sur <?php echo e( $host ? $host : 'le site du partenaire' ); ?></a>.</p>
		<?php endif; ?>
	</div>
	<?php
	fe_footer();
}

function view_concours() {
	$items = concours_visible_items();
	if ( ! $items ) {
		http_response_code( 404 );
		view_404();
		return;
	}
	$titles = array();
	foreach ( $items as $c ) { if ( ! empty( $c['title'] ) ) { $titles[] = $c['title']; } }
	fe_header( 'Concours', 'concours' );
	page_title_block( 'Grands jeux', $titles ? 'Les concours en cours' : 'Concours' );
	$fmt_d = function ( $d ) { $ts = strtotime( (string) $d ); return $ts ? date( 'd/m/Y', $ts ) : ''; };
	?>
	<div class="fe-content" style="max-width:860px">

		<?php if ( form_success() ) : ?>
			<div class="fe-form__success" role="status">Merci ! Votre participation a bien été enregistrée. Bonne chance !</div>
		<?php endif; ?>
		<?php if ( isset( $_GET['erreur'] ) ) : ?>
			<div class="fe-form__success" role="alert" style="background:rgba(210,23,35,.12);border:1px solid rgba(210,23,35,.5)"><?php
				if ( '2' === (string) $_GET['erreur'] ) {
					echo 'Votre participation n’a PAS pu être enregistrée (problème d’écriture sur le serveur — dossier data/ non accessible en écriture). Prévenez-nous par un autre moyen, merci !';
				} else {
					echo 'Certains champs sont manquants ou invalides (nom, prénom, commune, e-mail valide et réponse à la question requis).';
				}
			?></div>
		<?php endif; ?>

		<?php foreach ( $items as $c ) :
			$phase = concours_phase( $c );
			$cid = (int) $c['id'];
			$title = ! empty( $c['title'] ) ? $c['title'] : 'Concours';
			$dates_txt = '';
			if ( ! empty( $c['start'] ) && ! empty( $c['end'] ) ) { $dates_txt = 'Participations du ' . $fmt_d( $c['start'] ) . ' au ' . $fmt_d( $c['end'] ) . '.'; }
			elseif ( ! empty( $c['start'] ) ) { $dates_txt = 'Participations à partir du ' . $fmt_d( $c['start'] ) . '.'; }
			elseif ( ! empty( $c['end'] ) ) { $dates_txt = 'Participations jusqu’au ' . $fmt_d( $c['end'] ) . '.'; }
		?>
		<section class="fe-engagement fe-concours" id="concours-<?php echo $cid; ?>">
			<?php if ( ! empty( $c['image'] ) ) : ?><img class="fe-concours__img" src="<?php echo e( $c['image'] ); ?>" alt="<?php echo e( $title ); ?>" loading="lazy"><?php endif; ?>
			<h2><?php echo e( $title ); ?><?php if ( ! empty( $c['featured'] ) ) : ?> <span title="À la une sur l’accueil" style="color:var(--red)">★</span><?php endif; ?></h2>

			<?php if ( ! empty( $c['prize'] ) ) : ?>
			<p class="fe-lead"><span class="fe-kicker">À gagner</span><br><strong><?php echo e( $c['prize'] ); ?></strong></p>
			<?php endif; ?>

			<?php if ( '' !== $dates_txt ) : ?><p class="fe-lead"><?php echo e( $dates_txt ); ?></p><?php endif; ?>

			<?php if ( ! empty( $c['question'] ) ) : ?>
			<h3 style="margin-top:18px">La question</h3>
			<p class="fe-lead"><?php echo e( $c['question'] ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $c['rules'] ) ) : ?>
			<h3 style="margin-top:18px">Règles de participation</h3>
			<div><?php echo nl2br( e( $c['rules'] ) ); ?></div>
			<?php endif; ?>

			<?php if ( 'open' === $phase ) : ?>
			<form class="fe-form" method="post" action="<?php echo url( 'concours' ); ?>#concours-<?php echo $cid; ?>">
				<?php echo csrf_field(); ?>
				<input type="hidden" name="freg_form" value="concours">
				<input type="hidden" name="freg_concours_id" value="<?php echo $cid; ?>">
				<div class="fe-form__honeypot" aria-hidden="true"><label for="freg-website-<?php echo $cid; ?>">Ne pas remplir ce champ</label><input type="text" id="freg-website-<?php echo $cid; ?>" name="freg_website" tabindex="-1" autocomplete="off"></div>
				<?php if ( ! empty( $c['question'] ) ) : ?>
				<div class="fe-form__field"><label for="freg-reponse-<?php echo $cid; ?>">Votre réponse à la question <span class="req">*</span></label><input type="text" id="freg-reponse-<?php echo $cid; ?>" name="freg_reponse" required maxlength="200"></div>
				<?php endif; ?>
				<div class="fe-form__row">
					<div class="fe-form__field"><label for="freg-nom-<?php echo $cid; ?>">Nom <span class="req">*</span></label><input type="text" id="freg-nom-<?php echo $cid; ?>" name="freg_nom" required maxlength="100"></div>
					<div class="fe-form__field"><label for="freg-prenom-<?php echo $cid; ?>">Prénom <span class="req">*</span></label><input type="text" id="freg-prenom-<?php echo $cid; ?>" name="freg_prenom" required maxlength="100"></div>
				</div>
				<div class="fe-form__row">
					<div class="fe-form__field"><label for="freg-commune-<?php echo $cid; ?>">Commune <span class="req">*</span></label><input type="text" id="freg-commune-<?php echo $cid; ?>" name="freg_commune" required maxlength="100" placeholder="Ex. : Couvin, Chimay…"></div>
					<div class="fe-form__field"><label for="freg-email-<?php echo $cid; ?>">Adresse e-mail <span class="req">*</span></label><input type="email" id="freg-email-<?php echo $cid; ?>" name="freg_email" required maxlength="150"></div>
				</div>
				<p class="fe-form__submit"><button type="submit" class="fe-btn">Envoyer ma participation</button></p>
			</form>
			<?php elseif ( 'upcoming' === $phase ) : ?>
				<p class="fe-lead">Les participations à ce concours ne sont pas encore ouvertes<?php echo ! empty( $c['start'] ) ? ' (ouverture le ' . e( $fmt_d( $c['start'] ) ) . ')' : ''; ?>. Revenez bientôt !</p>
			<?php else : ?>
				<p class="fe-lead">Les participations à ce concours sont clôturées. Merci à toutes et à tous !</p>
			<?php endif; ?>
		</section>
		<?php endforeach; ?>

	</div>
	<?php
	fe_footer();
}

function view_cookies() {
	fe_header( 'Cookies', 'cookies' );
	page_title_block( 'Transparence', 'À quoi servent nos cookies ?' );
	?>
	<div class="fe-content">
		<p>Cette page explique quels cookies (et autres traceurs) sont utilisés sur le site de <strong><?php echo e( setting( 'site_name' ) ); ?></strong>, pourquoi, et comment vous pouvez contrôler leur utilisation.</p>
		<h2>1. Qu’est-ce qu’un cookie ?</h2>
		<p>Un cookie est un petit fichier texte déposé sur votre appareil (ordinateur, tablette, téléphone) lorsque vous consultez un site web. Il permet au site de mémoriser des informations pendant votre visite ou entre plusieurs visites : préférences, état de connexion, mesures d’audience, etc.</p>
		<h2>2. Les cookies que nous utilisons</h2>
		<table>
			<tr><th>Cookie</th><th>Finalité</th><th>Durée</th></tr>
			<tr><td>Consentement aux cookies</td><td>Mémorise votre choix affiché dans la bannière (accepter / refuser) pour ne plus vous la redemander à chaque visite.</td><td>6 mois</td></tr>
			<tr><td>Préférences du player audio</td><td>Mémorise la radio écoutée en dernier et le volume choisi (stockage local de votre navigateur, propre à notre site).</td><td>Jusqu’à votre effacement</td></tr>
			<tr><td>Session</td><td>Cookie strictement nécessaire au fonctionnement du site (sécurité des formulaires). Aucun ne sert à vous suivre à des fins publicitaires.</td><td>Session en cours</td></tr>
			<tr><td>Mesure d’audience</td><td>Si vous acceptez, statistiques anonymisées de fréquentation pour améliorer le site.</td><td>13 mois maximum</td></tr>
		</table>
		<h2>3. Contenus tiers intégrés</h2>
		<p>Certaines pages peuvent intégrer des contenus externes (liens Facebook, vidéos). Ces services peuvent déposer leurs propres cookies lorsque vous interagissez avec eux.</p>
		<h2>4. Gérer vos préférences</h2>
		<ul class="fe-bullets">
			<li>Vous pouvez à tout moment modifier votre choix via le bouton ci-dessous, qui réaffiche la bannière de consentement.</li>
			<li>Votre navigateur permet également de supprimer ou de bloquer les cookies (Chrome, Firefox, Safari, Edge : réglages → confidentialité).</li>
			<li>Bloquer tous les cookies peut empêcher certaines fonctionnalités (lecture mémorisée, formulaires sécurisés) de fonctionner correctement.</li>
		</ul>
		<p style="margin-top:24px"><button type="button" id="fe-cookie-reset" class="fe-btn">Réinitialiser mon choix de cookies</button></p>
		<h2>5. Contact</h2>
		<p>Pour toute question sur cette politique, écrivez-nous à <a href="mailto:<?php echo e( setting( 'email' ) ); ?>"><?php echo e( setting( 'email' ) ); ?></a>.</p>
	</div>
	<?php
	fe_footer();
}

function view_page_static( $slug, $default_title, $kicker ) {
	$cfg = page_cfg( $slug );
	$title = isset( $cfg['title'] ) && '' !== $cfg['title'] ? $cfg['title'] : $default_title;
	fe_header( $title, $slug );
	page_title_block( $kicker, $title );
	?>
	<div class="fe-content">
		<?php if ( ! empty( $cfg['content'] ) ) { echo $cfg['content']; } ?>
		<?php if ( 'mentions-legales' === $slug ) : $cpdf = comptes_pdf_info(); if ( $cpdf ) : ?>
		<hr>
		<h2>Comptes annuels</h2>
		<p>Conformément à ses obligations envers le CSA, l’ASBL publie ses derniers comptes annuels :</p>
		<p><a class="fe-btn" href="<?php echo e( $cpdf['url'] ); ?>" target="_blank" rel="noopener">📄 Consulter les comptes annuels (PDF — <?php echo e( round( $cpdf['size'] / 1024, 1 ) ); ?> Ko)</a></p>
		<?php endif; endif; ?>
	</div>
	<?php
	fe_footer();
}

function view_contact() {
	fe_header( 'Contact', 'contact' );
	page_title_block( 'Flash FM', 'Contactez-nous' );
	?>
	<div class="fe-content">
		<p>Une question ? N’hésitez pas à nous contacter ! Nous ferons de notre mieux pour vous répondre dans les plus brefs délais.</p>
		<h2><?php echo e( setting( 'site_name' ) ); ?></h2>
		<ul class="fe-bullets">
			<li><?php echo e( setting( 'address' ) ); ?></li>
			<?php if ( setting( 'phone' ) ) : ?><li><?php echo e( setting( 'phone' ) ); ?> (studio)</li><?php endif; ?>
			<?php if ( setting( 'phone2' ) ) : ?><li><?php echo e( setting( 'phone2' ) ); ?></li><?php endif; ?>
			<?php if ( setting( 'email' ) ) : ?><li><a href="mailto:<?php echo e( setting( 'email' ) ); ?>"><?php echo e( setting( 'email' ) ); ?></a></li><?php endif; ?>
		</ul>
		<?php if ( setting( 'pub_contact' ) ) : ?>
		<p><strong>Envie de faire votre publicité sur Flash FM ?</strong><br>Contactez notre responsable publicitaire : <?php echo e( setting( 'pub_contact' ) ); ?>. Ou utilisez notre <a href="<?php echo url( 'publicite' ); ?>">formulaire publicité</a>.</p>
		<?php endif; ?>
	</div>
	<?php
	fe_footer();
}

function view_annonceurs() {
	$cfg = page_cfg( 'annonceurs' );
	fe_header( isset( $cfg['title'] ) ? $cfg['title'] : 'Annonceurs & Partenaires', 'annonceurs' );
	page_title_block( 'Partenaires', isset( $cfg['title'] ) ? $cfg['title'] : 'Annonceurs & Partenaires' );
	?>
	<div class="fe-content" style="max-width:860px">
		<?php if ( ! empty( $cfg['intro'] ) ) : ?><p class="fe-lead"><?php echo e( $cfg['intro'] ); ?></p><?php endif; ?>
		<?php foreach ( partenaires() as $p ) : ?>
			<section class="fe-engagement">
				<?php if ( ! empty( $p['image'] ) ) : ?><img src="<?php echo e( $p['image'] ); ?>" alt="<?php echo e( $p['name'] ); ?>" style="max-height:72px;max-width:180px;object-fit:contain;margin-bottom:12px"><?php endif; ?>
				<h2><?php echo e( $p['name'] ); ?></h2>
				<p><?php echo e( $p['description'] ); ?></p>
				<?php if ( ! empty( $p['url'] ) ) : ?><p><a href="<?php echo e( $p['url'] ); ?>" target="_blank" rel="noopener"><?php echo e( $p['url'] ); ?></a></p><?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
	fe_footer();
}

function view_recherche() {
	$q = isset( $_GET['q'] ) ? trim( (string) $_GET['q'] ) : '';
	$results = array();
	if ( '' !== $q ) {
		foreach ( posts() as $p ) {
			if ( false !== mb_stripos( $p['title'] . ' ' . $p['excerpt'] . ' ' . strip_tags( $p['content'] ), $q ) ) {
				$results[] = $p;
			}
		}
	}
	fe_header( 'Recherche', '' );
	page_title_block( 'Recherche', 'Résultats pour « ' . $q . ' »' );
	?>
	<div class="fe-content">
		<form method="get" action="<?php echo url( 'recherche' ); ?>" class="fe-form" style="margin-top:0;padding:14px 18px;display:flex;gap:10px">
			<input type="search" name="q" value="<?php echo e( $q ); ?>" placeholder="Rechercher une actu…" style="flex:1;background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:12px;color:var(--ink);padding:11px 14px;font:inherit">
			<button type="submit" class="fe-btn" style="min-height:44px;padding:11px 22px">Rechercher</button>
		</form>
		<?php if ( $results ) : foreach ( $results as $p ) : ?>
			<h3 style="margin-top:24px"><a href="<?php echo url( 'actus/' . $p['slug'] ); ?>"><?php echo e( $p['title'] ); ?></a></h3>
			<p><?php echo e( $p['excerpt'] ); ?></p>
		<?php endforeach; else : ?>
			<p>Aucun résultat<?php echo '' !== $q ? ' pour « ' . e( $q ) . ' »' : ''; ?>.</p>
		<?php endif; ?>
	</div>
	<?php
	fe_footer();
}

function view_404() {
	fe_header( 'Page introuvable', '' );
	page_title_block( 'Oups', 'Cette page n’existe pas…' );
	?>
	<div class="fe-content" style="text-align:center">
		<p style="font-size:4.5rem;font-family:var(--font-d);font-weight:700;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent">404</p>
		<p>Mais la radio, elle, est bien en direct !</p>
		<p><a class="fe-btn" href="<?php echo url( '/' ); ?>">Retour à l’accueil</a></p>
	</div>
	<?php
	fe_footer();
}

function view_historique() {
	$cut = time() - 48 * 3600;
	$items = array();
	foreach ( api_playlist( '' ) as $row ) {
		if ( $row['played_at'] >= $cut && '' !== trim( $row['title'] ) ) {
			$items[] = $row;
		}
	}
	usort( $items, function ( $a, $b ) { return $b['played_at'] - $a['played_at']; } );
	fe_header( 'Historique 48h', '' );
	page_title_block( 'À l’antenne', 'Historique des dernières 48 heures' );
	?>
	<div class="fe-hist48">
		<p style="color:var(--grey);margin-bottom:8px">Tous les titres diffusés sur nos radios durant les 2 derniers jours (source : playlist du serveur de streaming).</p>
		<?php
		if ( ! $items ) :
			?>
			<p class="fe-hist48__empty">Aucun titre disponible pour le moment.</p>
			<?php
		else :
			$last_day = '';
			foreach ( $items as $row ) :
				$day_label = date( 'd/m/Y', $row['played_at'] );
				if ( $day_label !== $last_day ) :
					$last_day = $day_label;
					echo '<div class="fe-hist48__day">' . e( $day_label ) . '</div>';
				endif;
				$line = ( $row['artist'] ? $row['artist'] . ' — ' : '' ) . $row['title'];
				?>
				<div class="fe-hist48__item">
					<span class="fe-hist48__time"><?php echo e( date( 'H:i', $row['played_at'] ) ); ?></span>
					<span class="fe-hist48__song"><?php echo e( $line ); ?></span>
					<?php if ( ! empty( $row['station'] ) ) : ?><span class="fe-hist48__station"><?php echo e( $row['station'] ); ?></span><?php endif; ?>
				</div>
				<?php
			endforeach;
		endif;
		?>
	</div>
	<?php
	fe_footer();
}


<?php
/** Layout frontal thème 2027 : header, footer, barre player, bannière cookies. */

function nav_items() {
	// Liste plate de toutes les pages (footer)
	$items = array(
		''            => 'Accueil',
		'actus'       => 'Podcasts',
		'grille'      => 'Grille',
		'equipe'      => 'L’équipe',
		'publicite'   => 'Publicité',
		'partenariat' => 'Ambassadeur',
		'contact'     => 'Contact',
	);
	if ( setting( 'agenda_enabled', 1 ) ) { $items['agenda'] = 'Agenda'; }
	if ( setting( 'horoscope_enabled', 1 ) ) { $items['horoscope'] = 'Horoscope'; }
	if ( concours_visible() ) {
		$items['concours'] = '🎁 Concours';
	}
	return $items;
}

function services_children() {
	$children = array();
	if ( setting( 'agenda_enabled', 1 ) ) { $children['agenda'] = 'Agenda'; }
	if ( setting( 'horoscope_enabled', 1 ) ) { $children['horoscope'] = 'Horoscope'; }
	return $children;
}

function header_menu() {
	// Menu principal en branches : Accueil, Actus, Services ▾, La radio ▾, Contact (+ Concours si actif)
	$menu = array(
		''         => array( 'label' => 'Accueil' ),
		'actus'    => array( 'label' => 'Actus' ),
	);
	$services = services_children();
	if ( $services ) {
		$menu['services'] = array( 'label' => 'Services', 'children' => $services );
	}
	$menu['radio']    = array( 'label' => 'La radio', 'children' => array( 'grille' => 'Grille', 'equipe' => 'L’équipe' ) );
	$menu['contact']  = array( 'label' => 'Contact', 'children' => array( 'contact' => 'Contact', 'publicite' => 'Publicité', 'partenariat' => 'Ambassadeur' ) );
	if ( concours_visible() ) {
		$menu['concours'] = array( 'label' => '🎁 Concours', 'concours' => true );
	}
	return $menu;
}

function player_cfg_stations() {
	$cfg = player_cfg();
	$stations = isset( $cfg['stations'] ) && is_array( $cfg['stations'] ) ? $cfg['stations'] : array();
	return array_values( array_filter( $stations, function ( $st ) {
		return ! isset( $st['enabled'] ) || ! empty( $st['enabled'] );
	} ) );
}

function logo_src() {
	$l = setting( 'logo_url' );
	return ( '' !== $l && ! preg_match( '#^https?://#', $l ) ) ? url( ltrim( $l, '/' ) ) : $l;
}

function fe_header( $title, $current = '' ) {
	$name = setting( 'site_name', 'Flash FM' );
	$fete = fete_active();
	?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e( $title ? $title . ' — ' . $name : $name . ' — ' . setting( 'site_slogan', 'La bande son de votre région !' ) ); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Unbounded:wght@500;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo asset( 'style.css' ); ?>?v=2027.5">
<link rel="stylesheet" href="<?php echo asset( 'player.css' ); ?>?v=2027.4">
<?php if ( $fete ) : ?><link rel="stylesheet" href="<?php echo asset( 'fete.css' ); ?>?v=2027.1"><?php endif; ?>
<?php /* CSS critique inline : garantit un player propre même si player.css est bloqué */ ?>
<style>
#freg-bar{position:fixed;left:0;right:0;bottom:0;z-index:9999;background:rgba(10,10,13,.96);border-top:3px solid var(--freg-color,#B00020);font-family:inherit}
#freg-player img{max-width:44px;max-height:38px;width:auto;height:auto}
#freg-art{width:48px!important;height:48px!important;border-radius:10px;flex-shrink:0;overflow:hidden;background-size:cover;background-position:center}
#freg-play{width:48px;height:48px;border-radius:50%;border:0;flex-shrink:0}
.freg-inner{display:flex;align-items:center;gap:12px;max-width:1200px;margin:0 auto;padding:10px 16px}
#freg-info{flex:1;min-width:0}
.freg-song{color:#fff;font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.freg-meta{color:#9AA3B2;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#freg-stations{display:flex;gap:4px}
#freg-history-panel[hidden]{display:none}
</style>
</head>
<body class="<?php echo e( $current ); ?><?php echo $fete ? ' layout-fete' : ''; ?><?php echo 'light' === setting( 'theme', 'dark' ) ? ' theme-light' : ''; ?>"<?php if ( $fete ) : ?> style="--fete-accent:<?php echo e( fete_accent() ); ?>"<?php endif; ?>>

<header class="fe-header">
	<?php if ( $fete ) : ?>
	<div class="fe-fete-ribbon"><?php echo e( fete_label() ); ?></div>
	<?php endif; ?>
	<div class="fe-container fe-header__inner">
		<a class="fe-logo" href="<?php echo url( '/' ); ?>">
			<img src="<?php echo e( logo_src() ); ?>" alt="<?php echo e( $name ); ?>">
		</a>
		<nav class="fe-nav" id="fe-nav" aria-label="Menu principal">
			<ul>
				<?php foreach ( header_menu() as $key => $item ) :
					$label = $item['label'];
					$children = isset( $item['children'] ) && is_array( $item['children'] ) ? $item['children'] : array();
					$href = $children ? url( (string) key( $children ) ) : url( $key );
					$is_current = ( $key === $current ) || ( $children && isset( $children[ $current ] ) );
				?>
					<li<?php echo $is_current ? ' class="current-menu-item"' : ''; ?>>
						<a<?php echo ! empty( $item['concours'] ) ? ' class="fe-nav__concours"' : ''; ?> href="<?php echo e( $href ); ?>"><?php echo e( $label ); ?><?php echo $children ? ' ▾' : ''; ?></a>
						<?php if ( $children ) : ?>
						<ul class="fe-nav__sub">
							<?php foreach ( $children as $cpath => $clabel ) : ?>
								<li<?php if ( $cpath === $current ) echo ' class="current-menu-item"'; ?>><a href="<?php echo url( $cpath ); ?>"><?php echo e( $clabel ); ?></a></li>
							<?php endforeach; ?>
						</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php $fb_head = setting( 'facebook' ); if ( $fb_head ) : ?>
		<a class="fe-header__fb" href="<?php echo e( $fb_head ); ?>" target="_blank" rel="noopener" aria-label="<?php echo e( $name ); ?> sur Facebook" title="Suivez-nous sur Facebook">
			<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5z"/></svg>
		</a>
		<?php endif; ?>
		<a class="fe-header__live" href="<?php echo url( '/#fe-ecouter' ); ?>" aria-label="Écouter en direct — 107.2 FM">
			<span class="fe-eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span> 107.2 FM EN DIRECT
		</a>
		<button class="fe-burger" id="fe-burger" aria-controls="fe-nav" aria-expanded="false" aria-label="Menu">☰</button>
	</div>
</header>

<main id="content" class="fe-main">
<?php
}

function fe_footer() {
	$name = setting( 'site_name', 'Flash FM' );
	$fb = setting( 'facebook' );
	$fb_dfs = setting( 'facebook_dfs' );
	?>
</main>

<footer class="fe-footer">
	<div class="fe-container">
		<div class="fe-footer__grid">
			<div class="fe-footer__brand">
				<img src="<?php echo e( logo_src() ); ?>" alt="<?php echo e( $name ); ?>">
				<h4><?php echo e( $name ); ?> — 107.2 FM</h4>
				<p><?php echo e( setting( 'site_slogan', 'La bande son de votre région !' ) ); ?></p>
				<p style="margin-top:12px">
					<?php echo nl2br( e( setting( 'address' ) ) ); ?><br>
					<?php if ( setting( 'address2' ) ) : ?><?php echo nl2br( e( setting( 'address2' ) ) ); ?><br><?php endif; ?>
					<?php if ( setting( 'phone' ) ) : ?>Studio : <?php echo e( setting( 'phone' ) ); ?><br><?php endif; ?>
					<?php if ( setting( 'phone2' ) ) : ?><?php echo e( setting( 'phone2' ) ); ?><br><?php endif; ?>
					<?php if ( setting( 'email' ) ) : ?><a href="mailto:<?php echo e( setting( 'email' ) ); ?>"><?php echo e( setting( 'email' ) ); ?></a><?php endif; ?>
				</p>
				<?php if ( $fb ) : ?>
				<a class="fe-social" href="<?php echo e( $fb ); ?>" target="_blank" rel="noopener" aria-label="<?php echo e( $name ); ?> sur Facebook">
					<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5z"/></svg>
					Facebook
				</a>
				<?php endif; ?>
			</div>
			<div>
				<h4>Navigation</h4>
				<ul>
					<?php foreach ( nav_items() as $path => $label ) : ?>
						<li><a href="<?php echo url( $path ); ?>"><?php echo e( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<div>
				<h4>Nos radios</h4>
				<ul>
					<?php foreach ( player_cfg_stations() as $st ) : ?>
						<li><a href="<?php echo url( '/#fe-ecouter' ); ?>" data-fe-stream="<?php echo e( $st['slug'] ); ?>"><?php echo e( $st['name'] ); ?> — <?php echo e( $st['freq'] ); ?></a></li>
					<?php endforeach; ?>
					<?php if ( $fb_dfs ) : ?><li><a href="<?php echo e( $fb_dfs ); ?>" target="_blank" rel="noopener">DanceFloor System sur Facebook</a></li><?php endif; ?>
				</ul>
			</div>
		</div>
		<div class="fe-footer__bottom">
			<span>© <?php echo date( 'Y' ); ?> <?php echo e( $name ); ?>. Tous droits réservés.</span>
			<span>✨ Réalisé avec passion par <a href="https://www.creazone.be" target="_blank" rel="noopener">Creazone</a></span>
			<nav>
				<a href="<?php echo url( 'publicite' ); ?>">Publicité</a>
				<a href="<?php echo url( 'partenariat' ); ?>">Devenez ambassadeur</a>
				<a href="<?php echo url( 'annonceurs' ); ?>">Partenaires</a>
				<a href="<?php echo url( 'historique' ); ?>">Historique 48h</a>
				<a href="<?php echo url( 'mentions-legales' ); ?>">Mentions légales</a>
				<?php if ( comptes_pdf_info() ) : ?><a href="<?php echo e( upload_url( comptes_pdf_name() ) ); ?>" target="_blank" rel="noopener">Comptes annuels (PDF)</a><?php endif; ?>
				<a href="<?php echo url( 'cookies' ); ?>">Cookies</a>
			</nav>
		</div>
	</div>
</footer>

<!-- Bannière de consentement aux cookies -->
<div id="fe-cookie-banner" class="fe-cookie" hidden role="dialog" aria-live="polite" aria-label="Consentement aux cookies">
	<div class="fe-cookie__inner">
		<p>Nous utilisons des cookies pour assurer le bon fonctionnement du site, mémoriser vos préférences d’écoute et mesurer l’audience. Consultez notre <a href="<?php echo url( 'cookies' ); ?>">page dédiée aux cookies</a>.</p>
		<div class="fe-cookie__actions">
			<button type="button" id="fe-cookie-accept" class="fe-btn">Tout accepter</button>
			<button type="button" id="fe-cookie-refuse" class="fe-btn fe-btn--ghost">Continuer sans accepter</button>
		</div>
	</div>
</div>

<?php fe_player_bar(); ?>

<script>
window.FREG_SITE = {
	ajaxNav: <?php echo ! empty( player_cfg()['ajax_nav'] ) ? 'true' : 'false'; ?>,
	scheduleUrl: <?php echo json_encode( url( 'api/schedule' ) ); ?>,
	nowplayingUrl: <?php echo json_encode( url( 'api/nowplaying/' . ( isset( player_cfg_stations()[0]['slug'] ) ? player_cfg_stations()[0]['slug'] : 'flashfm' ) ) ); ?>,
	refresh: <?php echo (int) ( player_cfg()['refresh'] ?? 10 ); ?>
};
window.FREG_PLAYER = {
	restUrl: <?php echo json_encode( url( 'api/' ) ); ?>,
	playlistUrl: <?php echo json_encode( url( 'api/playlist' ) ); ?>,
	refresh: <?php echo (int) ( player_cfg()['refresh'] ?? 10 ); ?>,
	prerollUrl: <?php echo json_encode( url( 'api/preroll' ) ); ?>,
	cast: <?php echo ! empty( player_cfg()['cast_enabled'] ) ? 'true' : 'false'; ?>,
	ajaxNav: <?php echo ! empty( player_cfg()['ajax_nav'] ) ? 'true' : 'false'; ?>,
	stations: <?php echo json_encode( array_values( array_map( function ( $st ) {
		return array(
			'name' => $st['name'], 'slug' => $st['slug'], 'freq' => $st['freq'],
			'stream_url' => $st['stream_url'], 'color' => $st['color'],
			'accent' => isset( $st['accent'] ) ? $st['accent'] : $st['color'],
			'logo_url' => station_logo_url( $st ),
		);
	}, player_cfg_stations() ) ), JSON_UNESCAPED_UNICODE ); ?>
};
</script>
<script src="<?php echo asset( 'app.js' ); ?>?v=2027.4"></script>
<script src="<?php echo asset( 'player.js' ); ?>?v=2027.7"></script>
<?php if ( fete_active() ) : ?>
<canvas id="fe-neige" aria-hidden="true"></canvas>
<script src="<?php echo asset( 'fete.js' ); ?>?v=2027.1"></script>
<?php endif; ?>
</body>
</html>
<?php
}

function fe_player_bar() {
	$stations = player_cfg_stations();
	if ( ! $stations ) { return; }
	$first = $stations[0];
	$color = isset( $first['color'] ) ? $first['color'] : '#B00020';
	$accent = isset( $first['accent'] ) ? $first['accent'] : '#1F1F23';
	?>
	<div id="freg-player" style="--freg-color:<?php echo e( $color ); ?>;--freg-accent:<?php echo e( $accent ); ?>">
		<audio id="freg-audio" preload="none"></audio>

		<div id="freg-history-panel" hidden>
			<div class="freg-hist-header">
				<span class="freg-hist-title">Trouver ce titre</span>
				<input type="search" id="freg-hist-search" placeholder="Rechercher un titre ou un artiste…" aria-label="Rechercher un titre">
				<button type="button" id="freg-hist-close" aria-label="Fermer">×</button>
			</div>
			<div id="freg-hist-list" class="freg-hist-list"><div class="freg-loading">Chargement de l’historique…</div></div>
		</div>

		<div id="freg-bar">
			<div id="freg-banner">
				<span class="freg-dot"></span>
				<div class="freg-mq"><span class="freg-mq-track" id="freg-banner-text">EN DIRECT</span></div>
			</div>
			<div class="freg-inner">
				<button type="button" id="freg-play" aria-label="Écouter">
					<svg class="freg-icon-play" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
					<svg class="freg-icon-pause" viewBox="0 0 24 24" fill="currentColor" style="display:none"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
				</button>
				<div id="freg-art" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="rgba(255,255,255,.85)"><path d="M12 3v10.55A4 4 0 1 0 14 17V7h4V3h-6z"/></svg>
				</div>
				<div id="freg-info">
					<div id="freg-song" class="freg-song">Prêt à l’écoute</div>
					<div id="freg-meta" class="freg-meta">&nbsp;</div>
				</div>
				<div id="freg-stations" role="tablist" aria-label="Choisir une radio"></div>
				<div id="freg-actions">
					<div id="freg-volume">
						<svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 10v4h4l5 5V5L7 10H3zm13.5 2a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4z"/></svg>
						<input type="range" id="freg-vol" min="0" max="100" value="80" aria-label="Volume">
					</div>
					<button type="button" id="freg-history" aria-label="Trouver ce titre" title="Trouver ce titre">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 7v5l3 3" stroke-linecap="round"/></svg>
					</button>
					<?php $cfg = player_cfg(); if ( ! empty( $cfg['cast_enabled'] ) ) : ?>
					<button type="button" id="freg-cast" aria-label="Diffuser sur une enceinte" title="Diffuser sur une enceinte / Chromecast">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 17h.01M3 13a4 4 0 0 1 4 4M3 9a8 8 0 0 1 8 8" stroke-linecap="round"/><path d="M11 5h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-3" stroke-linecap="round"/><path d="M3 20.5h.01" stroke-linecap="round"/></svg>
					</button>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function page_title_block( $kicker, $title ) {
	?>
	<div class="fe-page-title">
		<div class="fe-container">
			<span class="fe-kicker"><?php echo e( $kicker ); ?></span>
			<h1><?php echo e( $title ); ?></h1>
		</div>
	</div>
	<?php
}


<?php
/** Layout de l'administration. */

function admin_menu() {
	return array(
		'dash'        => 'Tableau de bord',
		'textes'      => 'Textes du site',
		'theme'       => 'Layout',
		'smtp'        => 'Notifications (SMTP)',
		'player'      => 'Player & radios',
		'concours'    => 'Concours',
		'articles'    => 'Articles / Podcasts',
		'grille'      => 'Grille antenne',
		'emissions'   => 'Émissions',
		'equipe'      => 'Animateurs',
		'partenaires' => 'Partenaires',
		'pages'       => 'Pages (pub, cookies…)',
		'messages'    => 'Messages reçus',
		'users'       => 'Utilisateurs',
	);
}

function admin_header( $section, $flash ) {
	$u = current_user();
	$msgs = array(
		'ok' => 'Enregistré.', 'suppr' => 'Supprimé.', 'connecte' => 'Bienvenue !',
		'csrf' => 'Jeton de sécurité invalide (session perdue ?) : reconnectez-vous puis réessayez.',
		'erreur' => 'Erreur : champ invalide.',
		'ecriture' => 'ERREUR D’ÉCRITURE : le dossier data/ (ou uploads/) n’est pas accessible en écriture par le serveur web. Corrigez : chmod -R 775 data uploads (ou chown www-data data uploads).',
		'existe' => 'Ce nom d’utilisateur existe déjà.', 'moi' => 'Vous ne pouvez pas supprimer votre propre compte.',
		'rate' => 'Trop de tentatives de connexion : réessayez dans 10 minutes.',
		'test' => 'Aperçu de la source playlist affiché ci-dessous.',
		'refus' => 'Fichier(s) refusé(s) : format audio non accepté, ou durée mesurée hors limites — un preroll doit faire entre 5 et 15 s (7–10 s conseillé).',
		'partiel' => 'Enregistré, mais certains fichiers ont été ignorés (format non audio ou durée hors 5–15 s).',
		'comptes_ok' => 'PDF des comptes annuels publié (il remplace l’ancien) — lien ajouté dans les mentions légales.',
		'comptes_suppr' => 'PDF des comptes annuels supprimé : le lien a disparu des mentions légales.',
		'comptes_err' => 'Upload du PDF refusé — détail ci-dessous.',
	);
	?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin — <?php echo e( setting( 'site_name', 'Flash FM' ) ); ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Unbounded:wght@500;700;900&display=swap">
<link rel="stylesheet" href="<?php echo asset( 'admin.css' ); ?>?v=2027.4">
</head>
<body class="admin">
<header class="adm-top">
	<div class="adm-top__inner">
		<a class="adm-brand" href="<?php echo url( 'admin.php?section=dash' ); ?>">🎙 Admin — <?php echo e( setting( 'site_name', 'Flash FM' ) ); ?></a>
		<nav class="adm-nav">
			<?php foreach ( admin_menu() as $key => $label ) : ?>
				<a href="<?php echo url( 'admin.php?section=' . $key ); ?>" class="<?php echo $key === $section ? 'is-active' : ''; ?>"><?php echo e( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="adm-user">
			<span><?php echo e( $u ? $u['username'] : '' ); ?> (<?php echo e( $u ? $u['role'] : '' ); ?>)</span>
			<a href="<?php echo url( '/' ); ?>" target="_blank" rel="noopener">Voir le site ↗</a>
			<form method="post" action="<?php echo url( 'admin.php' ); ?>" style="display:inline">
				<?php echo csrf_field(); ?>
				<input type="hidden" name="action" value="logout">
				<button type="submit" class="adm-btn adm-btn--ghost">Déconnexion</button>
			</form>
		</div>
	</div>
</header>
<main class="adm-main">
	<?php if ( $flash && isset( $msgs[ $flash ] ) ) : ?>
		<div class="adm-flash adm-flash--<?php echo in_array( $flash, array( 'csrf', 'erreur', 'ecriture', 'existe', 'moi', 'rate', 'refus', 'partiel' ), true ) ? 'err' : 'ok'; ?>"><?php echo e( $msgs[ $flash ] ); ?></div>
	<?php endif; ?>
	<?php if ( ! is_writable( DATA_DIR ) || ! is_writable( UPLOAD_DIR ) ) : ?>
		<div class="adm-flash adm-flash--err">⚠️ <b>Problème de droits détecté</b> — le serveur web ne peut pas écrire dans
		<code><?php echo e( DATA_DIR ); ?></code><?php echo is_writable( UPLOAD_DIR ) ? '' : ' ni dans <code>' . e( UPLOAD_DIR ) . '</code>'; ?>.
		Les modifications de l’admin ne seront PAS enregistrées. Corrigez depuis le serveur :
		<code>chmod -R 775 <?php echo e( DATA_DIR ); ?> <?php echo e( UPLOAD_DIR ); ?></code>
		(ou <code>chown -R www-data:www-data ...</code> selon votre hébergeur).</div>
	<?php endif; ?>
<?php
}

function admin_footer() {
	?>
</main>
<script src="<?php echo asset( 'admin-editor.js' ); ?>?v=1"></script>
</body>
</html>
<?php
}

function adm_table( $headers, $rows ) {
	echo '<table class="adm-table"><thead><tr>';
	foreach ( $headers as $h ) { echo '<th>' . e( $h ) . '</th>'; }
	echo '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		echo '<tr>';
		foreach ( $row as $cell ) { echo '<td>' . $cell . '</td>'; }
		echo '</tr>';
	}
	echo '</tbody></table>';
}

function adm_delete_form( $action, $id, $label = 'Supprimer' ) {
	return '<form method="post" action="' . url( 'admin.php' ) . '" style="display:inline" onsubmit="return confirm(\'Confirmer la suppression ?\')">'
		. csrf_field()
		. '<input type="hidden" name="action" value="' . e( $action ) . '">'
		. '<input type="hidden" name="id" value="' . (int) $id . '">'
		. '<button type="submit" class="adm-btn adm-btn--danger">' . e( $label ) . '</button></form>';
}

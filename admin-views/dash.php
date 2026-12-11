<?php
/** Tableau de bord. */
$counts = array(
	'Articles / Podcasts' => count( posts() ),
	'Émissions'  => count( emissions() ),
	'Animateurs' => count( animateurs() ),
	'Partenaires'=> count( partenaires() ),
	'Messages'   => count( messages() ),
	'Utilisateurs' => count( store_load( 'users', array() ) ),
);
?>
<h1>Tableau de bord</h1>
<p style="color:var(--adm-grey)">Bienvenue dans l’administration de <b><?php echo e( setting( 'site_name' ) ); ?></b>. Tout le contenu du site est modifiable ici, sans WordPress.</p>
<div class="adm-cards">
	<?php foreach ( admin_menu() as $key => $label ) : if ( 'dash' === $key ) continue; ?>
		<a class="adm-card" href="<?php echo url( 'admin.php?section=' . $key ); ?>">
			<b><?php echo e( $label ); ?></b>
			<span><?php echo isset( $counts[ $label ] ) ? $counts[ $label ] . ' élément(s)' : 'Gérer'; ?></span>
		</a>
	<?php endforeach; ?>
</div>
<h2>Vérification de l’installation</h2>
<?php
$w_data = is_writable( DATA_DIR );
$w_up = is_writable( UPLOAD_DIR );
$w_sess = session_status() === PHP_SESSION_ACTIVE;
$last = is_file( store_path( 'settings' ) ) ? date( 'd/m/Y H:i:s', filemtime( store_path( 'settings' ) ) ) : 'jamais';
?>
<table class="adm-table" style="max-width:640px">
	<tbody>
		<tr><td><b>Dossier des données</b></td><td><code><?php echo e( DATA_DIR ); ?></code></td><td><?php echo $w_data ? '✅ accessible en écriture' : '❌ <b>NON accessible en écriture</b> — chmod -R 775 data'; ?></td></tr>
		<tr><td><b>Dossier des uploads</b></td><td><code><?php echo e( UPLOAD_DIR ); ?></code></td><td><?php echo $w_up ? '✅ accessible en écriture' : '❌ <b>NON accessible en écriture</b> — chmod -R 775 uploads'; ?></td></tr>
		<tr><td><b>Session PHP</b></td><td></td><td><?php echo $w_sess ? '✅ active' : '❌ inactive'; ?></td></tr>
		<tr><td><b>Dernière sauvegarde</b></td><td></td><td><?php echo e( $last ); ?></td></tr>
	</tbody>
</table>
<p style="color:var(--adm-grey);font-size:.85rem;margin-top:10px">Si un dossier est en ❌, c’est la cause : les changements de l’admin ne sont pas écrits. Si tout est ✅ mais que le site public ne change pas, videz le cache de votre navigateur (Ctrl+F5) — les pages sont désormais envoyées avec <code>Cache-Control: no-store</code>.</p>

<h2>Accès rapide</h2>
<p>
	<a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=article-form' ); ?>">+ Nouvel article</a>
	<a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=emission-form' ); ?>">+ Nouvelle émission</a>
	<a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=grille' ); ?>">Modifier la grille</a>
	<a class="adm-btn adm-btn--ghost adm-btn--small" href="<?php echo url( '/' ); ?>" target="_blank" rel="noopener">Voir le site ↗</a>
</p>

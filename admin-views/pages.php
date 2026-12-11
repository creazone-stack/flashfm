<?php
/** Pages statiques : publicité, partenariat, cookies, mentions légales, contact, annonceurs. */
$pages = pages_cfg();
$edit = isset( $_GET['edit'] ) ? preg_replace( '/[^a-z0-9\-]/i', '', $_GET['edit'] ) : '';
if ( $edit && isset( $pages[ $edit ] ) ) {
	$cur = $pages[ $edit ];
	?>
	<h1>Modifier la page « <?php echo e( $edit ); ?> »</h1>
	<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
		<?php echo csrf_field(); ?>
		<input type="hidden" name="action" value="save_page">
		<input type="hidden" name="page_slug" value="<?php echo e( $edit ); ?>">
		<div class="adm-field"><label for="title">Titre de la page</label><input type="text" id="title" name="title" value="<?php echo e( isset( $cur['title'] ) ? $cur['title'] : '' ); ?>"></div>
		<?php if ( isset( $cur['intro'] ) || in_array( $edit, array( 'publicite', 'partenariat', 'annonceurs' ), true ) ) : ?>
		<div class="adm-field"><label for="intro">Introduction</label><textarea id="intro" name="intro" rows="3"><?php echo e( isset( $cur['intro'] ) ? $cur['intro'] : '' ); ?></textarea></div>
		<?php endif; ?>
		<?php if ( isset( $cur['content'] ) || 'mentions-legales' === $edit ) : ?>
		<div class="adm-field"><label for="content">Contenu (HTML)</label><textarea id="content" name="content" rows="10"><?php echo e( isset( $cur['content'] ) ? $cur['content'] : '' ); ?></textarea></div>
		<?php endif; ?>
		<div class="adm-actions">
			<button type="submit" class="adm-btn">Enregistrer</button>
			<a class="adm-btn adm-btn--ghost" href="<?php echo url( 'admin.php?section=pages' ); ?>">Retour</a>
		</div>
	</form>
	<?php
	return;
}
$rows = array();
foreach ( $pages as $slug => $pg ) {
	$rows[] = array(
		'<b>' . e( $slug ) . '</b>',
		e( isset( $pg['title'] ) ? $pg['title'] : '' ),
		'<a class="adm-btn adm-btn--small adm-btn--ghost" href="' . url( 'admin.php?section=pages&edit=' . $slug ) . '">Modifier</a> '
		. '<a class="adm-btn adm-btn--small" href="' . url( $slug ) . '" target="_blank" rel="noopener">Voir ↗</a>',
	);
}
?>
<h1>Pages</h1>
<p style="color:var(--adm-grey)">Contenus des pages fixes : <b>publicite</b> (avec formulaire), <b>partenariat</b> (ambassadeur + événement/date), <b>cookies</b>, <b>mentions-legales</b>, <b>contact</b>, <b>annonceurs</b>.</p>
<?php adm_table( array( 'Slug (URL)', 'Titre', 'Actions' ), $rows ); ?>

<h2>Comptes annuels (PDF) — obligation CSA</h2>
<p style="color:var(--adm-grey)">Le PDF est publié dans la page <b>mentions-legales</b> (section « Comptes annuels ») et en pied de page. Nom de fichier fixe : <code>uploads/comptes-annuels.pdf</code>.</p>
<?php $cpdf = comptes_pdf_info(); ?>
<?php $cerr = cache_get( 'comptes_err_detail' ); if ( $cerr ) : ?>
	<p style="color:#FFB3BA">❌ <?php echo e( $cerr ); ?></p>
<?php endif; ?>
<?php if ( $cpdf ) : ?>
	<p>✅ En ligne : <a href="<?php echo e( $cpdf['url'] ); ?>" target="_blank" rel="noopener"><?php echo e( setting( 'comptes_pdf_name', comptes_pdf_name() ) ); ?></a> — <?php echo e( round( $cpdf['size'] / 1024, 1 ) ); ?> Ko — mis en ligne le <?php echo e( date( 'd/m/Y à H:i', $cpdf['mtime'] ) ); ?></p>
<?php else : ?>
	<p style="color:var(--adm-grey)">Aucun PDF publié pour le moment : la section « Comptes annuels » n’apparaît pas dans les mentions légales.</p>
<?php endif; ?>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" enctype="multipart/form-data" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="upload_comptes">
	<div class="row">
		<div class="adm-field"><label for="comptes_pdf">Nouveau fichier PDF (max 10 Mo — remplace l’ancien)</label><input type="file" id="comptes_pdf" name="comptes_pdf" accept="application/pdf,.pdf"></div>
	</div>
	<div class="adm-field"><label><input type="checkbox" name="comptes_del" value="1"> Supprimer le PDF publié (le lien disparaît des mentions légales)</label></div>
	<div class="adm-actions"><button type="submit" class="adm-btn">Envoyer le PDF</button></div>
</form>

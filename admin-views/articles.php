<?php /** Liste des articles. */
$rows = array();
foreach ( posts() as $p ) {
	$img = ! empty( $p['image'] ) ? '<img class="adm-thumb" src="' . e( $p['image'] ) . '" alt="">' : '';
	$rows[] = array(
		$img,
		'<b>' . e( $p['title'] ) . '</b>' . ( ! empty( $p['audio'] ) ? ' <span title="Podcast audio disponible">🎧</span>' : '' ) . '<br><span style="color:var(--adm-grey);font-size:.8rem">' . e( $p['slug'] ) . '</span>',
		e( fmt_date( $p['date'] ) ),
		'<a class="adm-btn adm-btn--small adm-btn--ghost" href="' . url( 'admin.php?section=article-form&id=' . $p['id'] ) . '">Modifier</a> '
		. adm_delete_form( 'delete_article', $p['id'] ),
	);
}
?>
<h1>Articles / Podcasts</h1>
<p><a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=article-form' ); ?>">+ Nouvel article / podcast</a></p>
<?php adm_table( array( 'Image', 'Titre', 'Date', 'Actions' ), $rows ); ?>

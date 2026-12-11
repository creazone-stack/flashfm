<?php /** Liste des partenaires. */
$rows = array();
foreach ( partenaires() as $p ) {
	$img = ! empty( $p['image'] ) ? '<img class="adm-thumb" src="' . e( $p['image'] ) . '" alt="">' : '';
	$rows[] = array(
		$img,
		'<b>' . e( $p['name'] ) . '</b>',
		e( $p['tag'] ),
		! empty( $p['url'] ) ? '<a href="' . e( $p['url'] ) . '" target="_blank" rel="noopener">' . e( $p['url'] ) . '</a>' : '—',
		'<a class="adm-btn adm-btn--small adm-btn--ghost" href="' . url( 'admin.php?section=partenaire-form&id=' . $p['id'] ) . '">Modifier</a> '
		. adm_delete_form( 'delete_partenaire', $p['id'] ),
	);
}
?>
<h1>Partenaires</h1>
<p style="color:var(--adm-grey)">Affichés sur l’accueil (« Ils nous soutiennent ») et détaillés sur la page <a href="<?php echo url( 'annonceurs' ); ?>" target="_blank" rel="noopener">Annonceurs &amp; Partenaires</a>.</p>
<p><a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=partenaire-form' ); ?>">+ Nouveau partenaire</a></p>
<?php adm_table( array( 'Logo', 'Nom', 'Accroche', 'Site web', 'Actions' ), $rows ); ?>

<?php /** Liste des émissions. */
$rows = array();
foreach ( emissions() as $em ) {
	$em_img = emission_image( $em );
	$img = $em_img ? '<img class="adm-thumb" src="' . e( $em_img ) . '" alt="">' : '';
	$anim = ! empty( $em['animateur_id'] ) ? find_animateur( $em['animateur_id'] ) : null;
	$rows[] = array(
		$img,
		'<b>' . e( $em['name'] ) . '</b>',
		e( mb_strimwidth( isset( $em['description'] ) ? $em['description'] : '', 0, 80, '…' ) ),
		$anim ? e( $anim['name'] ) : '—',
		'<a class="adm-btn adm-btn--small adm-btn--ghost" href="' . url( 'admin.php?section=emission-form&id=' . $em['id'] ) . '">Modifier</a> '
		. adm_delete_form( 'delete_emission', $em['id'] ),
	);
}
?>
<h1>Émissions</h1>
<p style="color:var(--adm-grey)">Chaque émission a un nom, une description, une illustration et un animateur (lien vers l’équipe). Les créneaux de la grille y font référence.</p>
<p><a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=emission-form' ); ?>">+ Nouvelle émission</a></p>
<?php adm_table( array( 'Illustration', 'Nom', 'Description', 'Animateur', 'Actions' ), $rows ); ?>

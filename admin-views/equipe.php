<?php /** Liste des animateurs. */
$rows = array();
foreach ( animateurs() as $a ) {
	$a_ph = animateur_photo( $a );
	$img = $a_ph ? '<img class="adm-thumb" style="border-radius:50%;width:40px;height:40px" src="' . e( $a_ph ) . '" alt="">' : '';
	$rows[] = array(
		$img,
		'<b>' . e( $a['name'] ) . '</b>',
		e( $a['role'] ),
		'<a class="adm-btn adm-btn--small adm-btn--ghost" href="' . url( 'admin.php?section=equipe-form&id=' . $a['id'] ) . '">Modifier</a> '
		. adm_delete_form( 'delete_animateur', $a['id'] ),
	);
}
?>
<h1>Animateurs (l’équipe)</h1>
<p style="color:var(--adm-grey)">Les animateurs sont liés aux émissions de la grille (lien « avec … » vers leur profil).</p>
<p><a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=equipe-form' ); ?>">+ Nouvel animateur</a></p>
<?php adm_table( array( 'Photo', 'Nom', 'Rôle', 'Actions' ), $rows ); ?>

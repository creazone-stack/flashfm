<?php /** Liste des utilisateurs (réservé aux admins). */
$me = current_user();
$rows = array();
foreach ( store_load( 'users', array() ) as $u ) {
	$rows[] = array(
		'<b>' . e( $u['username'] ) . '</b>' . ( $me && (int) $me['id'] === (int) $u['id'] ? ' <span style="color:var(--adm-grey)">(vous)</span>' : '' ),
		e( $u['role'] ),
		e( date( 'd/m/Y', $u['created'] ) ),
		'<a class="adm-btn adm-btn--small adm-btn--ghost" href="' . url( 'admin.php?section=user-form&id=' . $u['id'] ) . '">Modifier</a> '
		. ( $me && (int) $me['id'] !== (int) $u['id'] ? adm_delete_form( 'delete_user', $u['id'] ) : '' ),
	);
}
?>
<h1>Utilisateurs</h1>
<p style="color:var(--adm-grey)">Compte par défaut : <b>admin</b> / <b>flashfm107.2</b>. Rôles : <b>admin</b> (gestion des utilisateurs comprise) ou <b>editor</b> (contenu uniquement).</p>
<p><a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=user-form' ); ?>">+ Nouvel utilisateur</a></p>
<?php adm_table( array( 'Identifiant', 'Rôle', 'Créé le', 'Actions' ), $rows ); ?>

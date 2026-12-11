<?php
/** Liste des concours (page publique /concours). */
$items = concours_items();
$phase_txt = array( 'off' => 'désactivé (masqué du site)', 'upcoming' => 'activé — participations pas encore ouvertes', 'open' => 'ACTIF — participations ouvertes', 'closed' => 'activé — participations clôturées' );
$rows = array();
foreach ( $items as $c ) {
	$phase = concours_phase( $c );
	$img = ! empty( $c['image'] ) ? '<img class="adm-thumb" src="' . e( $c['image'] ) . '" alt="">' : '';
	$dates = '';
	if ( ! empty( $c['start'] ) || ! empty( $c['end'] ) ) {
		$dates = ' · ' . e( ! empty( $c['start'] ) ? $c['start'] : '…' ) . ' → ' . e( ! empty( $c['end'] ) ? $c['end'] : '…' );
	}
	$rows[] = array(
		$img,
		'<b>' . e( ! empty( $c['title'] ) ? $c['title'] : '(sans titre)' ) . '</b>'
			. ( ! empty( $c['featured'] ) ? ' <span style="color:var(--adm-red)" title="À la une sur l’accueil">★</span>' : '' )
			. '<br><span style="color:var(--adm-grey);font-size:.8rem">' . e( $phase_txt[ $phase ] ) . $dates . '</span>',
		'<a class="adm-btn adm-btn--small adm-btn--ghost" href="' . url( 'admin.php?section=concours-form&id=' . (int) $c['id'] ) . '">Modifier</a> '
		. adm_delete_form( 'concours_delete', $c['id'] ),
	);
}
?>
<h1>Concours</h1>
<p style="color:var(--adm-grey)">
	Vous pouvez gérer <b>plusieurs concours</b> ; un seul peut être marqué <b>★ à la une</b> (bandeau affiché sur l'accueil).
	Dès qu'un concours est activé, la page <a href="<?php echo url( 'concours' ); ?>" target="_blank" rel="noopener">/concours</a>
	apparaît en évidence dans le menu (lien « 🎁 Concours » juste après l'accueil).
	Chaque concours peut avoir sa propre <b>illustration</b> (upload ou URL), sa <b>question</b> (avec champ « Votre réponse » côté visiteur),
	ses <b>dates de participation</b> et l'<b>e-mail</b> recevant les participations.
	Les participations (nom, prénom, commune, e-mail, réponse) arrivent dans « Messages reçus ».
</p>
<p><a class="adm-btn adm-btn--small" href="<?php echo url( 'admin.php?section=concours-form' ); ?>">+ Nouveau concours</a></p>
<?php if ( $rows ) : adm_table( array( 'Illustration', 'Concours', 'Actions' ), $rows ); else : ?>
	<p style="color:var(--adm-grey)">Aucun concours pour le moment — cliquez sur « + Nouveau concours ».</p>
<?php endif; ?>

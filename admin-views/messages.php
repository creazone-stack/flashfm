<?php /** Messages reçus via les formulaires publicité / partenariat. */
$all = messages();
$labels = array(
	'entreprise' => 'Entreprise', 'nom' => 'Nom', 'prenom' => 'Prénom', 'commune' => 'Commune', 'email' => 'E-mail', 'tel' => 'Téléphone',
	'organisation' => 'Organisation', 'souhaits' => 'Souhaits', 'budget' => 'Budget', 'reponse' => 'Réponse à la question',
	'type_event' => 'Type d’événement', 'date_event' => 'Date de l’événement', 'lieu' => 'Lieu', 'message' => 'Message',
	'concours' => 'Concours',
);
?>
<h1>Messages reçus</h1>
<?php if ( ! $all ) : ?>
	<p style="color:var(--adm-grey)">Aucun message pour le moment. Les demandes des formulaires <a href="<?php echo url( 'publicite' ); ?>">Publicité</a>, <a href="<?php echo url( 'partenariat' ); ?>">Partenariat</a> et <a href="<?php echo url( 'concours' ); ?>">Concours</a> arrivent ici (et sont aussi envoyées par e-mail à <?php echo e( setting( 'mail_to', setting( 'email' ) ) ); ?>).</p>
<?php else : foreach ( $all as $m ) : ?>
	<div class="adm-msg">
		<h3><?php
			if ( 'publicite' === $m['type'] ) { echo '📣 Publicité'; }
			elseif ( 'concours' === $m['type'] ) { echo '🎁 Participation concours'; }
			else { echo '🤝 Partenariat'; }
		?> — <?php echo e( fmt_date( $m['date'] ) ); ?> <?php echo date( 'H:i', $m['date'] ); ?></h3>
		<dl>
			<?php foreach ( $m['data'] as $k => $v ) :
				if ( is_array( $v ) ) { $v = implode( ', ', $v ); }
				if ( '' === trim( (string) $v ) ) { continue; }
			?>
				<dt><?php echo isset( $labels[ $k ] ) ? e( $labels[ $k ] ) : e( $k ); ?></dt>
				<dd><?php echo e( (string) $v ); ?></dd>
			<?php endforeach; ?>
		</dl>
		<div class="adm-actions"><?php echo adm_delete_form( 'del_message', $m['id'], 'Supprimer ce message' ); ?></div>
	</div>
<?php endforeach; endif; ?>

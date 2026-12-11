<?php
/** Textes et réglages généraux du site. */
$s = settings();
$fields = array(
	'site_name' => 'Nom du site', 'site_slogan' => 'Slogan (sous le nom, footer)',
	'hero_title' => 'Titre du hero (accueil)', 'hero_slogan' => 'Texte du hero (accueil)',
	'logo_url' => 'URL du logo', 'hero_img' => 'URL image hero (fond, optionnel)',
	'img_dancefloor' => 'URL image bloc DanceFloor', 'img_animateur' => 'URL image bloc animateur', 'img_pub' => 'URL image page publicité',
	'marquee_text' => 'Bandeau défilant (séparer les éléments par |)',
	'address' => 'Adresse siège social', 'address2' => 'Adresse studio', 'phone' => 'Téléphone studio', 'phone2' => 'Téléphone secondaire',
	'email' => 'E-mail de contact', 'pub_contact' => 'Contact publicité (nom, tél, e-mail)',
	'facebook' => 'URL Facebook', 'facebook_dfs' => 'URL Facebook DanceFloor System', 'mail_to' => 'E-mail destinataire par défaut des formulaires',
	'mail_publicite' => 'E-mail recevant les demandes de PUBLICITÉ',
	'mail_partenariat' => 'E-mail recevant les demandes de PARTENARIAT (ambassadeur)',
	'bloc_dancefloor_kicker' => 'Kicker bloc DanceFloor', 'bloc_dancefloor_title' => 'Titre bloc DanceFloor', 'bloc_dancefloor_text' => 'Texte bloc DanceFloor',
	'bloc_animateur_title' => 'Titre bloc animateur', 'bloc_animateur_text' => 'Texte bloc animateur', 'bloc_animateur_mail' => 'E-mail candidatures animateur',
	'bandeau_pub_title' => 'Titre bandeau publicité', 'bandeau_pub_text' => 'Texte bandeau publicité',
	'actus_fallback' => 'Texte affiché si aucun podcast',
	'horoscope_source' => 'Horoscope : URL du site partenaire (ex. https://sergeducas.be)',
);
?>
<h1>Textes du site</h1>
<p style="color:var(--adm-grey)">Tous les textes affichés sur le site sont modifiables ici.</p>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_textes">
	<div class="row">
	<?php foreach ( $fields as $k => $label ) : ?>
		<div class="adm-field">
			<label for="<?php echo e( $k ); ?>"><?php echo e( $label ); ?></label>
			<?php if ( in_array( $k, array( 'hero_slogan', 'bloc_dancefloor_text', 'bloc_animateur_text', 'bandeau_pub_text', 'actus_fallback' ), true ) ) : ?>
				<textarea id="<?php echo e( $k ); ?>" name="<?php echo e( $k ); ?>" rows="3"><?php echo e( isset( $s[ $k ] ) ? $s[ $k ] : '' ); ?></textarea>
			<?php else : ?>
				<input type="text" id="<?php echo e( $k ); ?>" name="<?php echo e( $k ); ?>" value="<?php echo e( isset( $s[ $k ] ) ? $s[ $k ] : '' ); ?>">
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	</div>
	<div class="adm-field">
		<label><input type="checkbox" name="horoscope_enabled" value="1" <?php echo setting( 'horoscope_enabled', 1 ) ? 'checked' : ''; ?>> Afficher la page « Horoscope » (menu Services + lien en pied de page — contenu repris chaque jour chez le partenaire, avec lien vers son site)</label>
	</div>
	<div class="adm-field">
		<label><input type="checkbox" name="agenda_enabled" value="1" <?php echo setting( 'agenda_enabled', 1 ) ? 'checked' : ''; ?>> Afficher la page « Agenda » (menu Services, section « prochains événements » sur l’accueil et lien en pied de page)</label>
	</div>
	<div class="adm-actions"><button type="submit" class="adm-btn">Enregistrer</button></div>
</form>

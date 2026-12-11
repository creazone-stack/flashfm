<?php
/** Formulaire d'un concours (création / modification). */
$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$c = $id ? concours_get( $id ) : null;
?>
<h1><?php echo $c ? 'Modifier le concours' : 'Nouveau concours'; ?></h1>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form" enctype="multipart/form-data">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="concours_save">
	<input type="hidden" name="id" value="<?php echo (int) ( $c ? $c['id'] : 0 ); ?>">
	<div class="adm-field">
		<label><input type="checkbox" name="enabled" value="1" <?php echo $c && ! empty( $c['enabled'] ) ? 'checked' : ''; ?>> Activer ce concours (page /concours + lien dans le menu)</label>
	</div>
	<div class="adm-field">
		<label><input type="checkbox" name="featured" value="1" <?php echo $c && ! empty( $c['featured'] ) ? 'checked' : ''; ?>> ★ Mettre ce concours « à la une » sur l'accueil (un seul à la fois)</label>
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="title">Titre du concours</label>
			<input type="text" id="title" name="title" maxlength="150" value="<?php echo e( $c && isset( $c['title'] ) ? $c['title'] : '' ); ?>" placeholder="Ex. : Grand concours de Noël">
		</div>
		<div class="adm-field">
			<label for="mail_to">E-mail recevant les participations</label>
			<input type="email" id="mail_to" name="mail_to" maxlength="150" value="<?php echo e( $c && ! empty( $c['mail_to'] ) ? $c['mail_to'] : setting( 'mail_to', setting( 'email', 'contact@flashfmlaradio.be' ) ) ); ?>">
		</div>
	</div>
	<div class="adm-field">
		<label for="prize">Cadeau à gagner</label>
		<input type="text" id="prize" name="prize" maxlength="200" value="<?php echo e( $c && isset( $c['prize'] ) ? $c['prize'] : '' ); ?>" placeholder="Ex. : 2 places pour…">
	</div>
	<div class="adm-field">
		<label for="question">Question du concours (optionnel — un champ « Votre réponse » sera alors proposé aux visiteurs)</label>
		<input type="text" id="question" name="question" maxlength="300" value="<?php echo e( $c && isset( $c['question'] ) ? $c['question'] : '' ); ?>" placeholder="Ex. : Quel est le slogan de Flash FM ?">
	</div>
	<div class="adm-field">
		<label for="rules">Règles de participation (optionnel)</label>
		<textarea id="rules" name="rules" rows="4" placeholder="Ex. : une participation par personne et par e-mail. Tirage au sort le…"><?php echo e( $c && isset( $c['rules'] ) ? $c['rules'] : '' ); ?></textarea>
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="start">Début des participations (optionnel)</label>
			<input type="date" id="start" name="start" value="<?php echo e( $c && ! empty( $c['start'] ) ? $c['start'] : '' ); ?>">
		</div>
		<div class="adm-field">
			<label for="end">Fin des participations (optionnel)</label>
			<input type="date" id="end" name="end" value="<?php echo e( $c && ! empty( $c['end'] ) ? $c['end'] : '' ); ?>">
		</div>
	</div>
	<div class="adm-field">
		<label for="image">Illustration (URL)</label>
		<input type="url" id="image" name="image" value="<?php echo e( $c && ! empty( $c['image'] ) ? $c['image'] : '' ); ?>">
		<p class="hint">…ou téléversez une image (elle sera hébergée dans <code>uploads/</code>) :</p>
		<input type="file" name="image_file" accept="image/*">
		<?php if ( $c && ! empty( $c['image'] ) ) : ?><p class="hint"><img class="adm-thumb" style="width:120px;height:80px;margin-top:6px" src="<?php echo e( $c['image'] ); ?>" alt=""></p><?php endif; ?>
	</div>
	<p class="hint" style="font-size:.8rem;color:var(--adm-grey)">Si les dates sont renseignées, le formulaire n'est proposé qu'entre le début et la fin. Laissez vide pour un concours sans limite de dates.</p>
	<div class="adm-actions">
		<button type="submit" class="adm-btn">Enregistrer</button>
		<a class="adm-btn adm-btn--ghost" href="<?php echo url( 'admin.php?section=concours' ); ?>">Annuler</a>
	</div>
</form>

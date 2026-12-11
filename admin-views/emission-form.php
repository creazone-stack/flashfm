<?php
/** Formulaire émission. */
$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$em = null;
foreach ( emissions() as $e ) { if ( (int) $e['id'] === $id ) { $em = $e; } }
$anim = animateurs();
?>
<h1><?php echo $em ? 'Modifier l’émission' : 'Nouvelle émission'; ?></h1>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form" enctype="multipart/form-data">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_emission">
	<input type="hidden" name="id" value="<?php echo (int) ( $em ? $em['id'] : 0 ); ?>">
	<div class="adm-field">
		<label for="name">Nom de l’émission *</label>
		<input type="text" id="name" name="name" required value="<?php echo e( $em ? $em['name'] : '' ); ?>">
	</div>
	<div class="adm-field">
		<label for="description">Description</label>
		<textarea id="description" name="description" rows="3" class="adm-editor"><?php echo e( $em && isset( $em['description'] ) ? $em['description'] : '' ); ?></textarea>
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="animateur_id">Animateur (lien vers l’équipe)</label>
			<select id="animateur_id" name="animateur_id">
				<option value="0">— Aucun —</option>
				<?php foreach ( $anim as $a ) : ?>
					<option value="<?php echo (int) $a['id']; ?>" <?php echo $em && (int) $em['animateur_id'] === (int) $a['id'] ? 'selected' : ''; ?>><?php echo e( $a['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="adm-field">
			<label for="image">Illustration (URL)</label>
			<input type="url" id="image" name="image" value="<?php echo e( $em && ! empty( $em['image'] ) ? $em['image'] : '' ); ?>">
			<p class="hint">…ou téléversez une image :</p>
			<input type="file" name="image_file" accept="image/*">
		</div>
	</div>
	<div class="adm-actions">
		<button type="submit" class="adm-btn">Enregistrer</button>
		<a class="adm-btn adm-btn--ghost" href="<?php echo url( 'admin.php?section=emissions' ); ?>">Annuler</a>
	</div>
</form>

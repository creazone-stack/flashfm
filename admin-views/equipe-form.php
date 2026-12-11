<?php
/** Formulaire animateur. */
$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$a = null;
foreach ( animateurs() as $x ) { if ( (int) $x['id'] === $id ) { $a = $x; } }
?>
<h1><?php echo $a ? 'Modifier l’animateur' : 'Nouvel animateur'; ?></h1>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form" enctype="multipart/form-data">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_animateur">
	<input type="hidden" name="id" value="<?php echo (int) ( $a ? $a['id'] : 0 ); ?>">
	<div class="row">
		<div class="adm-field"><label for="name">Nom *</label><input type="text" id="name" name="name" required value="<?php echo e( $a ? $a['name'] : '' ); ?>"></div>
		<div class="adm-field"><label for="role">Rôle</label><input type="text" id="role" name="role" value="<?php echo e( $a ? $a['role'] : 'Animateur' ); ?>" placeholder="Animateur, DJ…"></div>
	</div>
	<div class="adm-field"><label for="bio">Bio / présentation</label><textarea id="bio" name="bio" rows="3"><?php echo e( $a && ! empty( $a['bio'] ) ? $a['bio'] : '' ); ?></textarea></div>
	<div class="adm-field">
		<label for="photo">Photo (URL)</label>
		<input type="url" id="photo" name="photo" value="<?php echo e( $a && ! empty( $a['photo'] ) ? $a['photo'] : '' ); ?>">
		<p class="hint">…ou téléversez une photo :</p>
		<input type="file" name="photo_file" accept="image/*">
	</div>
	<div class="adm-actions">
		<button type="submit" class="adm-btn">Enregistrer</button>
		<a class="adm-btn adm-btn--ghost" href="<?php echo url( 'admin.php?section=equipe' ); ?>">Annuler</a>
	</div>
</form>

<?php
/** Formulaire partenaire. */
$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$p = null;
foreach ( partenaires() as $x ) { if ( (int) $x['id'] === $id ) { $p = $x; } }
?>
<?php /* le formulaire doit être multipart pour l'upload du logo */ ?>
<h1><?php echo $p ? 'Modifier le partenaire' : 'Nouveau partenaire'; ?></h1>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form" enctype="multipart/form-data">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_partenaire">
	<input type="hidden" name="id" value="<?php echo (int) ( $p ? $p['id'] : 0 ); ?>">
	<div class="row">
		<div class="adm-field"><label for="name">Nom *</label><input type="text" id="name" name="name" required value="<?php echo e( $p ? $p['name'] : '' ); ?>"></div>
		<div class="adm-field"><label for="tag">Accroche</label><input type="text" id="tag" name="tag" value="<?php echo e( $p ? $p['tag'] : '' ); ?>" placeholder="Ex. : Boulangerie — Couvin"></div>
	</div>
	<div class="adm-field"><label for="url">Site web (URL)</label><input type="url" id="url" name="url" value="<?php echo e( $p && ! empty( $p['url'] ) ? $p['url'] : '' ); ?>"></div>
	<div class="adm-field">
		<label for="image">Logo / photo du partenaire (URL)</label>
		<input type="url" id="image" name="image" value="<?php echo e( $p && ! empty( $p['image'] ) ? $p['image'] : '' ); ?>">
		<p class="hint">…ou téléversez un logo (max 5 Mo, images uniquement) :</p>
		<input type="file" name="image_file" accept="image/*">
		<?php if ( $p && ! empty( $p['image'] ) ) : ?><p style="margin-top:8px"><img src="<?php echo e( $p['image'] ); ?>" alt="" style="max-height:56px;border-radius:8px"></p><?php endif; ?>
	</div>
	<div class="adm-field"><label for="description">Description (page Annonceurs &amp; Partenaires)</label><textarea id="description" name="description" rows="4"><?php echo e( $p && ! empty( $p['description'] ) ? $p['description'] : '' ); ?></textarea></div>
	<div class="adm-actions">
		<button type="submit" class="adm-btn">Enregistrer</button>
		<a class="adm-btn adm-btn--ghost" href="<?php echo url( 'admin.php?section=partenaires' ); ?>">Annuler</a>
	</div>
</form>

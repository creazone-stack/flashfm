<?php
/** Formulaire utilisateur (réservé aux admins). */
require_admin();
$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$u = null;
foreach ( store_load( 'users', array() ) as $x ) { if ( (int) $x['id'] === $id ) { $u = $x; } }
?>
<h1><?php echo $u ? 'Modifier l’utilisateur' : 'Nouvel utilisateur'; ?></h1>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_user">
	<input type="hidden" name="id" value="<?php echo (int) ( $u ? $u['id'] : 0 ); ?>">
	<div class="row">
		<div class="adm-field">
			<label for="username">Identifiant *</label>
			<input type="text" id="username" name="username" required value="<?php echo e( $u ? $u['username'] : '' ); ?>" pattern="[A-Za-z0-9_\-]+" title="Lettres, chiffres, tirets, underscore">
		</div>
		<div class="adm-field">
			<label for="role">Rôle</label>
			<select id="role" name="role">
				<option value="editor" <?php echo $u && 'editor' === $u['role'] ? 'selected' : ''; ?>>editor (contenu)</option>
				<option value="admin" <?php echo $u && 'admin' === $u['role'] ? 'selected' : ''; ?>>admin (tout)</option>
			</select>
		</div>
	</div>
	<div class="adm-field">
		<label for="password">Mot de passe <?php echo $u ? '(laisser vide pour conserver l’actuel)' : '*'; ?></label>
		<input type="password" id="password" name="password" <?php echo $u ? '' : 'required'; ?> autocomplete="new-password" minlength="6">
	</div>
	<div class="adm-actions">
		<button type="submit" class="adm-btn">Enregistrer</button>
		<a class="adm-btn adm-btn--ghost" href="<?php echo url( 'admin.php?section=users' ); ?>">Annuler</a>
	</div>
</form>

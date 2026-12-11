<?php /** Page de connexion admin. */ ?>
<div class="adm-login">
	<h1>🎙 Connexion</h1>
	<?php if ( ! is_writable( DATA_DIR ) ) : ?>
		<div class="adm-flash adm-flash--err">⚠️ Le dossier <code><?php echo e( DATA_DIR ); ?></code> n’est pas accessible en écriture : <code>chmod -R 775 <?php echo e( DATA_DIR ); ?> <?php echo e( UPLOAD_DIR ); ?></code></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['msg'] ) && 'erreur' === $_GET['msg'] ) : ?>
		<div class="adm-flash adm-flash--err">Identifiants incorrects.</div>
	<?php endif; ?>
	<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form" style="border:0;padding:0;background:none">
		<input type="hidden" name="action" value="login">
		<div class="adm-field">
			<label for="username">Nom d’utilisateur</label>
			<input type="text" id="username" name="username" required autocomplete="username" autofocus>
		</div>
		<div class="adm-field">
			<label for="password">Mot de passe</label>
			<input type="password" id="password" name="password" required autocomplete="current-password">
		</div>
		<button type="submit" class="adm-btn" style="width:100%;justify-content:center">Se connecter</button>
	</form>
	<p style="text-align:center;margin-top:16px"><a href="<?php echo url( '/' ); ?>">← Retour au site</a></p>
</div>

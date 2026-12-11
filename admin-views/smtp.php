<?php
/** Notifications par e-mail : configuration SMTP + test d'envoi. */
$s = settings();
$smtp = isset( $s['smtp'] ) && is_array( $s['smtp'] ) ? $s['smtp'] : array();
$enc = isset( $smtp['encryption'] ) ? $smtp['encryption'] : 'tls';
?>
<h1>Notifications (e-mail / SMTP)</h1>
<p style="color:var(--adm-grey)">
	Tous les e-mails du site (formulaires publicité / partenariat / concours) partent par ce serveur SMTP.
	Sans configuration SMTP (ou case décochée), le site retombe sur la fonction <code>mail()</code> du serveur.
	Le mot de passe est stocké dans <code>data/settings.json</code> (dossier <code>data/</code> bloqué par .htaccess — jamais servi en HTTP).
</p>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_smtp">
	<div class="adm-field">
		<label><input type="checkbox" name="smtp_enabled" value="1" <?php echo ! empty( $smtp['enabled'] ) ? 'checked' : ''; ?>> Utiliser ce serveur SMTP pour envoyer les notifications</label>
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="smtp_host">Serveur SMTP (hôte) *</label>
			<input type="text" id="smtp_host" name="smtp_host" value="<?php echo e( isset( $smtp['host'] ) ? $smtp['host'] : '' ); ?>" placeholder="Ex. : smtp.infomaniak.com" required>
		</div>
		<div class="adm-field">
			<label for="smtp_port">Port *</label>
			<input type="number" id="smtp_port" name="smtp_port" min="1" max="65535" value="<?php echo (int) ( isset( $smtp['port'] ) ? $smtp['port'] : 587 ); ?>">
		</div>
		<div class="adm-field">
			<label for="smtp_encryption">Chiffrement</label>
			<select id="smtp_encryption" name="smtp_encryption">
				<option value="tls" <?php echo 'tls' === $enc ? 'selected' : ''; ?>>STARTTLS (587)</option>
				<option value="ssl" <?php echo 'ssl' === $enc ? 'selected' : ''; ?>>SSL/TLS (465)</option>
				<option value="none" <?php echo 'none' === $enc ? 'selected' : ''; ?>>Aucun (25)</option>
			</select>
		</div>
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="smtp_user">Login (identifiant)</label>
			<input type="text" id="smtp_user" name="smtp_user" value="<?php echo e( isset( $smtp['user'] ) ? $smtp['user'] : '' ); ?>" autocomplete="off">
		</div>
		<div class="adm-field">
			<label for="smtp_pass">Mot de passe (laisser vide pour conserver l’actuel)</label>
			<input type="password" id="smtp_pass" name="smtp_pass" value="" autocomplete="new-password">
		</div>
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="smtp_from">Adresse d’envoi (From) *</label>
			<input type="email" id="smtp_from" name="smtp_from" value="<?php echo e( isset( $smtp['from'] ) ? $smtp['from'] : '' ); ?>" placeholder="Ex. : contact@flashfmlaradio.be" required>
		</div>
		<div class="adm-field">
			<label for="smtp_from_name">Nom affiché (From name)</label>
			<input type="text" id="smtp_from_name" name="smtp_from_name" value="<?php echo e( isset( $smtp['from_name'] ) ? $smtp['from_name'] : 'Flash FM' ); ?>">
		</div>
	</div>
	<div class="adm-actions"><button type="submit" class="adm-btn">Enregistrer</button></div>
</form>

<h2>Test d’envoi</h2>
<?php $tr = cache_get( 'smtp_test_result' ); if ( is_array( $tr ) && ( ! empty( $tr['ok'] ) || ! empty( $tr['error'] ) ) ) : ?>
	<?php if ( ! empty( $tr['ok'] ) ) : ?>
		<p style="color:#CDE8B5">✅ E-mail de test envoyé avec succès.</p>
	<?php else : ?>
		<p style="color:#FFB3BA">❌ <?php echo e( $tr['error'] ); ?></p>
	<?php endif; ?>
<?php endif; ?>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="smtp_test">
	<div class="row">
		<div class="adm-field">
			<label for="smtp_test_to">Destination du test *</label>
			<input type="email" id="smtp_test_to" name="smtp_test_to" required placeholder="vous@exemple.be">
		</div>
	</div>
	<div class="adm-actions"><button type="submit" class="adm-btn adm-btn--ghost">Envoyer un e-mail de test</button></div>
</form>

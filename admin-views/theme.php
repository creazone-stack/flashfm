<?php
/** Layout du site : thème sombre/clair + thème de Noël avec bannière personnalisée. */
$s = settings();
$theme = setting( 'theme', 'dark' );
?>
<h1>Layout</h1>
<p style="color:var(--adm-grey)">Apparence générale du site public : thème de couleurs, et thème de Noël (neige, 🎄 sur le logo, bannière personnalisée dans le header, accents recolorés).</p>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_layout">

	<h2>Thème de couleurs</h2>
	<div class="row">
		<div class="adm-field">
			<label for="theme">Thème du site</label>
			<select id="theme" name="theme">
				<option value="dark" <?php echo 'dark' === $theme ? 'selected' : ''; ?>>🌙 Sombre (par défaut)</option>
				<option value="light" <?php echo 'light' === $theme ? 'selected' : ''; ?>>☀️ Clair</option>
			</select>
		</div>
	</div>

	<h2>Thème de Noël</h2>
	<div class="adm-field">
		<label><input type="checkbox" name="fete_enabled" value="1" <?php echo setting( 'fete_enabled', 0 ) ? 'checked' : ''; ?>> Activer le thème de Noël sur tout le site</label>
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="fete_label">Bannière personnalisée (affichée dans le header)</label>
			<input type="text" id="fete_label" name="fete_label" maxlength="120" value="<?php echo e( setting( 'fete_label', '🎄 Joyeuses fêtes 2026 — 2027 ! 🎁' ) ); ?>">
		</div>
		<div class="adm-field">
			<label for="fete_accent">Couleur d’accent du thème</label>
			<input type="color" id="fete_accent" name="fete_accent" value="<?php echo e( preg_match( '/^#[0-9a-fA-F]{6}$/', (string) setting( 'fete_accent', '#B00020' ) ) ? setting( 'fete_accent', '#B00020' ) : '#B00020' ); ?>">
		</div>
	</div>
	<p class="hint" style="color:var(--adm-grey);font-size:.85rem">Quand le thème de Noël est actif : chute de neige (désactivée si « prefers-reduced-motion »), 🎄 sur le logo du header, bannière de vœux et accents recolorés sur toutes les pages. Rien n’est chargé quand il est désactivé.</p>

	<div class="adm-actions"><button type="submit" class="adm-btn">Enregistrer</button></div>
</form>

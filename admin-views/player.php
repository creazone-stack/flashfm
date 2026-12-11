<?php
/** Réglages du player : serveur de streaming + stations. */
$p = player_cfg();
$stations = isset( $p['stations'] ) ? $p['stations'] : array();
?>
<h1>Player & radios</h1>
<p style="color:var(--adm-grey)">Flux audio, métadonnées (titre en cours, pochette, historique) et navigation continue.</p>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_player">

	<h2>Serveur de streaming</h2>
	<div class="row">
		<div class="adm-field"><label for="server_base">Base AzuraCast</label><input type="url" id="server_base" name="server_base" value="<?php echo e( isset( $p['server_base'] ) ? $p['server_base'] : '' ); ?>"></div>
		<div class="adm-field"><label for="icecast_url">URL Icecast status-json.xsl</label><input type="text" id="icecast_url" name="icecast_url" value="<?php echo e( isset( $p['icecast_url'] ) ? $p['icecast_url'] : '' ); ?>"></div>
	</div>
	<div class="row">
		<div class="adm-field"><label for="refresh">Rafraîchissement du titre (secondes, min 5)</label><input type="number" id="refresh" name="refresh" min="5" max="120" value="<?php echo (int) ( isset( $p['refresh'] ) ? $p['refresh'] : 10 ); ?>"></div>
		<div class="adm-field"><label for="playlist_url">Source playlist.json (historique « Trouver ce titre ») — URL https://… ou chemin local</label><input type="text" id="playlist_url" name="playlist_url" value="<?php echo e( isset( $p['playlist_url'] ) ? $p['playlist_url'] : '' ); ?>" placeholder="/home/flashfm/public_html/data/playlist.json ou https://…/playlist.json"></div>
	</div>
	<div class="row">
		<div class="adm-field"><label for="preroll_url">Preroll externe (URL — utilisée uniquement si aucun fichier MP3 n’est uploadé ci-dessous)</label><input type="url" id="preroll_url" name="preroll_url" value="<?php echo e( isset( $p['preroll_url'] ) ? $p['preroll_url'] : '' ); ?>" placeholder="https://…/preroll.mp3"></div>
	</div>

	<div class="adm-field">
		<label><input type="checkbox" name="cast_enabled" value="1" <?php echo ! empty( $p['cast_enabled'] ) ? 'checked' : ''; ?>> Bouton Chromecast / enceintes</label>
		<label style="margin-left:18px"><input type="checkbox" name="ajax_nav" value="1" <?php echo ! empty( $p['ajax_nav'] ) ? 'checked' : ''; ?>> Navigation continue (le player ne se recharge pas entre les pages)</label>
	</div>

	<h2>Stations (radios)</h2>
	<?php foreach ( $stations as $i => $st ) : ?>
		<div class="adm-grille-day">
			<h3><?php echo e( $st['name'] ); ?></h3>
			<div class="row">
				<div class="adm-field"><label>Nom</label><input type="text" name="stations[<?php echo $i; ?>][name]" value="<?php echo e( $st['name'] ); ?>"></div>
				<div class="adm-field"><label>Identifiant (slug)</label><input type="text" name="stations[<?php echo $i; ?>][slug]" value="<?php echo e( $st['slug'] ); ?>"></div>
				<div class="adm-field"><label>Fréquence</label><input type="text" name="stations[<?php echo $i; ?>][freq]" value="<?php echo e( isset( $st['freq'] ) ? $st['freq'] : '' ); ?>"></div>
				<div class="adm-field"><label>Montage Icecast</label><input type="text" name="stations[<?php echo $i; ?>][mount]" value="<?php echo e( isset( $st['mount'] ) ? $st['mount'] : '' ); ?>" placeholder="FE"></div>
			</div>
			<div class="row">
				<div class="adm-field"><label>URL du flux audio</label><input type="url" name="stations[<?php echo $i; ?>][stream_url]" value="<?php echo e( $st['stream_url'] ); ?>"></div>
				<div class="adm-field"><label>Logo (URL)</label><input type="url" name="stations[<?php echo $i; ?>][logo_url]" value="<?php echo e( isset( $st['logo_url'] ) ? $st['logo_url'] : '' ); ?>"></div>
				<div class="adm-field"><label>Couleur principale</label><input type="color" name="stations[<?php echo $i; ?>][color]" value="<?php echo e( isset( $st['color'] ) ? $st['color'] : '#B00020' ); ?>"></div>
				<div class="adm-field"><label>Couleur d’accent</label><input type="color" name="stations[<?php echo $i; ?>][accent]" value="<?php echo e( isset( $st['accent'] ) ? $st['accent'] : '#424242' ); ?>"></div>
			</div>
			<div class="adm-field"><label><input type="checkbox" name="stations[<?php echo $i; ?>][enabled]" value="1" <?php echo ( ! isset( $st['enabled'] ) || ! empty( $st['enabled'] ) ) ? 'checked' : ''; ?>> Afficher ce stream dans le player</label></div>
		</div>
	<?php endforeach; ?>
	<p class="hint" style="font-size:.8rem;color:var(--adm-grey)">Pour ajouter une station : dupliquez un bloc ci-dessus en modifiant nom/slug/flux avant d’enregistrer (les lignes vides sont ignorées).</p>
	<div class="adm-actions"><button type="submit" class="adm-btn">Enregistrer</button></div>
</form>

<h2>Historique « Trouver ce titre » — tester la source playlist</h2>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="test_playlist">
	<div class="row">
		<div class="adm-field">
			<label for="playlist_test_url">Source à tester (URL https://… ou chemin local)</label>
			<input type="text" id="playlist_test_url" name="playlist_test_url" value="<?php echo e( isset( $p['playlist_url'] ) ? $p['playlist_url'] : '' ); ?>" placeholder="/home/flashfm/public_html/data/playlist.json ou https://…/playlist.json">
		</div>
	</div>
	<div class="adm-actions"><button type="submit" class="adm-btn adm-btn--ghost">Tester (aperçu du contenu)</button></div>
</form>
<?php $pt = cache_get( 'playlist_test' ); if ( is_array( $pt ) && ! empty( $pt['source'] ) ) : ?>
	<div class="adm-grille-day">
		<h3>Aperçu de la source playlist</h3>
		<p style="color:var(--adm-grey);font-size:.85rem">Source testée : <code><?php echo e( $pt['source'] ); ?></code></p>
		<?php if ( ! empty( $pt['error'] ) ) : ?>
			<p style="color:#FFB3BA">❌ <?php echo e( $pt['error'] ); ?></p>
		<?php else : ?>
			<p><strong><?php echo (int) $pt['count']; ?></strong> entrée(s) au total — voici les 8 premières :</p>
			<?php if ( ! empty( $pt['items'] ) ) : ?>
			<table class="adm-table">
				<thead><tr><th>Date</th><th>Station</th><th>Artiste</th><th>Titre</th></tr></thead>
				<tbody>
				<?php foreach ( $pt['items'] as $row ) : ?>
					<tr>
						<td><?php echo ! empty( $row['played_at'] ) ? e( date( 'd/m/Y H:i', (int) $row['played_at'] ) ) : '—'; ?></td>
						<td><?php echo e( $row['station'] ); ?></td>
						<td><?php echo e( $row['artist'] ); ?></td>
						<td><?php echo e( $row['title'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php else : ?>
				<p style="color:var(--adm-grey)">Aucune entrée exploitable.</p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
<?php endif; ?>

<h2>Publicités preroll (fichiers audio joués en alternance avant le direct)</h2>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" enctype="multipart/form-data" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="preroll_upload">
	<div class="row">
		<div class="adm-field"><label for="preroll_files">Ajouter des fichiers audio (sélection multiple, 20 Mo max par fichier — durée 5 à 15 s, 7–10 s conseillé)</label><input type="file" id="preroll_files" name="preroll_files[]" accept=".mp3,.wav,.ogg,.oga,.m4a,.aac,.flac,.opus,.webm,audio/*" multiple>
			<p class="hint" style="font-size:.8rem;color:var(--adm-grey)">Si ffmpeg est installé sur le serveur, les fichiers sont réencodés en MP3 128 kbps ; sinon seuls les MP3 et WAV sont acceptés tels quels. La durée est mesurée automatiquement.</p></div>
	</div>
	<div class="adm-actions"><button type="submit" class="adm-btn">Envoyer les fichiers</button></div>
</form>
<?php $pr = prerolls_cfg(); ?>
<?php if ( ! empty( $pr['files'] ) ) : ?>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="preroll_save">
	<table style="width:100%;border-collapse:collapse">
		<thead>
			<tr style="text-align:left;color:var(--adm-grey)">
				<th>Libellé (client)</th><th>Fichier</th><th>Durée</th><th>Diffusions</th><th>Dernière diffusion</th><th>Actions</th>
			</tr>
		</thead>
		<tbody>
		<?php $total = 0; foreach ( $pr['files'] as $fl ) : $total += (int) $fl['plays']; ?>
			<tr>
				<td><input type="text" name="preroll_label[<?php echo e( $fl['file'] ); ?>]" value="<?php echo e( $fl['label'] ); ?>" style="width:100%"></td>
				<td style="font-size:.8rem;color:var(--adm-grey)"><?php echo e( $fl['file'] ); ?></td>
				<td><?php echo isset( $fl['duration'] ) ? e( round( (float) $fl['duration'], 1 ) . ' s' ) : '—'; ?></td>
				<td><strong><?php echo (int) $fl['plays']; ?></strong></td>
				<td><?php echo ! empty( $fl['last'] ) ? e( date( 'd/m/Y H:i', (int) $fl['last'] ) ) : '—'; ?></td>
				<td>
					<label style="margin-right:12px"><input type="checkbox" name="preroll_reset[<?php echo e( $fl['file'] ); ?>]" value="1"> Remettre le compteur à 0</label>
					<label><input type="checkbox" name="preroll_del[<?php echo e( $fl['file'] ); ?>]" value="1"> Supprimer</label>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p style="color:var(--adm-grey)">Total de diffusions : <strong><?php echo (int) $total; ?></strong> — rotation en cours : fichier n°<?php echo ( ( (int) $pr['next'] ) % max( 1, count( $pr['files'] ) ) ) + 1; ?> sur <?php echo count( $pr['files'] ); ?>.</p>
	<div class="adm-actions"><button type="submit" class="adm-btn">Enregistrer</button></div>
</form>
<?php else : ?>
<p style="color:var(--adm-grey)">Aucun fichier preroll uploadé pour le moment. Les fichiers ajoutés ici sont joués en alternance (client 1, puis client 2, puis client 3, puis client 1…) au démarrage du direct, une fois par session d’écoute.</p>
<?php endif; ?>

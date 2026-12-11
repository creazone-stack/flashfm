<?php
/** Formulaire article. */
$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$p = null;
foreach ( posts() as $pp ) { if ( (int) $pp['id'] === $id ) { $p = $pp; } }
if ( $id && ! $p ) { $p = null; }
?>
<h1><?php echo $p ? 'Modifier l’article / podcast' : 'Nouvel article / podcast'; ?></h1>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form" enctype="multipart/form-data">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_article">
	<input type="hidden" name="id" value="<?php echo (int) ( $p ? $p['id'] : 0 ); ?>">
	<div class="adm-field">
		<label for="title">Titre *</label>
		<input type="text" id="title" name="title" required value="<?php echo e( $p ? $p['title'] : '' ); ?>">
	</div>
	<div class="row">
		<div class="adm-field">
			<label for="slug">Slug (URL)</label>
			<input type="text" id="slug" name="slug" value="<?php echo e( $p ? $p['slug'] : '' ); ?>" placeholder="laisser vide pour générer automatiquement">
		</div>
		<div class="adm-field">
			<label for="date">Date de publication</label>
			<input type="date" id="date" name="date" value="<?php echo $p && $p['date'] ? date( 'Y-m-d', $p['date'] ) : date( 'Y-m-d' ); ?>">
		</div>
	</div>
	<div class="adm-field">
		<label for="excerpt">Extrait (résumé affiché dans les listes)</label>
		<textarea id="excerpt" name="excerpt" rows="2"><?php echo e( $p ? $p['excerpt'] : '' ); ?></textarea>
	</div>
	<div class="adm-field">
		<label for="content">Contenu (HTML autorisé : p, a, ul, li, h2, h3, strong, em, img…)</label>
		<textarea id="content" name="content" rows="12" class="adm-editor"><?php echo e( $p ? $p['content'] : '' ); ?></textarea>
	</div>
	<div class="adm-field">
		<label for="image">Image à la une (URL)</label>
		<input type="url" id="image" name="image" value="<?php echo e( $p && ! empty( $p['image'] ) ? $p['image'] : '' ); ?>">
		<p class="hint">…ou téléversez une image (elle sera hébergée dans <code>uploads/</code>) :</p>
		<input type="file" name="image_file" accept="image/*">
	</div>
	<div class="adm-field">
		<label for="audio">Podcast audio (URL)</label>
		<input type="url" id="audio" name="audio" value="<?php echo e( $p && ! empty( $p['audio'] ) ? $p['audio'] : '' ); ?>" placeholder="https://… (optionnel)">
		<p class="hint">…ou téléversez un fichier son (MP3, WAV, OGG, M4A, AAC, FLAC, OPUS — <b>60 Mo max</b>, hébergé dans <code>uploads/</code>). L’envoi démarre dès la sélection du fichier, indépendamment de l’enregistrement de l’article :</p>
		<input type="file" name="audio_file" accept="audio/*,.mp3,.wav,.ogg,.oga,.m4a,.aac,.flac,.opus,.webm,.mp4">
		<div id="audio-progress" class="adm-progress" hidden>
			<div id="audio-progress-fill" class="adm-progress__fill"></div>
			<span id="audio-progress-pct" class="adm-progress__pct">0%</span>
		</div>
		<p id="audio-upload-status" class="hint" style="margin-top:6px"></p>
		<?php if ( $p && ! empty( $p['audio'] ) ) : ?>
		<p class="hint" style="margin-top:8px">
			<audio controls preload="none" src="<?php echo e( $p['audio'] ); ?>" style="width:100%;max-width:440px;height:40px"></audio>
			<?php if ( ! empty( $p['audio_duration'] ) ) : ?> &nbsp;Durée : <?php echo e( fmt_duration( (int) $p['audio_duration'] ) ); ?><?php endif; ?>
		</p>
		<?php endif; ?>
	</div>
	<div class="adm-actions">
		<button type="submit" class="adm-btn">Enregistrer</button>
		<a class="adm-btn adm-btn--ghost" href="<?php echo url( 'admin.php?section=articles' ); ?>">Annuler</a>
	</div>
	<script>
(function () {
	var file = document.querySelector('input[name="audio_file"]');
	if (!file || !file.form) return;
	var url = document.getElementById('audio');
	var bar = document.getElementById('audio-progress');
	var fill = document.getElementById('audio-progress-fill');
	var pct = document.getElementById('audio-progress-pct');
	var status = document.getElementById('audio-upload-status');
	var csrfInput = file.form.querySelector('input[name="csrf"]');
	file.addEventListener('change', function () {
		if (!file.files.length || !window.FormData || !window.XMLHttpRequest) return; // repli : upload classique au submit
		var fd = new FormData();
		fd.append('action', 'upload_audio');
		fd.append('csrf', csrfInput ? csrfInput.value : '');
		fd.append('audio_file', file.files[0]);
		var xhr = new XMLHttpRequest();
		xhr.open('POST', file.form.getAttribute('action') || 'admin.php');
		bar.hidden = false;
		fill.style.width = '0%';
		pct.textContent = '0%';
		status.style.color = '';
		status.textContent = 'Envoi en cours…';
		xhr.upload.addEventListener('progress', function (e) {
			if (e.lengthComputable) {
				var p = Math.round((e.loaded / e.total) * 100);
				fill.style.width = p + '%';
				pct.textContent = p + '%';
			}
		});
		xhr.onload = function () {
			var data = {};
			try { data = JSON.parse(xhr.responseText); } catch (err) {}
			if (xhr.status === 200 && data.ok) {
				url.value = data.url;
				fill.style.width = '100%';
				pct.textContent = '100%';
				var dur = data.duration ? ', durée ' + Math.floor(data.duration / 60) + ':' + ('0' + (data.duration % 60)).slice(-2) : '';
				status.style.color = '#CDE8B5';
				status.textContent = '✅ Fichier envoyé : ' + data.file + ' (' + (Math.round(data.size / 104857.6) / 10) + ' Mo' + dur + ') — l’URL est renseignée, enregistrez l’article.';
				// éviter un double envoi au submit du formulaire
				var clone = file.cloneNode(true);
				file.parentNode.replaceChild(clone, file);
			} else {
				fill.style.width = '0%';
				pct.textContent = '0%';
				status.style.color = '#FFB3BA';
				status.textContent = '❌ ' + (data.error || ('Erreur HTTP ' + xhr.status));
			}
		};
		xhr.onerror = function () {
			fill.style.width = '0%';
			status.style.color = '#FFB3BA';
			status.textContent = '❌ Erreur réseau pendant l’envoi (le fichier sera renvoyé à l’enregistrement du formulaire).';
		};
		xhr.send(fd);
	});
})();
	</script>
</form>

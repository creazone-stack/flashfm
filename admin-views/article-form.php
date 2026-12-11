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
		<p class="hint">…ou téléversez une image (hébergée dans <code>uploads/</code>, 5 Mo max — envoi avec barre de progression, comme pour le podcast) :</p>
		<input type="file" name="image_file" accept="image/*">
	</div>
	<div class="adm-field">
		<label for="audio">Podcast audio (URL)</label>
		<input type="url" id="audio" name="audio" value="<?php echo e( $p && ! empty( $p['audio'] ) ? $p['audio'] : '' ); ?>" placeholder="https://… (optionnel)">
		<p class="hint">…ou téléversez un fichier son (MP3, WAV, OGG, M4A, AAC, FLAC, OPUS — <b>60 Mo max</b>, hébergé dans <code>uploads/</code>). L’envoi démarre dès la sélection du fichier, indépendamment de l’enregistrement de l’article :</p>
		<input type="file" name="audio_file" accept="audio/*,.mp3,.wav,.ogg,.oga,.m4a,.aac,.flac,.opus,.webm,.mp4">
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
	function fmtSize(b) { return (Math.round(b / 104857.6) / 10) + ' Mo'; }
	function fmtDur(s) { return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); }
	function ensureUI(input) {
		var p = input.parentNode;
		var bar = p.querySelector('.adm-progress');
		if (!bar) {
			bar = document.createElement('div');
			bar.className = 'adm-progress';
			bar.hidden = true;
			var fill = document.createElement('div');
			fill.className = 'adm-progress__fill';
			var pct = document.createElement('span');
			pct.className = 'adm-progress__pct';
			pct.textContent = '0%';
			bar.appendChild(fill);
			bar.appendChild(pct);
			p.insertBefore(bar, input.nextSibling);
		}
		var status = p.querySelector('.adm-upload-status');
		if (!status) {
			status = document.createElement('p');
			status.className = 'hint adm-upload-status';
			status.style.marginTop = '6px';
			p.insertBefore(status, bar.nextSibling);
		}
		return { bar: bar, fill: bar.querySelector('.adm-progress__fill'), pct: bar.querySelector('.adm-progress__pct'), status: status };
	}
	var form = document.querySelector('form.adm-form');
	if (!form) return;
	var csrfInput = form.querySelector('input[name="csrf"]');
	form.addEventListener('change', function (e) {
		var t = e.target;
		var cfg = null;
		if (t.name === 'audio_file') { cfg = { urlId: 'audio', action: 'upload_audio', max: 62914560, label: '60 Mo' }; }
		else if (t.name === 'image_file') { cfg = { urlId: 'image', action: 'upload_image', max: 5242880, label: '5 Mo' }; }
		if (!cfg || !t.files || !t.files.length) { return; }
		if (!window.FormData || !window.XMLHttpRequest) { return; } // repli : upload classique au submit
		var f = t.files[0];
		var ui = ensureUI(t);
		if (f.size > cfg.max) {
			ui.status.style.color = '#FFB3BA';
			ui.status.textContent = '❌ Fichier trop volumineux : ' + cfg.label + ' max (' + fmtSize(f.size) + ').';
			t.value = '';
			return;
		}
		var url = document.getElementById(cfg.urlId);
		var fd = new FormData();
		fd.append('action', cfg.action);
		fd.append('csrf', csrfInput ? csrfInput.value : '');
		fd.append(t.name, f);
		var xhr = new XMLHttpRequest();
		xhr.open('POST', form.getAttribute('action') || 'admin.php');
		ui.bar.hidden = false;
		ui.fill.style.width = '0%';
		ui.pct.textContent = '0%';
		ui.status.style.color = '';
		ui.status.textContent = 'Envoi en cours…';
		xhr.upload.addEventListener('progress', function (ev) {
			if (ev.lengthComputable) {
				var p = Math.round((ev.loaded / ev.total) * 100);
				ui.fill.style.width = p + '%';
				ui.pct.textContent = p + '%';
			}
		});
		xhr.onload = function () {
			var data = {};
			try { data = JSON.parse(xhr.responseText); } catch (err) {}
			if (xhr.status === 200 && data.ok) {
				if (url) { url.value = data.url; }
				ui.fill.style.width = '100%';
				ui.pct.textContent = '100%';
				var extra = data.duration ? ', durée ' + fmtDur(data.duration) : '';
				ui.status.style.color = '#CDE8B5';
				ui.status.textContent = '✅ Envoyé : ' + data.file + ' (' + fmtSize(data.size) + extra + ') — enregistrez l’article pour valider.';
				// éviter un double envoi au submit : le champ fichier est vidé (délégation = listener conservé)
				t.value = '';
			} else {
				ui.fill.style.width = '0%';
				ui.pct.textContent = '0%';
				ui.status.style.color = '#FFB3BA';
				ui.status.textContent = '❌ ' + (data.error || ('Erreur HTTP ' + xhr.status + (xhr.responseText && xhr.responseText.indexOf('<') === 0 ? ' (réponse non JSON — session expirée ? reconnectez-vous)' : '')));
			}
		};
		xhr.onerror = function () {
			ui.fill.style.width = '0%';
			ui.status.style.color = '#FFB3BA';
			ui.status.textContent = '❌ Erreur réseau pendant l’envoi (le fichier sera renvoyé à l’enregistrement du formulaire).';
		};
		xhr.send(fd);
	});
})();
	</script>
</form>

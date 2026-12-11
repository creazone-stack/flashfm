<?php
/** Formulaire article. */
$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
$p = null;
foreach ( posts() as $pp ) { if ( (int) $pp['id'] === $id ) { $p = $pp; } }
if ( $id && ! $p ) { $p = null; }
?>
<h1><?php echo $p ? 'Modifier l’article' : 'Nouvel article'; ?></h1>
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
		<p class="hint">…ou téléversez un fichier son (MP3, WAV, OGG, M4A, AAC, FLAC, OPUS — <b>20 Mo max</b>, hébergé dans <code>uploads/</code>) :</p>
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
</form>

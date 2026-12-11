<?php
/** Gestion de la grille antenne : 7 jours, créneaux start/end + émission. */
$days = array( 1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche' );
$g = grille();
$ems = emissions();
?>
<h1>Grille antenne</h1>
<p style="color:var(--adm-grey)">Ajoutez/retirez des créneaux par jour. Chaque créneau pointe vers une émission (qui porte sa description, son illustration et son animateur).</p>
<form method="post" action="<?php echo url( 'admin.php' ); ?>" class="adm-form" id="grille-form">
	<?php echo csrf_field(); ?>
	<input type="hidden" name="action" value="save_grille">
	<?php foreach ( $days as $d => $label ) : ?>
		<div class="adm-grille-day">
			<h3><?php echo e( $label ); ?></h3>
			<div class="adm-slots" data-day="<?php echo $d; ?>">
				<?php foreach ( $g[ $d ] as $i => $slot ) : ?>
					<div class="adm-slot-row">
						<input type="text" name="slots[<?php echo $d; ?>][<?php echo $i; ?>][start]" value="<?php echo e( $slot[0] ); ?>" placeholder="HH:MM" pattern="([01]\d|2[0-3]):[0-5]\d" required>
						<input type="text" name="slots[<?php echo $d; ?>][<?php echo $i; ?>][end]" value="<?php echo e( $slot[1] ); ?>" placeholder="HH:MM (24:00 = minuit)" pattern="(2[0-4]|[01]\d):[0-5]\d" required>
						<select name="slots[<?php echo $d; ?>][<?php echo $i; ?>][emission]">
							<?php foreach ( $ems as $em ) : ?>
								<option value="<?php echo (int) $em['id']; ?>" <?php echo (int) $slot[2] === (int) $em['id'] ? 'selected' : ''; ?>><?php echo e( $em['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="adm-btn adm-btn--danger adm-btn--small adm-slot-del">✕</button>
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="adm-btn adm-btn--ghost adm-btn--small adm-slot-add" data-day="<?php echo $d; ?>">+ Ajouter un créneau</button>
		</div>
	<?php endforeach; ?>
	<div class="adm-actions"><button type="submit" class="adm-btn">Enregistrer la grille</button></div>
</form>
<script>
(function () {
	function row(day, idx, srcSelect) {
		var div = document.createElement("div");
		div.className = "adm-slot-row";
		var sel = srcSelect.cloneNode(true);
		sel.name = 'slots[' + day + '][' + idx + '][emission]';
		div.innerHTML = '<input type="text" name="slots[' + day + '][' + idx + '][start]" placeholder="HH:MM" pattern="([01]\\d|2[0-3]):[0-5]\\d" required>' +
			'<input type="text" name="slots[' + day + '][' + idx + '][end]" placeholder="HH:MM (24:00 = minuit)" pattern="(2[0-4]|[01]\\d):[0-5]\\d" required>';
		div.appendChild(sel);
		var del = document.createElement("button");
		del.type = "button";
		del.className = "adm-btn adm-btn--danger adm-btn--small adm-slot-del";
		del.textContent = "✕";
		div.appendChild(del);
		return div;
	}
	function nextIdx(wrap, day) {
		var max = -1;
		wrap.querySelectorAll('input[name^="slots[' + day + ']["]').forEach(function (el) {
			var m = el.name.match(/^slots\[\d+\]\[(\d+)\]\[/);
			if (m) { max = Math.max(max, parseInt(m[1], 10)); }
		});
		return max + 1;
	}
	document.querySelectorAll(".adm-slot-add").forEach(function (btn) {
		btn.addEventListener("click", function () {
			var day = btn.getAttribute("data-day");
			var wrap = document.querySelector('.adm-slots[data-day="' + day + '"]');
			var srcSelect = wrap.querySelector('select') || document.querySelector('.adm-slots select');
			wrap.appendChild(row(day, nextIdx(wrap, day), srcSelect));
		});
	});
	document.addEventListener("click", function (e) {
		if (e.target.closest(".adm-slot-del")) e.target.closest(".adm-slot-row").remove();
	});
})();
</script>

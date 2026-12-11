/* Lecteur podcast personnalisé des actus + preroll avant CHAQUE lecture.
   Le spot vient de la même rotation serveur que le direct (api/preroll),
   sans dédoublonnage de session/jour : rejoué à chaque lecture du podcast. */
(function () {
	"use strict";

	var wrap = document.querySelector(".fe-podcast");
	if (!wrap) return;
	var audio = wrap.querySelector("audio");
	if (!audio) return;
	var btn = wrap.querySelector(".fe-podcast__play");
	var bar = wrap.querySelector(".fe-podcast__bar");
	var fill = wrap.querySelector(".fe-podcast__fill");
	var knob = wrap.querySelector(".fe-podcast__knob");
	var time = wrap.querySelector(".fe-podcast__time");
	var note = wrap.querySelector(".fe-podcast__preroll");
	var prerollUrl = window.FREG_PLAYER && window.FREG_PLAYER.prerollUrl;

	function fmt(s) {
		s = Math.max(0, Math.floor(s || 0));
		var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
		return (h ? h + ":" : "") + (h ? String(m).padStart(2, "0") : String(m)) + ":" + String(sec).padStart(2, "0");
	}
	function updateUI() {
		var d = audio.duration, c = audio.currentTime || 0;
		var pct = (d && isFinite(d)) ? Math.min(100, (c / d) * 100) : 0;
		if (fill) fill.style.width = pct + "%";
		if (knob) knob.style.left = pct + "%";
		if (bar) bar.setAttribute("aria-valuenow", String(Math.round(pct)));
		if (time) time.textContent = fmt(c) + (d && isFinite(d) ? " / " + fmt(d) : "");
	}
	function setPlaying(p) {
		wrap.classList.toggle("is-playing", p);
		if (btn) btn.setAttribute("aria-label", p ? "Mettre en pause" : "Lire le podcast");
	}

	if (btn) {
		btn.addEventListener("click", function () {
			if (audio.paused) { audio.play().catch(function () {}); } else { audio.pause(); }
		});
	}

	/* ---------- Preroll avant chaque lecture ----------
	   state : "idle" | "preroll" (spot en cours) | "resuming" (reprise du podcast) */
	var state = "idle";
	var seq = 0;
	audio.addEventListener("play", function () {
		if (state === "preroll") { return; }
		if (state === "resuming") { state = "idle"; setPlaying(true); return; }
		setPlaying(true);
		if (!prerollUrl) { return; }
		var mySeq = ++seq;
		var podcastSrc = audio.currentSrc || audio.src;
		audio.pause();
		fetch(prerollUrl + (prerollUrl.indexOf("?") > -1 ? "&" : "?") + "_=" + Date.now(), { credentials: "same-origin", cache: "no-store" })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (data) {
				if (mySeq !== seq) return;
				if (!data || !data.url) { resume(); return; }
				state = "preroll";
				setPlaying(true);
				if (note) {
					note.hidden = false;
					note.textContent = "📣 Spot publicitaire" + (data.label ? " — " + data.label : "") + "…";
				}
				var done = false;
				var finish = function () {
					if (done || mySeq !== seq) return;
					done = true;
					if (note) note.hidden = true;
					state = "resuming";
					audio.src = podcastSrc;
					audio.play().catch(function () { state = "idle"; setPlaying(false); });
				};
				audio.addEventListener("ended", finish, { once: true });
				audio.addEventListener("error", finish, { once: true });
				audio.src = data.url;
				audio.play().catch(finish);
			})
			.catch(function () {
				if (mySeq !== seq) return;
				resume();
			});

		function resume() {
			if (note) note.hidden = true;
			state = "resuming";
			audio.src = podcastSrc;
			audio.play().catch(function () { state = "idle"; setPlaying(false); });
		}
	});

	audio.addEventListener("pause", function () { if (state !== "preroll") setPlaying(false); });
	audio.addEventListener("ended", function () {
		setPlaying(false);
		if (fill) fill.style.width = "0%";
		if (knob) knob.style.left = "0%";
	});
	audio.addEventListener("timeupdate", updateUI);
	audio.addEventListener("loadedmetadata", updateUI);

	/* ---------- Barre de progression (clic + glisser) ---------- */
	if (bar) {
		var seek = function (clientX) {
			var r = bar.getBoundingClientRect();
			if (!r.width) return;
			var ratio = Math.min(1, Math.max(0, (clientX - r.left) / r.width));
			if (audio.duration && isFinite(audio.duration)) {
				audio.currentTime = ratio * audio.duration;
				updateUI();
			}
		};
		var dragging = false;
		bar.addEventListener("pointerdown", function (e) {
			dragging = true;
			try { bar.setPointerCapture(e.pointerId); } catch (err) {}
			seek(e.clientX);
			e.preventDefault();
		});
		bar.addEventListener("pointermove", function (e) { if (dragging) seek(e.clientX); });
		bar.addEventListener("pointerup", function () { dragging = false; });
		bar.addEventListener("keydown", function (e) {
			if (!audio.duration || !isFinite(audio.duration)) return;
			if (e.key === "ArrowRight") { audio.currentTime = Math.min(audio.duration, audio.currentTime + 5); updateUI(); }
			if (e.key === "ArrowLeft") { audio.currentTime = Math.max(0, audio.currentTime - 5); updateUI(); }
		});
	}

	updateUI();
})();

/* Fr-Eg Site 2027 — app.js : menu mobile, hero EN DIRECT, « À suivre »,
   grille (badge ON AIR uniquement le jour en cours), bannière cookies,
   navigation AJAX (ré-init via freg:navigated). */
(function () {
	"use strict";

	var burger = document.getElementById("fe-burger");
	var nav = document.getElementById("fe-nav");
	if (burger && nav) {
		burger.addEventListener("click", function () {
			var open = nav.classList.toggle("is-open");
			burger.setAttribute("aria-expanded", open ? "true" : "false");
		});
		nav.addEventListener("click", function (e) {
			if (e.target.closest("a")) nav.classList.remove("is-open");
		});
	}

	/* Boutons « Écouter » -> player (événement freg:play) */
	document.addEventListener("click", function (e) {
		var btn = e.target.closest ? e.target.closest("[data-fe-stream]") : null;
		if (!btn) return;
		e.preventDefault();
		document.dispatchEvent(new CustomEvent("freg:play", { detail: { slug: btn.getAttribute("data-fe-stream") } }));
	});

	function h2m(t) { var p = t.split(":"); return +p[0] * 60 + +p[1]; }
	function brusselsNow() { return new Date(new Date().toLocaleString("en-US", { timeZone: "Europe/Brussels" })); }
	function todayNum() { var d = brusselsNow().getDay(); return d === 0 ? 7 : d; }
	var SCHEDULE = null;

	/* Marquee : on duplique le contenu pour une boucle parfaite (-50%) */
	var track = document.getElementById("fe-marquee-track");
	if (track) track.innerHTML += track.innerHTML;

	/* Équaliseur animé discret en fond de hero (barres générées, délais aléatoires) */
	var eq = document.getElementById("fe-hero-eq");
	if (eq && !eq.childNodes.length) {
		for (var i = 0; i < 56; i++) {
			var b = document.createElement("i");
			b.style.height = (18 + Math.random() * 82) + "%";
			b.style.animationDelay = (Math.random() * -1.8).toFixed(2) + "s";
			b.style.animationDuration = (1.1 + Math.random() * 1.4).toFixed(2) + "s";
			eq.appendChild(b);
		}
	}

	function fetchSchedule() {
		if (!window.FREG_SITE || !window.FREG_SITE.scheduleUrl) return;
		fetch(window.FREG_SITE.scheduleUrl, { cache: "no-store" })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (d) { if (d) { SCHEDULE = d; renderUpnext(); } })
			.catch(function () {});
	}

	/* ---------- « À suivre » ---------- */
	function renderUpnext() {
		var list = document.getElementById("fe-upnext-list");
		if (!list || !SCHEDULE) return;
		var now = brusselsNow();
		var day = todayNum();
		var mins = now.getHours() * 60 + now.getMinutes();
		var shows = SCHEDULE[day] || [];
		var dayNames = { 1: "lundi", 2: "mardi", 3: "mercredi", 4: "jeudi", 5: "vendredi", 6: "samedi", 7: "dimanche" };
		var current = null, nexts = [], i, s;
		for (i = 0; i < shows.length; i++) {
			s = shows[i];
			if (mins >= h2m(s[0]) && mins < h2m(s[1])) current = s;
			else if (h2m(s[0]) > mins) nexts.push(s);
		}
		if (!current && shows.length && h2m(shows[0][0]) === 0) current = shows[0];
		if (!current && nexts.length === 0 && shows.length) current = shows[shows.length - 1];

		var nowName = document.getElementById("fe-now-name");
		var nowTime = document.getElementById("fe-now-time");
		var nowNext = document.getElementById("fe-now-next");
		if (nowName) nowName.textContent = current ? current[2] : "Flash FM";
		if (nowTime) nowTime.textContent = current ? current[0] + " – " + current[1] + " · " + dayNames[day] : "";
		if (nowNext) nowNext.textContent = nexts[0] ? "Ensuite : " + nexts[0][2] + " à " + nexts[0][0] : "";

		var heroShow = document.getElementById("fe-hero-show");
		if (heroShow && current) heroShow.textContent = current[2];
		var heroNext = document.getElementById("fe-hero-next");
		if (heroNext) heroNext.textContent = nexts[0] ? "Ensuite : " + nexts[0][2] + " à " + nexts[0][0] : "";

		if (nexts.length) {
			list.innerHTML = "";
			nexts.slice(0, 6).forEach(function (n) {
				var li = document.createElement("div");
				li.className = "fe-upnext__item";
				var t = document.createElement("span");
				t.className = "fe-upnext__time";
				t.textContent = n[0] + " – " + n[1];
				var nm = document.createElement("span");
				nm.className = "fe-upnext__name";
				nm.textContent = n[2];
				li.appendChild(t); li.appendChild(nm);
				list.appendChild(li);
			});
		} else {
			list.innerHTML = '<div class="fe-upnext__item"><span class="fe-upnext__time">Toute la nuit</span><span class="fe-upnext__name">Musique de Nuit</span></div>';
		}
	}

	/* ---------- Hero : titre en direct ---------- */
	function renderNowPlaying() {
		var cfg = window.FREG_SITE;
		var song = document.getElementById("fe-hero-song");
		var art = document.getElementById("fe-hero-art");
		var vinyl = document.getElementById("fe-hero-vinyl");
		if (!song || !cfg || !cfg.nowplayingUrl) return;
		var sep = cfg.nowplayingUrl.indexOf("?") === -1 ? "?" : "&";
		fetch(cfg.nowplayingUrl + sep + "_=" + Date.now(), { credentials: "same-origin", cache: "no-store" })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (d) {
				if (!d) return;
				var text = "";
				if (d.title) text = (d.artist ? d.artist + " — " : "") + d.title;
				if (text) song.textContent = "▶ " + text;
				var show = document.getElementById("fe-hero-show");
				if (show && d.show) show.textContent = d.show;
				if (art && vinyl) {
					if (d.art) { art.src = d.art; art.hidden = false; vinyl.hidden = true; }
					else { art.hidden = true; art.removeAttribute("src"); vinyl.hidden = false; }
				}
			})
			.catch(function () {});
	}

	/* ---------- Grille ----------
	   Le badge ON AIR n'est posé que sur le jour EN COURS : les autres jours
	   sont affichés tels quels (pas de tranche « live » à l'heure actuelle). */
	function markLiveSlot(dayEl, num) {
		if (!dayEl) return;
		var isToday = String(num) === String(todayNum());
		var mins = brusselsNow().getHours() * 60 + brusselsNow().getMinutes();
		var slots = dayEl.querySelectorAll(".fe-slot");
		for (var i = 0; i < slots.length; i++) {
			var el = slots[i];
			var live = isToday && h2m(el.getAttribute("data-start")) <= mins && mins < h2m(el.getAttribute("data-end"));
			el.classList.toggle("fe-slot--live", live);
			var badge = el.querySelector(".fe-slot__live-badge");
			if (badge) badge.hidden = !live;
		}
	}
	function showGrilleDay(num) {
		var days = document.querySelectorAll(".fe-grille__day");
		for (var i = 0; i < days.length; i++) days[i].classList.toggle("is-active", days[i].getAttribute("data-daynum") === String(num));
		var btns = document.querySelectorAll(".fe-grille-day-btn");
		for (var j = 0; j < btns.length; j++) btns[j].classList.toggle("is-active", btns[j].getAttribute("data-day") === String(num));
		markLiveSlot(document.getElementById("fe-grille-day-" + num), num);
	}
	document.addEventListener("click", function (e) {
		var btn = e.target.closest ? e.target.closest(".fe-grille-day-btn") : null;
		if (btn) showGrilleDay(btn.getAttribute("data-day"));
	});
	function initGrille() {
		if (!document.getElementById("fe-grille-days")) return;
		showGrilleDay(todayNum());
	}

	/* ---------- Bannière cookies ---------- */
	function cStore(k, v) { try { localStorage.setItem("freg_" + k, JSON.stringify(v)); } catch (e) {} }
	function cRead(k) { try { var v = localStorage.getItem("freg_" + k); return v === null ? null : JSON.parse(v); } catch (e) { return null; } }
	function initCookieBanner() {
		var banner = document.getElementById("fe-cookie-banner");
		if (!banner) return;
		if (cRead("cookie_consent") !== null) { banner.hidden = true; return; }
		banner.hidden = false;
		var acc = document.getElementById("fe-cookie-accept");
		var ref = document.getElementById("fe-cookie-refuse");
		if (acc) acc.addEventListener("click", function () { cStore("cookie_consent", "all"); banner.hidden = true; });
		if (ref) ref.addEventListener("click", function () { cStore("cookie_consent", "essential"); banner.hidden = true; });
	}
	var cookieReset = document.getElementById("fe-cookie-reset");
	if (cookieReset) {
		cookieReset.addEventListener("click", function () {
			try { localStorage.removeItem("freg_cookie_consent"); } catch (e) {}
			window.location.href = window.location.pathname + "?choix=reset";
		});
	}

	/* ---------- Init par page ---------- */
	var timersStarted = false;
	function initPage() {
		initGrille();
		renderUpnext();
		renderNowPlaying();
		if (!timersStarted) {
			timersStarted = true;
			fetchSchedule();
			setInterval(fetchSchedule, 60000);
			var rf = Math.max(5, (window.FREG_SITE && window.FREG_SITE.refresh) || 10) * 1000;
			setInterval(renderNowPlaying, rf);
			setInterval(renderUpnext, 60000);
			setInterval(function () {
				var active = document.querySelector(".fe-grille__day.is-active");
				if (active) markLiveSlot(active, active.getAttribute("data-daynum"));
			}, 30000);
		}
	}

	initCookieBanner();
	initPage();
	document.addEventListener("freg:navigated", initPage);
})();

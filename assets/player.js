/* Fr-Eg Player autonome — player.js
   Lecture continue pendant la navigation AJAX, 3 radios, pochette + titre,
   historique « Trouver ce titre », Chromecast. */
(function () {
	"use strict";

	var CFG = window.FREG_PLAYER || {};
	var stations = CFG.stations || [];
	var current = stations.length ? stations[0] : null;
	var playing = false;
	var histOpen = false;
	var playlistData = [];
	var lastPayload = null;
	var castAvailable = false;
	var castSession = null;
	var prerollDone = false;
	var prerollActive = false;
	var prerollInfo = null;
	try { prerollDone = sessionStorage.getItem("freg_preroll") === "1"; } catch (e) {}

	var $ = function (id) { return document.getElementById(id); };
	var audio = $("freg-audio");

	function store(key, value) { try { localStorage.setItem("freg_" + key, JSON.stringify(value)); } catch (e) {} }
	function read(key, fallback) {
		try { var v = localStorage.getItem("freg_" + key); return v === null ? fallback : JSON.parse(v); }
		catch (e) { return fallback; }
	}
	function fmtWhen(unix) {
		if (!unix) return "";
		var d = new Date(unix * 1000);
		var now = new Date();
		var hm = ("0" + d.getHours()).slice(-2) + ":" + ("0" + d.getMinutes()).slice(-2);
		var sameDay = d.getDate() === now.getDate() && d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
		return sameDay ? hm : ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth() + 1)).slice(-2) + " " + hm;
	}
	function findStation(slug) {
		for (var i = 0; i < stations.length; i++) if (stations[i].slug === slug) return stations[i];
		return null;
	}
	function escapeHtml(s) {
		return String(s || "").replace(/[&<>"']/g, function (c) {
			return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
		});
	}

	/* ---------- NOW PLAYING ---------- */
	function fetchNowPlaying() {
		if (!current || !CFG.restUrl) return;
		var url = CFG.restUrl + "nowplaying/" + encodeURIComponent(current.slug) + "?_=" + Date.now();
		fetch(url, { credentials: "same-origin", cache: "no-store" })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (data) {
				if (!data) return;
				lastPayload = data;
				renderNow(data);
			})
			.catch(function () {});
	}
	function updateBanner() {
		var t;
		if (prerollActive && prerollInfo) {
			t = "SPOT PUBLICITAIRE" + (prerollInfo.label ? " : " + prerollInfo.label : "") + (prerollInfo.plays ? " — diffusion n°" + prerollInfo.plays : "") + " — puis " + current.name + " en direct";
		} else {
			t = "EN DIRECT : " + current.name + (current.freq ? " · " + current.freq : "");
			if (lastPayload) {
				if (lastPayload.show) t += " — " + lastPayload.show;
				if (lastPayload.title) t += " — " + ((lastPayload.artist ? lastPayload.artist + " — " : "") + lastPayload.title);
			}
		}
		var el = $("freg-banner-text");
		// piste défilante : le texte est dupliqué pour une boucle parfaite (-50%)
		el.innerHTML = "<span>" + escapeHtml(t) + "</span><span aria-hidden=\"true\">" + escapeHtml(t) + "</span>";
	}
	function renderNow(data) {
		if (prerollActive) { lastPayload = data; return; } // ne pas écraser l'affichage pendant le preroll
		var song = (data.artist ? data.artist + " — " : "") + data.title;
		$("freg-song").textContent = data.title ? song : "…";
		$("freg-meta").textContent = data.show || current.freq || "";
		updateBanner();
		var art = $("freg-art");
		if (data.art) { art.style.backgroundImage = "url(" + data.art + ")"; art.classList.add("freg-has-art"); }
		else { art.style.backgroundImage = ""; art.classList.remove("freg-has-art"); }
		if (histOpen) renderHistory();
	}
	function tick() {
		fetchNowPlaying();
		setTimeout(tick, Math.max(5, CFG.refresh || 10) * 1000);
	}

	/* ---------- Historique « Trouver ce titre » ---------- */
	function fetchPlaylist() {
		if (!CFG.playlistUrl) return;
		fetch(CFG.playlistUrl + "?_=" + Date.now(), { credentials: "same-origin", cache: "no-store" })
			.then(function (r) { return r.ok ? r.json() : []; })
			.then(function (list) {
				if (Array.isArray(list)) { playlistData = list; if (histOpen) renderHistory(); }
			})
			.catch(function () {});
	}
	function histKey(artist, title, playedAt) {
		return String(artist || "").toLowerCase() + "|" + String(title || "").toLowerCase() + "|" + Math.floor((playedAt || 0) / 60);
	}
	function mergedHistory() {
		var map = {}, out = [], i, key;
		for (i = 0; i < playlistData.length; i++) {
			var p = playlistData[i];
			key = histKey(p.artist, p.title, p.played_at);
			if (map[key]) continue;
			map[key] = true;
			out.push({ artist: p.artist || "", title: p.title || "", played_at: p.played_at || 0, art: p.art || "", station: p.station || "" });
		}
		var api = (lastPayload && lastPayload.history) ? lastPayload.history : [];
		for (i = 0; i < api.length; i++) {
			var h = api[i];
			key = histKey(h.artist, h.title, h.played_at);
			if (map[key]) continue;
			map[key] = true;
			out.push(h);
		}
		out.sort(function (a, b) { return (b.played_at || 0) - (a.played_at || 0); });
		return out.slice(0, 100);
	}
	function openHistory() {
		histOpen = true;
		$("freg-history-panel").hidden = false;
		$("freg-history").classList.add("freg-open");
		fetchPlaylist();
		renderHistory();
	}
	function closeHistory() {
		histOpen = false;
		$("freg-history-panel").hidden = true;
		$("freg-history").classList.remove("freg-open");
	}
	function renderHistory() {
		var q = ($("freg-hist-search").value || "").toLowerCase();
		var list = mergedHistory();
		var html = "";
		var shown = 0;
		for (var i = 0; i < list.length; i++) {
			var line = (list[i].artist ? list[i].artist + " — " : "") + list[i].title;
			var hay = (line + " " + (list[i].station || "")).toLowerCase();
			if (q && hay.indexOf(q) === -1) continue;
			shown++;
			html += '<div class="freg-hist-item">' +
				'<div class="freg-hist-thumb">' +
				(list[i].art ? '<img src="' + list[i].art + '" alt="" loading="lazy">' :
					'<svg viewBox="0 0 24 24" fill="#fff"><path d="M12 3v10.55A4 4 0 1 0 14 17V7h4V3h-6z"/></svg>') +
				"</div>" +
				'<div class="freg-hist-song">' + escapeHtml(line) +
				(list[i].station ? ' <span class="freg-hist-station">' + escapeHtml(list[i].station) + "</span>" : "") +
				"</div>" +
				'<div class="freg-hist-time">' + fmtWhen(list[i].played_at) + "</div>" +
				"</div>";
		}
		$("freg-hist-list").innerHTML = shown ? html :
			'<div class="freg-empty">' + (q ? "Aucun titre trouvé pour « " + escapeHtml(q) + " »." : "Historique indisponible pour le moment.") + "</div>";
	}

	/* ---------- Stations ---------- */
	function buildStations() {
		var wrap = $("freg-stations");
		wrap.innerHTML = "";
		stations.forEach(function (s) {
			var btn = document.createElement("button");
			btn.type = "button";
			btn.className = "freg-station" + (s.slug === current.slug ? " freg-active" : "");
			btn.setAttribute("role", "tab");
			btn.dataset.slug = s.slug;
			btn.title = s.name + (s.freq ? " — " + s.freq : "");
			btn.innerHTML = s.logo_url
				? '<img src="' + s.logo_url + '" alt="' + escapeHtml(s.name) + '" width="44" height="38">'
				: '<span class="freg-station-fallback" style="background:linear-gradient(135deg,' + s.color + "," + (s.accent || s.color) + ')">' + escapeHtml(s.name.charAt(0)) + "</span>";
			btn.addEventListener("click", function () { switchStation(s.slug); });
			wrap.appendChild(btn);
		});
	}
	function switchStation(slug) {
		var s = findStation(slug);
		if (!s || slug === current.slug) return;
		current = s;
		cancelPreroll();
		store("station", slug);
		applyStationStyle();
		buildStations();
		updateBanner();
		if (playing && !castSession) {
			audio.src = s.stream_url;
			audio.play().catch(function () {});
		} else {
			playing = false;
			updatePlayIcon();
		}
		if (castSession) castLoad(true);
		lastPayload = null;
		$("freg-song").textContent = "Chargement…";
		fetchNowPlaying();
	}
	function applyStationStyle() {
		var root = $("freg-player");
		root.style.setProperty("--freg-color", current.color);
		root.style.setProperty("--freg-accent", current.accent || current.color);
	}

	/* ---------- Lecture ---------- */
	function updatePlayIcon() {
		var play = document.querySelector("#freg-play .freg-icon-play");
		var pause = document.querySelector("#freg-play .freg-icon-pause");
		if (play) play.style.display = playing ? "none" : "";
		if (pause) pause.style.display = playing ? "" : "none";
	}
	function cancelPreroll() {
		if (!prerollActive) return;
		prerollActive = false;
		prerollInfo = null;
		prerollDone = true;
		var player = $("freg-player");
		if (player) player.classList.remove("freg-preroll");
		try { sessionStorage.setItem("freg_preroll", "1"); } catch (e) {}
	}
	function playPreroll() {
		prerollActive = true;
		var song = $("freg-song");
		var meta = $("freg-meta");
		var player = $("freg-player");
		if (song) song.textContent = "Votre écoute commence…";
		if (player) player.classList.add("freg-preroll");
		var goLive = function () {
			if (!prerollActive) return;
			cancelPreroll();
			audio.src = current.stream_url;
			audio.play().catch(function () {});
			fetchNowPlaying();
		};
		fetch(CFG.prerollUrl + "?_=" + Date.now(), { credentials: "same-origin", cache: "no-store" })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (data) {
				if (!prerollActive) return;
				if (!data || !data.url) { goLive(); return; }
				prerollInfo = data;
				if (song) song.textContent = "📢 Spot publicitaire" + (data.label ? " — " + data.label : "");
				if (meta) {
					var bits = [];
					if (data.plays) bits.push("Diffusion n°" + data.plays);
					if (data.duration) bits.push(Math.round(data.duration) + " s");
					meta.textContent = (bits.length ? bits.join(" · ") + " — puis " : "") + current.name + " en direct";
				}
				updateBanner();
				audio.addEventListener("ended", goLive, { once: true });
				audio.addEventListener("error", goLive, { once: true });
				audio.src = data.url;
				audio.play().catch(goLive);
			})
			.catch(goLive);
	}
	function togglePlay() {
		if (castAvailable && castSession) { castToggle(); return; }
		playing = !playing;
		if (playing) {
			if (!audio.src && CFG.prerollUrl && !prerollDone) {
				playPreroll();
				fetchNowPlaying();
			} else {
				if (!audio.src) audio.src = current.stream_url;
				audio.play().catch(function () {});
				fetchNowPlaying();
			}
		} else {
			audio.pause();
		}
		updatePlayIcon();
	}

	/* ---------- Chromecast (chargé à la demande) ---------- */
	function initCast() {
		if (!CFG.cast || !window.chrome || !window.chrome.cast || !window.cast) return;
		castAvailable = true;
		var context = cast.framework.CastContext.getInstance();
		context.setOptions({
			receiverApplicationId: chrome.cast.media.DEFAULT_MEDIA_RECEIVER_APP_ID,
			autoJoinPolicy: chrome.cast.AutoJoinPolicy.ORIGIN_SCOPED
		});
		context.addEventListener(cast.framework.CastContextEventType.SESSION_STATE_CHANGED, function (e) {
			castSession = (e.sessionState === "SESSION_STARTED" || e.sessionState === "SESSION_RESUMED") ? context.getCurrentSession() : null;
			var btn = $("freg-cast");
			if (btn) btn.classList.toggle("freg-casting", !!castSession);
			if (castSession) { playing = true; castLoad(); updatePlayIcon(); }
		});
	}
	function castLoad(autoplay) {
		if (!castSession) return;
		var mediaInfo = new chrome.cast.media.MediaInfo(current.stream_url, "audio/mpeg");
		mediaInfo.metadata = new chrome.cast.media.MusicMediaMetadata();
		mediaInfo.metadata.title = current.name;
		mediaInfo.metadata.artist = ($("freg-song") || {}).textContent || "";
		var req = new chrome.cast.media.LoadRequest(mediaInfo);
		req.autoplay = autoplay !== false;
		castSession.loadMedia(req).catch(function () {});
	}
	function castToggle() {
		var player = castSession && castSession.getMediaSession();
		if (!player) return;
		player.getPlayerState() === "PLAYING" ? player.pause() : player.play();
		playing = player.getPlayerState() !== "PLAYING";
		updatePlayIcon();
	}
	function onCastButton() {
		if (!CFG.cast) return;
		if (!window.isSecureContext) {
			alert("La diffusion sur enceinte (Chromecast) nécessite une connexion HTTPS sécurisée — ouvrez le site en https://.");
			return;
		}
		if (!castAvailable) {
			var s = document.createElement("script");
			s.src = "https://www.gstatic.com/cv/js/sender/v1/cast_framework.js";
			s.onload = function () {
				if (!window.chrome || !window.chrome.cast || !window.cast) {
					alert("La diffusion Chromecast fonctionne uniquement avec le navigateur Chrome ou Edge.");
					return;
				}
				initCast();
				castAvailable = true;
				var context = cast.framework.CastContext.getInstance();
				context.requestSession().catch(function () {});
			};
			s.onerror = function () {
				alert("Le script Google Cast (www.gstatic.com) est bloqué sur cette page : vérifiez votre navigateur (Chrome/Edge), désactivez les bloqueurs de scripts/extensions, ou autorisez www.gstatic.com dans la CSP du serveur.");
			};
			document.head.appendChild(s);
			return;
		}
		var context = cast.framework.CastContext.getInstance();
		context.requestSession().catch(function () {});
	}

	/* ---------- Navigation continue (le player ne se recharge jamais) ---------- */
	function findMain(doc) {
		var candidates = ["#content", "main", "#primary", "#main"];
		for (var i = 0; i < candidates.length; i++) {
			if (doc.querySelector(candidates[i])) return candidates[i];
		}
		return null;
	}
	function navigateTo(url, push) {
		if (!CFG.ajaxNav) { window.location.href = url; return; }
		fetch(url, { headers: { "X-Freg-Navigation": "1" } })
			.then(function (r) { return r.text(); })
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, "text/html");
				var sel = findMain(document);
				var oldMain = sel ? document.querySelector(sel) : null;
				var newMain = sel ? doc.querySelector(sel) : null;
				if (!oldMain || !newMain) { window.location.href = url; return; }
				oldMain.innerHTML = newMain.innerHTML;
				document.title = doc.title;
				if (push) history.pushState({ freg: true }, "", url);
				var hash = url.indexOf("#") !== -1 ? url.slice(url.indexOf("#")) : "";
				if (hash && oldMain.querySelector(hash)) {
					var target = oldMain.querySelector(hash);
					window.scrollTo({ top: Math.max(0, target.getBoundingClientRect().top + window.pageYOffset - 10) });
				} else {
					window.scrollTo({ top: 0 });
				}
				document.dispatchEvent(new Event("freg:navigated"));
				newMain.querySelectorAll("script").forEach(function (old) {
					var s = document.createElement("script");
					for (var a = 0; a < old.attributes.length; a++) s.setAttribute(old.attributes[a].name, old.attributes[a].value);
					if (!s.src) s.textContent = old.textContent;
					oldMain.appendChild(s);
				});
			})
			.catch(function () { window.location.href = url; });
	}
	function installAjaxNavigation() {
		if (!CFG.ajaxNav) return;
		var home = window.location.origin + "/";
		document.addEventListener("click", function (e) {
			if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
			var a = e.target.closest ? e.target.closest("a[href]") : null;
			if (!a) return;
			var href = a.getAttribute("href");
			if (!href || a.target === "_blank" || a.hasAttribute("download") ||
				href.indexOf("mailto:") === 0 || href.indexOf("tel:") === 0 ||
				href.indexOf(home) !== 0) return;
			if (href.charAt(0) === "#") {
				if (href.length > 1 && document.querySelector(href)) return;
				e.preventDefault();
				navigateTo(home.slice(0, -1) + href, true);
				return;
			}
			e.preventDefault();
			navigateTo(href, true);
		});
		window.addEventListener("popstate", function () {
			navigateTo(window.location.href, false);
		});
	}

	/* ---------- Init ---------- */
	function init() {
		if (init._done) return;
		var audioEl = $("freg-audio");
		if (!audioEl || !$("freg-bar") || !current) {
			if ((init._tries = (init._tries || 0) + 1) <= 40) setTimeout(init, 100);
			return;
		}
		audio = audioEl;
		var savedStation = read("station", null);
		if (savedStation && findStation(savedStation)) current = findStation(savedStation);
		audio.volume = read("volume", 80) / 100;
		$("freg-vol").value = String(Math.round(audio.volume * 100));
		init._done = true;

		applyStationStyle();
		buildStations();
		updateBanner();
		fetchNowPlaying();
		setTimeout(tick, Math.max(5, CFG.refresh || 10) * 1000);
		fetchPlaylist();
		setInterval(fetchPlaylist, 30000);

		$("freg-play").addEventListener("click", togglePlay);
		$("freg-vol").addEventListener("input", function () {
			audio.volume = this.value / 100;
			store("volume", this.value);
		});
		$("freg-history").addEventListener("click", function () { histOpen ? closeHistory() : openHistory(); });
		$("freg-hist-close").addEventListener("click", closeHistory);
		$("freg-hist-search").addEventListener("input", renderHistory);
		if ($("freg-cast")) $("freg-cast").addEventListener("click", onCastButton);

		if (window.cast && window.chrome && window.chrome.cast) initCast();

		installAjaxNavigation();

		document.addEventListener("freg:play", function (e) {
			var slug = e.detail && e.detail.slug;
			var s = slug ? findStation(slug) : null;
			if (s && s.slug !== current.slug) switchStation(s.slug);
			if (!playing) togglePlay();
		});

		if ("mediaSession" in navigator) {
			navigator.mediaSession.metadata = new MediaMetadata({ title: current.name, artist: "Flash FM" });
		}
	}

	if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
	else init();
})();


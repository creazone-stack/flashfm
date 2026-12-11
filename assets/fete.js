(function () {
	var canvas = document.getElementById('fe-neige');
	if (!canvas || !canvas.getContext) { return; }
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
	var ctx = canvas.getContext('2d');
	var flakes = [];
	var W = 0, H = 0, running = true;

	function resize() {
		W = canvas.width = window.innerWidth;
		H = canvas.height = window.innerHeight;
	}
	function makeFlake(fromTop) {
		return {
			x: Math.random() * W,
			y: fromTop ? -10 : Math.random() * H,
			r: 1 + Math.random() * 2.6,
			s: 0.4 + Math.random() * 1.2,
			d: Math.random() * Math.PI * 2,
			o: 0.35 + Math.random() * 0.5
		};
	}
	function seed() {
		resize();
		var n = Math.min(120, Math.max(40, Math.floor(W / 12)));
		for (var i = 0; i < n; i++) { flakes.push(makeFlake(false)); }
	}
	function tick() {
		if (!running) { return; }
		ctx.clearRect(0, 0, W, H);
		ctx.fillStyle = '#ffffff';
		for (var i = 0; i < flakes.length; i++) {
			var f = flakes[i];
			f.y += f.s;
			f.d += 0.012;
			f.x += Math.sin(f.d) * 0.6;
			if (f.y > H + 6) { flakes[i] = makeFlake(true); continue; }
			if (f.x > W + 6) { f.x = -6; } else if (f.x < -6) { f.x = W + 6; }
			ctx.globalAlpha = f.o;
			ctx.beginPath();
			ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
			ctx.fill();
		}
		ctx.globalAlpha = 1;
		requestAnimationFrame(tick);
	}

	window.addEventListener('resize', resize);
	document.addEventListener('visibilitychange', function () {
		if (document.hidden) {
			running = false;
		} else if (!running) {
			running = true;
			tick();
		}
	});
	seed();
	tick();
})();

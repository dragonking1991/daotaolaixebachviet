/* Theme theo mùa (Noel / Tết): hạt rơi, pháo hoa, dây đèn, lời chúc.
   JS thuần, không phụ thuộc jQuery. Mọi lớp phủ đều không chặn thao tác. */
(function(){
	'use strict';
	var cfg = window.SEASON_THEME || {};
	var theme = cfg.theme;
	if(theme !== 'noel' && theme !== 'tet') return;
	var isAdmin = cfg.context === 'admin';
	var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	var store = (function(){ try { var s = window.sessionStorage; s.setItem('_st', '1'); s.removeItem('_st'); return s; } catch(e) { return null; } })();
	function seen(key){ return store ? store.getItem('season_' + theme + '_' + key) === '1' : false; }
	function mark(key){ if(store) store.setItem('season_' + theme + '_' + key, '1'); }
	function rand(a, b){ return a + Math.random() * (b - a); }
	function pick(arr){ return arr[Math.floor(Math.random() * arr.length)]; }
	function h(tag, cls, html){ var e = document.createElement(tag); if(cls) e.className = cls; if(html != null) e.innerHTML = html; return e; }
	function lucide(paths){ return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + '</svg>'; }
	function flowerSvg(cx, cy, r, petal, core){
		var s = '';
		for(var i = 0; i < 5; i++){
			var a = (i * 72 - 90) * Math.PI / 180;
			s += '<circle cx="' + (cx + Math.cos(a) * r * .62).toFixed(2) + '" cy="' + (cy + Math.sin(a) * r * .62).toFixed(2) + '" r="' + (r * .5).toFixed(2) + '" fill="' + petal + '"/>';
		}
		return s + '<circle cx="' + cx + '" cy="' + cy + '" r="' + (r * .3).toFixed(2) + '" fill="' + core + '"/>';
	}

	var uid = 0;
	var ART = {
		hat: '<svg viewBox="0 0 64 56" aria-hidden="true"><path d="M6 44C9 24 22 9 41 9c10 0 15 8 16 19l-7 2c-1-7-5-11-11-10-10 1-17 11-20 24z" fill="#d32f2f"/><path d="M41 9c10 0 15 8 16 19l-4 1c-1-8-5-13-12-14z" fill="#b71c1c"/><rect x="2" y="40" width="36" height="12" rx="6" fill="#fff"/><rect x="2" y="40" width="36" height="12" rx="6" fill="none" stroke="#e3e3e3"/><circle cx="54" cy="31" r="6.5" fill="#fff"/></svg>',
		sprig: '<svg viewBox="0 0 64 64" aria-hidden="true"><path d="M4 62C18 48 30 34 58 6M26 40c-6-2-10-6-12-12M40 24c4-6 10-8 16-8" fill="none" stroke="#6d4c41" stroke-width="2.6" stroke-linecap="round"/>' +
			flowerSvg(22, 44, 9, '#ffc107', '#e65100') + flowerSvg(40, 26, 10, '#ffca28', '#e65100') + flowerSvg(54, 12, 7, '#ffd54f', '#e65100') + flowerSvg(14, 26, 6, '#ffca28', '#e65100') + '</svg>',
		gift: '<svg viewBox="0 0 64 64" aria-hidden="true"><rect x="9" y="28" width="46" height="30" rx="4" fill="#d32f2f"/><rect x="5" y="19" width="54" height="12" rx="3" fill="#e53935"/><rect x="28" y="19" width="8" height="39" fill="#ffd54f"/><path d="M32 19c-4-9-15-12-17-6s9 7 17 6zm0 0c4-9 15-12 17-6s-9 7-17 6z" fill="none" stroke="#ffd54f" stroke-width="4" stroke-linejoin="round"/><rect x="9" y="31" width="46" height="4" fill="#000" opacity=".12"/></svg>',
		envelope: '<svg viewBox="0 0 64 64" aria-hidden="true"><rect x="12" y="4" width="40" height="56" rx="6" fill="#d50000"/><path d="M12 10c0-3 3-6 6-6h28c3 0 6 3 6 6v6L32 28 12 16z" fill="#b71c1c"/><circle cx="32" cy="36" r="10" fill="#ffca28"/><circle cx="32" cy="36" r="6.5" fill="none" stroke="#e65100" stroke-width="1.6"/><rect x="29.5" y="33.5" width="5" height="5" fill="#e65100"/><path d="M18 52h28" stroke="#ffca28" stroke-width="2" stroke-linecap="round" opacity=".7"/></svg>',
		lantern: function(){
			var id = 'sgl' + (++uid);
			return '<svg width="54" height="84" viewBox="0 0 60 92" aria-hidden="true"><defs><radialGradient id="' + id + '" cx="40%" cy="35%" r="70%"><stop offset="0" stop-color="#ff6b5e"/><stop offset=".6" stop-color="#d50000"/><stop offset="1" stop-color="#8e0000"/></radialGradient></defs>' +
				'<rect x="19" y="0" width="22" height="9" rx="2" fill="#ffca28"/><ellipse cx="30" cy="40" rx="27" ry="30" fill="url(#' + id + ')"/>' +
				'<ellipse cx="30" cy="40" rx="14" ry="30" fill="none" stroke="#ffca28" stroke-width="1.4" opacity=".75"/><path d="M30 10v60" stroke="#ffca28" stroke-width="1.4" opacity=".75"/>' +
				'<rect x="6" y="37" width="48" height="6" fill="#ffca28" opacity=".9"/><rect x="19" y="68" width="22" height="7" rx="2" fill="#ffca28"/>' +
				'<path d="M24 75v15M28 75v17M32 75v17M36 75v15" stroke="#ffb300" stroke-width="2" stroke-linecap="round"/></svg>';
		},
		bauble: function(c1, c2){
			var id = 'sgb' + (++uid);
			return '<svg width="46" height="56" viewBox="0 0 50 60" aria-hidden="true"><defs><radialGradient id="' + id + '" cx="35%" cy="35%" r="75%"><stop offset="0" stop-color="' + c1 + '"/><stop offset="1" stop-color="' + c2 + '"/></radialGradient></defs>' +
				'<rect x="19" y="3" width="12" height="9" rx="2" fill="#ffd54f"/><circle cx="25" cy="36" r="22" fill="url(#' + id + ')"/>' +
				'<path d="M4 34c7 5 14 5 21 0s14-5 21 0" fill="none" stroke="#ffd54f" stroke-width="2.4"/><ellipse cx="17" cy="27" rx="6" ry="4" fill="#fff" opacity=".4" transform="rotate(-30 17 27)"/></svg>';
		},
		x: lucide('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'),
		giftIcon: lucide('<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>'),
		sparkles: lucide('<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>')
	};

	var TEXT = theme === 'noel' ? {
		title: 'Giáng sinh an lành!',
		sub: isAdmin ? 'Chúc cả nhà một mùa Noel làm việc thật vui và nhẹ nhàng.' : 'Bách Việt chúc bạn mùa Noel ấm áp và vững tay lái.',
		cta: 'Mở quà', again: 'Mở thêm quà', mascot: 'Mở quà Noel',
		wishes: [
			'Chúc bạn thi sát hạch một lần là đậu, cầm bằng đón Noel!',
			'Mỗi cung đường đều bình an như đêm Giáng sinh.',
			'Ông già Noel gửi bạn tay lái vững và thật nhiều tự tin.',
			'Chúc bạn một mùa lễ hội ấm áp bên gia đình.',
			'Năm mới sắp đến — sẵn sàng chinh phục mọi cung đường!'
		]
	} : {
		title: 'Chúc Mừng Năm Mới!',
		sub: isAdmin ? 'Chúc cả nhà năm mới vạn sự như ý, công việc hanh thông!' : 'Bách Việt kính chúc Quý học viên năm mới an khang, thịnh vượng.',
		cta: 'Nhận lì xì', again: 'Lì xì thêm', mascot: 'Nhận lì xì đầu năm',
		wishes: [
			'Lộc đầu năm: thi đâu đậu đó, bằng lái về tay!',
			'Vạn dặm bình an, thượng lộ thuận buồm xuôi gió.',
			'An khang thịnh vượng, tấn tài tấn lộc.',
			'Tay lái vững vàng, cả năm thuận lợi hanh thông.',
			'Năm mới sức khỏe dồi dào, tiền vô như nước.',
			'Xuân sang phơi phới, mọi cung đường đều rộng mở.'
		]
	};

	/* ================= Canvas hiệu ứng ================= */
	function makeSprite(size, draw){
		var c = document.createElement('canvas');
		c.width = c.height = size;
		var g = c.getContext('2d');
		if(g) draw(g, size);
		return c;
	}
	function drawFlower(g, s, petal, core){
		var r = s * .5, cx = r, cy = r;
		g.fillStyle = petal;
		for(var i = 0; i < 5; i++){
			var a = (i * 72 - 90) * Math.PI / 180;
			g.beginPath(); g.arc(cx + Math.cos(a) * r * .5, cy + Math.sin(a) * r * .5, r * .42, 0, Math.PI * 2); g.fill();
		}
		g.fillStyle = core; g.beginPath(); g.arc(cx, cy, r * .22, 0, Math.PI * 2); g.fill();
	}
	function buildSprites(){
		if(theme === 'noel'){
			return {
				ambient: [
					makeSprite(32, function(g, s){ var gr = g.createRadialGradient(s/2, s/2, 0, s/2, s/2, s/2); gr.addColorStop(0, 'rgba(255,255,255,1)'); gr.addColorStop(.42, 'rgba(255,255,255,.95)'); gr.addColorStop(.62, 'rgba(150,185,235,.75)'); gr.addColorStop(1, 'rgba(150,185,235,0)'); g.fillStyle = gr; g.fillRect(0, 0, s, s); }),
					makeSprite(48, function(g, s){
						g.translate(s/2, s/2); g.strokeStyle = '#fff'; g.lineWidth = 2.6; g.lineCap = 'round'; g.shadowColor = 'rgba(70,120,210,.95)'; g.shadowBlur = 3;
						for(var i = 0; i < 6; i++){ g.rotate(Math.PI / 3); g.beginPath(); g.moveTo(0, 0); g.lineTo(0, -s*.4); g.moveTo(0, -s*.24); g.lineTo(-s*.09, -s*.33); g.moveTo(0, -s*.24); g.lineTo(s*.09, -s*.33); g.stroke(); }
					})
				],
				burstColors: ['#ffffff', '#ff5252', '#ffd54f', '#69f0ae', '#82b1ff']
			};
		}
		return {
			ambient: [
				makeSprite(48, function(g, s){ drawFlower(g, s, '#ffc107', '#e65100'); }),
				makeSprite(48, function(g, s){ drawFlower(g, s, '#ffd54f', '#ef6c00'); }),
				makeSprite(48, function(g, s){ drawFlower(g, s, '#f8bbd0', '#d81b60'); }),
				makeSprite(32, function(g, s){ g.fillStyle = '#f48fb1'; g.beginPath(); g.ellipse(s/2, s/2, s*.22, s*.42, .4, 0, Math.PI*2); g.fill(); }),
				makeSprite(32, function(g, s){ g.fillStyle = '#ffca28'; g.beginPath(); g.ellipse(s/2, s/2, s*.22, s*.42, -.4, 0, Math.PI*2); g.fill(); })
			],
			burstColors: ['#ffd54f', '#ff1744', '#ffca28', '#ff80ab', '#ffffff']
		};
	}

	function FX(){
		var c = h('canvas', 'season-fx');
		c.setAttribute('aria-hidden', 'true');
		var ctx = c.getContext && c.getContext('2d');
		if(!ctx) return null;
		document.body.appendChild(c);
		var sprites = buildSprites();
		var W = 0, H = 0, flakes = [], parts = [], rockets = [], comets = [];
		var raf = 0, last = 0, t = 0, wind = 0, windTarget = 0, windAt = 0, pointerWind = 0, fadeIn = 0;

		function resize(){
			var dpr = Math.min(window.devicePixelRatio || 1, 2);
			W = window.innerWidth; H = window.innerHeight;
			c.width = Math.round(W * dpr); c.height = Math.round(H * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var want = Math.round(W * H / (isAdmin ? 26000 : 17000));
			want = Math.max(14, Math.min(want, W < 768 ? 26 : (isAdmin ? 50 : 80)));
			while(flakes.length < want) flakes.push(seed({}, true));
			if(flakes.length > want) flakes.length = want;
		}
		function seed(p, anywhere){
			var depth = Math.random();
			p.depth = depth;
			p.x = rand(-20, W + 20);
			p.y = anywhere ? rand(-H, H) : rand(-60, -10);
			p.rot = rand(0, Math.PI * 2);
			p.ph = rand(0, Math.PI * 2);
			if(theme === 'noel'){
				p.star = Math.random() < .16;
				p.size = p.star ? rand(12, 20) : rand(5, 11) * (.7 + depth * .6);
				p.vy = rand(18, 34) + depth * 42;
				p.amp = rand(8, 26); p.f = rand(.4, 1.1); p.vr = p.star ? rand(-.6, .6) : 0;
				p.alpha = rand(.55, .95);
				p.sprite = sprites.ambient[p.star ? 1 : 0];
			} else {
				p.sprite = pick(sprites.ambient);
				p.size = rand(9, 17) * (.7 + depth * .5);
				p.vy = rand(22, 40) + depth * 26;
				p.amp = rand(18, 46); p.f = rand(.5, 1.2); p.vr = rand(-1.6, 1.6);
				p.alpha = rand(.75, 1);
			}
			return p;
		}
		function burst(x, y, n, power){
			power = power || 1;
			for(var i = 0; i < n; i++){
				var a = rand(0, Math.PI * 2), sp = rand(80, 260) * power;
				var useSprite = Math.random() < .55;
				parts.push({
					x: x, y: y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp - 120 * power, g: 420,
					life: 0, max: rand(.8, 1.5), size: useSprite ? rand(8, 15) : rand(5, 9), rot: rand(0, 6.28), vr: rand(-8, 8),
					sprite: useSprite ? pick(sprites.ambient) : null, color: pick(sprites.burstColors)
				});
			}
			if(parts.length > 420) parts.splice(0, parts.length - 420);
			start();
		}
		function rocket(x, ty, delay){
			rockets.push({ x: x, y: H + 10, vy: -rand(560, 720), ty: ty, wait: delay || 0, color: pick(['#ffd54f', '#ff5252', '#ff80ab', '#ffffff', '#ffca28']) });
			start();
		}
		function explode(r){
			var n = 70;
			for(var i = 0; i < n; i++){
				var a = (i / n) * Math.PI * 2 + rand(-.05, .05), sp = rand(120, 280);
				parts.push({ x: r.x, y: r.y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, g: 150, drag: .985, life: 0, max: rand(1.1, 1.8), size: rand(2, 3.2), spark: true, color: Math.random() < .25 ? '#ffffff' : r.color });
			}
		}
		function comet(){
			comets.push({ x: -40, y: rand(H * .08, H * .22), vx: rand(560, 720), vy: rand(60, 120), life: 0, max: 2.6 });
			start();
		}
		function frame(now){
			raf = 0;
			var dt = Math.min(.05, last ? (now - last) / 1000 : .016);
			last = now; t += dt;
			fadeIn = Math.min(1, fadeIn + dt / 1.6);
			if(t > windAt){ windTarget = rand(-22, 22); windAt = t + rand(5, 9); }
			wind += ((windTarget + pointerWind) - wind) * Math.min(1, dt * .6);
			ctx.clearRect(0, 0, W, H);

			for(var i = 0; i < flakes.length; i++){
				var p = flakes[i];
				p.y += p.vy * dt;
				p.x += (wind * (.4 + p.depth) + Math.cos(t * p.f + p.ph) * p.amp * p.f) * dt;
				p.rot += p.vr * dt;
				if(p.y > H + 30){ seed(p, false); }
				if(p.x > W + 30) p.x = -20; else if(p.x < -30) p.x = W + 20;
				ctx.globalAlpha = p.alpha * fadeIn;
				var s = p.size;
				if(p.vr){ ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.rot); ctx.drawImage(p.sprite, -s/2, -s/2, s, s); ctx.restore(); }
				else ctx.drawImage(p.sprite, p.x - s/2, p.y - s/2, s, s);
			}

			ctx.globalCompositeOperation = 'lighter';
			for(i = rockets.length - 1; i >= 0; i--){
				var r = rockets[i];
				if(r.wait > 0){ r.wait -= dt; continue; }
				r.y += r.vy * dt; r.vy *= .992;
				ctx.globalAlpha = 1; ctx.fillStyle = r.color;
				ctx.beginPath(); ctx.arc(r.x, r.y, 2.6, 0, 6.283); ctx.fill();
				ctx.globalAlpha = .35; ctx.fillRect(r.x - 1, r.y, 2, 26);
				if(r.y <= r.ty){ explode(r); rockets.splice(i, 1); }
			}
			for(i = comets.length - 1; i >= 0; i--){
				var cm = comets[i];
				cm.life += dt; cm.x += cm.vx * dt; cm.y += cm.vy * dt;
				var grd = ctx.createLinearGradient(cm.x, cm.y, cm.x - 140, cm.y - 22);
				grd.addColorStop(0, 'rgba(255,255,255,.95)'); grd.addColorStop(1, 'rgba(255,255,255,0)');
				ctx.globalAlpha = 1; ctx.strokeStyle = grd; ctx.lineWidth = 2.4; ctx.lineCap = 'round';
				ctx.beginPath(); ctx.moveTo(cm.x, cm.y); ctx.lineTo(cm.x - 140, cm.y - 22); ctx.stroke();
				ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(cm.x, cm.y, 2.8, 0, 6.283); ctx.fill();
				if(Math.random() < .5) parts.push({ x: cm.x, y: cm.y, vx: rand(-30, 30), vy: rand(10, 60), g: 60, life: 0, max: rand(.4, .9), size: rand(1.2, 2.4), spark: true, color: '#fff7c2' });
				if(cm.life > cm.max || cm.x > W + 160) comets.splice(i, 1);
			}
			for(i = parts.length - 1; i >= 0; i--){
				var q = parts[i];
				q.life += dt;
				if(q.life >= q.max){ parts.splice(i, 1); continue; }
				if(q.drag){ q.vx *= q.drag; q.vy *= q.drag; }
				q.vy += q.g * dt; q.x += q.vx * dt; q.y += q.vy * dt;
				var k = 1 - q.life / q.max;
				ctx.globalAlpha = Math.max(0, k);
				if(q.spark){
					ctx.fillStyle = q.color; ctx.beginPath(); ctx.arc(q.x, q.y, q.size * (.5 + k * .5), 0, 6.283); ctx.fill();
				} else {
					q.rot += q.vr * dt;
					ctx.save(); ctx.globalCompositeOperation = 'source-over'; ctx.translate(q.x, q.y); ctx.rotate(q.rot);
					if(q.sprite) ctx.drawImage(q.sprite, -q.size/2, -q.size/2, q.size, q.size);
					else { ctx.fillStyle = q.color; ctx.fillRect(-q.size/2, -q.size/4, q.size, q.size/2); }
					ctx.restore();
				}
			}
			ctx.globalCompositeOperation = 'source-over';
			ctx.globalAlpha = 1;
			if(!document.hidden && (flakes.length || parts.length || rockets.length || comets.length)) raf = requestAnimationFrame(frame);
		}
		function start(){ if(!raf && !document.hidden){ last = 0; raf = requestAnimationFrame(frame); } }
		function stop(){ if(raf){ cancelAnimationFrame(raf); raf = 0; } }

		var rt = 0;
		window.addEventListener('resize', function(){ clearTimeout(rt); rt = setTimeout(resize, 150); }, { passive: true });
		document.addEventListener('visibilitychange', function(){ if(document.hidden) stop(); else start(); });
		window.addEventListener('pointermove', function(e){ pointerWind = ((e.clientX / Math.max(1, W)) - .5) * 26; }, { passive: true });
		resize();
		start();
		return { burst: burst, rocket: rocket, comet: comet, size: function(){ return { w: W, h: H }; } };
	}

	/* ================= Trang trí DOM ================= */
	function garland(host){
		if(!host || host.querySelector(':scope > .season-garland')) return;
		if(window.getComputedStyle(host).position === 'static') host.classList.add('season-garland-host');
		var g = h('div', 'season-garland');
		g.setAttribute('aria-hidden', 'true');
		var w = Math.max(320, window.innerWidth);
		var swags = Math.max(3, Math.round(w / 260));
		var seg = 1000 / swags, d = 'M0 2';
		for(var s = 0; s < swags; s++) d += ' Q' + (seg * s + seg / 2).toFixed(1) + ' 30 ' + (seg * (s + 1)).toFixed(1) + ' 2';
		g.innerHTML = '<svg class="sg-wire" viewBox="0 0 1000 22" preserveAspectRatio="none"><path d="' + d + '" vector-effect="non-scaling-stroke"/></svg>';
		var per = theme === 'noel' ? 5 : 4;
		var colors = ['#ff3b30', '#ffd60a', '#34c759', '#0a84ff', '#ff9f0a', '#bf5af2'];
		var idx = 0;
		for(s = 0; s < swags; s++){
			for(var j = 1; j <= per; j++){
				var u = j / (per + 1);
				var x = (s + u) / swags * 100;
				var y = 2 + 56 * u * (1 - u);
				var item;
				if(theme === 'noel'){
					item = h('span', 'sg-item sg-bulb');
					item.style.setProperty('--c', colors[idx % colors.length]);
					item.style.setProperty('--d', (-(idx * .37) % 2.4).toFixed(2) + 's');
					y += 1;
				} else if(idx % 2 === 0){
					item = h('span', 'sg-item sg-lantern', '<i></i><b></b>');
					item.style.setProperty('--d', (-(idx * .45) % 3.2).toFixed(2) + 's');
				} else {
					var pink = idx % 4 === 1;
					item = h('span', 'sg-item sg-blossom', '<svg viewBox="0 0 24 24">' + flowerSvg(12, 12, 11, pink ? '#f8bbd0' : '#ffc107', pink ? '#d81b60' : '#e65100') + '</svg>');
					item.style.setProperty('--d', (-(idx * .9) % 9).toFixed(2) + 's');
				}
				item.style.left = x.toFixed(3) + '%';
				item.style.top = y.toFixed(1) + 'px';
				g.appendChild(item);
				idx++;
			}
		}
		host.appendChild(g);
	}
	function accessorize(img){
		if(!img || !img.parentNode || img.parentNode.classList.contains('season-acc-host')) return;
		var wrap = h('span', 'season-acc-host');
		img.parentNode.insertBefore(wrap, img);
		wrap.appendChild(img);
		var acc = h('span', 'season-acc', theme === 'noel' ? ART.hat : ART.sprig);
		acc.setAttribute('aria-hidden', 'true');
		wrap.appendChild(acc);
	}
	function hangers(){
		[['is-left', 60], ['is-right', 96]].forEach(function(cfgH, i){
			var el = h('div', 'season-hanger ' + cfgH[0]);
			el.setAttribute('aria-hidden', 'true');
			var art = theme === 'tet' ? ART.lantern() : (i ? ART.bauble('#81c784', '#1b5e20') : ART.bauble('#ff6f60', '#b71c1c'));
			el.innerHTML = '<span class="sh-string" style="height:' + cfgH[1] + 'px"></span>' + art;
			document.body.appendChild(el);
		});
	}

	/* ================= Lời chúc ================= */
	var greet = null, hideTimer = 0, lastWish = -1;
	function buildGreet(){
		greet = h('div', 'season-greet');
		greet.setAttribute('role', 'status');
		greet.setAttribute('aria-live', 'polite');
		greet.innerHTML =
			'<div class="season-greet-art">' + (theme === 'noel' ? ART.gift : ART.envelope) + '</div>' +
			'<div class="season-greet-text"><p class="season-greet-title"></p><p class="season-greet-sub"></p><p class="season-greet-wish" hidden></p>' +
			'<button type="button" class="season-greet-btn">' + (theme === 'noel' ? ART.giftIcon : ART.sparkles) + '<span></span></button></div>' +
			'<button type="button" class="season-greet-close" aria-label="Đóng lời chúc">' + ART.x + '</button>';
		greet.querySelector('.season-greet-title').textContent = TEXT.title;
		greet.querySelector('.season-greet-sub').textContent = TEXT.sub;
		greet.querySelector('.season-greet-btn span').textContent = TEXT.cta;
		greet.querySelector('.season-greet-btn').addEventListener('click', function(){ reveal(this); });
		greet.querySelector('.season-greet-close').addEventListener('click', hideGreet);
		greet.addEventListener('mouseenter', function(){ clearTimeout(hideTimer); });
		greet.addEventListener('mouseleave', function(){ armHide(6000); });
		document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && greet.classList.contains('is-in')) hideGreet(); });
		document.body.appendChild(greet);
	}
	function armHide(ms){ clearTimeout(hideTimer); hideTimer = setTimeout(hideGreet, ms); }
	function showGreet(){
		if(!greet) buildGreet();
		greet.classList.add('is-in');
		armHide(11000);
	}
	function hideGreet(){ clearTimeout(hideTimer); if(greet) greet.classList.remove('is-in'); }
	function reveal(btn){
		var wishEl = greet.querySelector('.season-greet-wish');
		var i;
		do { i = Math.floor(Math.random() * TEXT.wishes.length); } while(TEXT.wishes.length > 1 && i === lastWish);
		lastWish = i;
		wishEl.hidden = true;
		void wishEl.offsetWidth;
		wishEl.textContent = '“' + TEXT.wishes[i] + '”';
		wishEl.hidden = false;
		greet.querySelector('.season-greet-btn span').textContent = TEXT.again;
		armHide(12000);
		if(fx && btn){
			var r = btn.getBoundingClientRect();
			fx.burst(r.left + r.width / 2, r.top + r.height / 2, 46, 1.1);
			if(theme === 'tet'){ var sz = fx.size(); fx.rocket(rand(sz.w * .2, sz.w * .8), rand(sz.h * .18, sz.h * .35), 0); }
		}
	}
	function mascot(){
		var b = h('button', 'season-mascot', (theme === 'noel' ? ART.gift : ART.envelope) + '<span class="season-tip"></span>');
		b.type = 'button';
		b.setAttribute('aria-label', TEXT.mascot);
		b.querySelector('.season-tip').textContent = TEXT.mascot;
		b.addEventListener('click', function(){
			showGreet();
			reveal(b);
		});
		document.body.appendChild(b);
		function place(){
			var top = Infinity;
			Array.prototype.forEach.call(document.querySelectorAll('.btn-frame'), function(f){
				var r = f.getBoundingClientRect();
				if(r.width && r.top < top) top = r.top;
			});
			if(top === Infinity) return;
			b.classList.add('is-right');
			b.style.bottom = Math.round(window.innerHeight - top + 18) + 'px';
		}
		place();
		window.addEventListener('resize', place, { passive: true });
	}

	/* ================= Khởi tạo ================= */
	var fx = null;
	function init(){
		document.documentElement.setAttribute('data-season', theme);
		if(!reduce) fx = FX();
		window.SeasonFX = fx;

		if(isAdmin){
			garland(document.querySelector('.main-header'));
			accessorize(document.querySelector('.brand-link .brand-image'));
			if(document.body.classList.contains('login-page')) hangers();
		} else {
			garland(document.querySelector('.wap_header'));
			garland(document.querySelector('.menu_mobi'));
			Array.prototype.forEach.call(document.querySelectorAll('.header .logo img, .menu_mobi .logo img'), accessorize);
			hangers();
			mascot();
		}

		var lastW = window.innerWidth, gt = 0;
		window.addEventListener('resize', function(){
			clearTimeout(gt);
			gt = setTimeout(function(){
				if(Math.abs(window.innerWidth - lastW) < 40) return;
				lastW = window.innerWidth;
				Array.prototype.forEach.call(document.querySelectorAll('.season-garland'), function(g){
					var host = g.parentNode; host.removeChild(g); garland(host);
				});
			}, 250);
		}, { passive: true });

		if(fx){
			var lastClick = 0;
			document.addEventListener('pointerdown', function(e){
				if(e.button !== 0 || !e.isPrimary) return;
				var tg = e.target;
				if(tg && tg.closest && tg.closest('input,textarea,select,[contenteditable="true"],.season-greet,.season-mascot')) return;
				var now = Date.now();
				if(now - lastClick < 140) return;
				lastClick = now;
				fx.burst(e.clientX, e.clientY, isAdmin ? 6 : 10, .55);
			}, { passive: true });

			if(!seen('intro')){
				mark('intro');
				var sz = fx.size();
				if(theme === 'tet'){
					for(var i = 0; i < 4; i++) fx.rocket(sz.w * (.18 + i * .21) + rand(-30, 30), rand(sz.h * .14, sz.h * .34), .5 + i * .45);
				} else {
					setTimeout(fx.comet, 900);
				}
			}
		}
		if(!seen('greet')){
			mark('greet');
			setTimeout(showGreet, isAdmin ? 900 : 1400);
		}
	}
	if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();

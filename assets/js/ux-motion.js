/* Hiện dần khi cuộn + thanh tiến trình chuyển trang cho trang ngoài. */
(function(){
	'use strict';
	var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

	function reveal(){
		if(reduce || !('IntersectionObserver' in window)) return;
		var sel = '.title-main,.title-intro,.title_gt,.gioithieu,.videohome-intro,.item_cn,.news_left,.news_right,.item_news2,.wap_daotao .item_dt,.footer > *,.wap_lienhe > *,.main_content .content-main,.main_content .grid-page > *';
		// Slick nhân bản slide sau khi script này chạy; bản sao không được observe sẽ kẹt ở opacity 0.
		var skip = '.slick-slider,.slider_slick,.slick321,.slick4321,.slick4322,.doitac,.news_right,.camnhan2,.album_pro,.album_pro2,.fotorama,.modal,.menu,.wap_header,.menu_mobi,.season-greet';
		var vh = window.innerHeight;
		var nodes = Array.prototype.filter.call(document.querySelectorAll(sel), function(el){
			if(el.closest(skip)) return false;
			var r = el.getBoundingClientRect();
			return r.top > vh * .92;
		});
		if(!nodes.length) return;
		var groups = new Map();
		nodes.forEach(function(el){
			var p = el.parentNode, i = groups.get(p) || 0;
			groups.set(p, i + 1);
			el.style.setProperty('--ux-delay', Math.min(i, 6) * 0.08 + 's');
			el.classList.add('ux-reveal');
		});
		var io = new IntersectionObserver(function(entries){
			entries.forEach(function(en){
				if(!en.isIntersecting) return;
				var el = en.target;
				io.unobserve(el);
				el.classList.add('ux-in');
				var done = function(e){
					if(e && e.target !== el) return;
					el.classList.remove('ux-reveal', 'ux-in');
					el.style.removeProperty('--ux-delay');
					el.removeEventListener('transitionend', done);
				};
				el.addEventListener('transitionend', done);
				setTimeout(done, 1600);
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
		nodes.forEach(function(el){ io.observe(el); });
	}

	function progress(){
		var bar = document.createElement('div');
		bar.className = 'ux-progress';
		bar.setAttribute('aria-hidden', 'true');
		document.body.appendChild(bar);
		var timer = 0;
		function off(){ clearTimeout(timer); bar.classList.remove('is-on'); setTimeout(function(){ if(!bar.classList.contains('is-on')) bar.style.width = ''; }, 300); }
		document.addEventListener('click', function(e){
			if(e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
			var a = e.target.closest && e.target.closest('a[href]');
			if(!a || a.target && a.target !== '_self' || a.hasAttribute('download') || a.hasAttribute('data-fancybox')) return;
			var href = a.getAttribute('href');
			if(!href || href.charAt(0) === '#' || /^(javascript|mailto|tel|sms|zalo):/i.test(href)) return;
			var url;
			try { url = new URL(a.href, location.href); } catch(err) { return; }
			if(url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
			bar.classList.add('is-on');
			clearTimeout(timer);
			timer = setTimeout(off, 8000);
		});
		window.addEventListener('pageshow', off);
	}

	function init(){ reveal(); progress(); }
	if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();

/* Admin: card trồi dần khi vào trang + thanh tiến trình khi chuyển trang. */
(function(){
	'use strict';
	var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

	function enter(){
		if(reduce) return;
		var nodes = document.querySelectorAll('.content-wrapper > .content-header, .content-wrapper > section > .container-fluid > .card, .content-wrapper > section > .container-fluid > form > .card, .content-wrapper > section > .container-fluid > .row > [class*="col"], .content-wrapper > .content > .container-fluid > .card, .content-wrapper > .content > .container-fluid > form > .card, .content-wrapper > .content > .container-fluid > .row > [class*="col"], .login-box');
		var vh = window.innerHeight, n = 0;
		Array.prototype.forEach.call(nodes, function(el){
			if(n >= 12 || el.getBoundingClientRect().top > vh) return;
			el.style.setProperty('--am-i', n++);
			el.classList.add('am-enter');
			el.addEventListener('animationend', function done(e){
				if(e.target !== el) return;
				el.classList.remove('am-enter');
				el.style.removeProperty('--am-i');
				el.removeEventListener('animationend', done);
			});
		});
	}

	function progress(){
		var bar = document.createElement('div');
		bar.className = 'am-progress';
		bar.setAttribute('aria-hidden', 'true');
		document.body.appendChild(bar);
		var timer = 0;
		function on(){ bar.classList.add('is-on'); clearTimeout(timer); timer = setTimeout(off, 6000); }
		function off(){ clearTimeout(timer); bar.classList.remove('is-on'); }
		var noNav = /(export|excel|xuat|download|in_|print|pdf)/i;
		document.addEventListener('click', function(e){
			if(e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
			var a = e.target.closest && e.target.closest('a[href]');
			if(!a || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-toggle') || a.hasAttribute('data-widget')) return;
			var href = a.getAttribute('href');
			if(!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href) || noNav.test(href)) return;
			var url;
			try { url = new URL(a.href, location.href); } catch(err) { return; }
			if(url.origin !== location.origin) return;
			setTimeout(function(){ if(!e.defaultPrevented) on(); }, 0);
		});
		document.addEventListener('submit', function(e){
			var f = e.target;
			if(!f || (f.target && f.target !== '_self') || noNav.test(f.getAttribute('action') || '')) return;
			setTimeout(function(){ if(!e.defaultPrevented) on(); }, 0);
		});
		window.addEventListener('pageshow', off);
	}

	function init(){ enter(); progress(); }
	if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();

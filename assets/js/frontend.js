/* Digital Malayali Header & Footer — front-end (vanilla JS, no jQuery) */
(function () {
	'use strict';

	var d = document;
	var html = d.documentElement;
	var cfg = window.dmhfCfg || {};
	var bp = parseInt(cfg.bp || 1024, 10);
	var mqMobile = window.matchMedia('(max-width:' + bp + 'px)');
	var mqFooter = window.matchMedia('(max-width:640px)');
	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
	function setAll(sel, attr, val) { $$(sel).forEach(function (el) { el.setAttribute(attr, val); }); }

	function init() {
		/* ---- Fallback for themes without wp_body_open(): move header to top ---- */
		var fb = d.getElementById('dmhf-fallback');
		if (fb) {
			var ref = d.body.firstChild;
			Array.prototype.slice.call(fb.childNodes).forEach(function (n) { d.body.insertBefore(n, ref); });
			fb.parentNode.removeChild(fb);
		}

		/* ---- Skip link target ---- */
		var skip = $('.dmhf-skip');
		if (skip && !d.getElementById('content')) {
			var main = $('main') || $('#primary') || $('.site-main') || $('[data-elementor-type="wp-page"]') || $('.elementor');
			if (main) {
				if (!main.id) { main.id = 'dmhf-content'; }
				skip.setAttribute('href', '#' + main.id);
			}
		}

		initSticky();
		initDesktopNav();
		initDrawer();
		initSearch();
		initBackToTop();
		initFooterAccordion();
		initTracking();
	}

	/* ------------------------------------------------------------------ */
	/* Click tracking: sends GA4 events (gtag) and a GTM dataLayer event.   */
	function initTracking() {
		if (!cfg.track) { return; }
		var areas = '.dmhf-header-wrap, .dmhf-drawer, .dmhf-bottombar, .dmhf-footer';

		function kind(a) {
			var href = (a.getAttribute('href') || '').toLowerCase();
			if (href.indexOf('tel:') === 0) { return 'click_call'; }
			if (href.indexOf('mailto:') === 0) { return 'click_email'; }
			if (href.indexOf('wa.me/') !== -1 || href.indexOf('whatsapp.com') !== -1 || href.indexOf('whatsapp:') === 0) { return 'click_whatsapp'; }
			if (/google\.[a-z.]+\/maps|maps\.app\.goo\.gl|goo\.gl\/maps|maps\.google\./.test(href)) { return 'click_directions'; }
			if (a.classList.contains('dmhf-btn')) { return 'click_cta'; }
			return '';
		}
		function where(a) {
			if (a.closest('.dmhf-bottombar')) { return 'bottom_bar'; }
			if (a.closest('.dmhf-drawer')) { return 'mobile_menu'; }
			if (a.closest('.dmhf-topbar')) { return 'top_bar'; }
			if (a.closest('.dmhf-header-wrap')) { return 'header'; }
			if (a.closest('.dmhf-footer')) { return 'footer'; }
			return 'content';
		}

		d.addEventListener('click', function (e) {
			var a = e.target.closest ? e.target.closest('a[href]') : null;
			if (!a) { return; }
			if (!cfg.sitewide && !a.closest(areas)) { return; }
			var name = kind(a);
			if (!name) { return; }
			var params = {
				link_url: a.href,
				link_text: (a.textContent || a.getAttribute('aria-label') || '').trim().slice(0, 100),
				click_location: where(a),
				page_path: location.pathname
			};
			try {
				if (typeof window.gtag === 'function') { window.gtag('event', name, params); }
				window.dataLayer = window.dataLayer || [];
				window.dataLayer.push({ event: 'dmhf_click', dmhf_action: name, dmhf_location: params.click_location, dmhf_url: params.link_url, dmhf_text: params.link_text });
			} catch (err) { /* never block the click */ }
		}, true);
	}

	/* ------------------------------------------------------------------ */
	function initSticky() {
		var wrap = d.getElementById('dmhf-header-wrap');
		if (!wrap) { return; }
		var spacer = $('.dmhf-spacer');
		var hide = wrap.classList.contains('has-hide');
		var lastY = window.pageYOffset;
		var ticking = false;

		function setSpacer() {
			if (spacer && !wrap.classList.contains('is-scrolled')) {
				spacer.style.height = wrap.offsetHeight + 'px';
			}
		}
		setSpacer();
		window.addEventListener('load', setSpacer);
		window.addEventListener('resize', setSpacer);
		if ('ResizeObserver' in window) { new ResizeObserver(setSpacer).observe(wrap); }

		function onScroll() {
			var y = Math.max(0, window.pageYOffset);
			wrap.classList.toggle('is-scrolled', y > 10);
			if (hide) {
				var h = wrap.offsetHeight;
				if (y > lastY && y > h + 60 && !html.classList.contains('dmhf-lock') && !wrap.contains(d.activeElement)) {
					wrap.classList.add('is-hidden');
				} else if (y < lastY - 4 || y <= h) {
					wrap.classList.remove('is-hidden');
				}
			}
			lastY = y;
			ticking = false;
		}
		window.addEventListener('scroll', function () {
			if (!ticking) { window.requestAnimationFrame(onScroll); ticking = true; }
		}, { passive: true });
		onScroll();
	}

	/* ------------------------------------------------------------------ */
	function initDesktopNav() {
		var noHover = window.matchMedia('(hover: none)').matches;
		var parents = $$('.dmhf-nav .menu-item-has-children, .dmhf-nav .page_item_has_children');

		parents.forEach(function (li) {
			var link = li.querySelector('a');
			var sub = li.querySelector('.sub-menu, .children');
			if (link) { link.setAttribute('aria-haspopup', 'true'); link.setAttribute('aria-expanded', 'false'); }

			// Keep dropdowns inside the viewport.
			li.addEventListener('mouseenter', function () { edge(sub); if (link) { link.setAttribute('aria-expanded', 'true'); } });
			li.addEventListener('mouseleave', function () { if (link) { link.setAttribute('aria-expanded', 'false'); } });
			li.addEventListener('focusin', function () { edge(sub); });

			// Touch tablets/laptops above the breakpoint: first tap opens, second tap follows the link.
			if (noHover && link) {
				link.addEventListener('click', function (e) {
					if (!li.classList.contains('is-open')) {
						e.preventDefault();
						$$('.dmhf-nav li.is-open').forEach(function (o) { if (!o.contains(li)) { o.classList.remove('is-open'); } });
						li.classList.add('is-open');
						link.setAttribute('aria-expanded', 'true');
						edge(sub);
					}
				});
			}
		});

		d.addEventListener('click', function (e) {
			if (!e.target.closest('.dmhf-nav')) {
				$$('.dmhf-nav li.is-open').forEach(function (o) { o.classList.remove('is-open'); });
			}
		});
		d.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				var open = d.activeElement && d.activeElement.closest('.dmhf-nav li');
				$$('.dmhf-nav li.is-open').forEach(function (o) { o.classList.remove('is-open'); });
				if (open && d.activeElement.closest('.sub-menu')) {
					var top = open.closest('.dmhf-menu > li');
					if (top) { top.querySelector('a').focus(); }
				}
			}
		});

		function edge(sub) {
			if (!sub || sub.parentNode.classList.contains('dmhf-mega')) { return; }
			sub.classList.remove('open-left');
			var r = sub.getBoundingClientRect();
			if (r.right > window.innerWidth - 12) { sub.classList.add('open-left'); }
		}
	}

	/* ------------------------------------------------------------------ */
	var lastFocus = null;

	function focusables(el) {
		return $$('a[href],button:not([disabled]),input:not([type=hidden]),select,textarea,[tabindex]:not([tabindex="-1"])', el)
			.filter(function (x) { return x.offsetWidth || x.offsetHeight || x.getClientRects().length; });
	}

	function trap(el, e) {
		if (e.key !== 'Tab') { return; }
		var f = focusables(el);
		if (!f.length) { return; }
		var first = f[0], last = f[f.length - 1];
		if (e.shiftKey && d.activeElement === first) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && d.activeElement === last) { e.preventDefault(); first.focus(); }
	}

	function openLayer(el, name, focusSel) {
		if (!el) { return; }
		lastFocus = d.activeElement;
		el.removeAttribute('inert');
		el.setAttribute('aria-hidden', 'false');
		el.classList.add('is-open');
		html.classList.add('dmhf-lock');
		setAll('[data-dmhf-toggle="' + name + '"]', 'aria-expanded', 'true');
		window.setTimeout(function () {
			var t = focusSel ? $(focusSel, el) : focusables(el)[0];
			if (t) { t.focus({ preventScroll: true }); }
		}, 60);
	}

	function closeLayer(el, name) {
		if (!el || !el.classList.contains('is-open')) { return; }
		el.classList.remove('is-open');
		el.setAttribute('aria-hidden', 'true');
		el.setAttribute('inert', '');
		if (!$('.dmhf-drawer.is-open, .dmhf-search.is-open')) { html.classList.remove('dmhf-lock'); }
		setAll('[data-dmhf-toggle="' + name + '"]', 'aria-expanded', 'false');
		if (lastFocus && lastFocus.focus) { lastFocus.focus({ preventScroll: true }); }
	}

	function initDrawer() {
		var drawer = d.getElementById('dmhf-drawer');
		if (!drawer) { return; }

		$$('[data-dmhf-toggle="drawer"]').forEach(function (b) {
			b.addEventListener('click', function () {
				if (drawer.classList.contains('is-open')) { closeLayer(drawer, 'drawer'); } else { openLayer(drawer, 'drawer', '.dmhf-drawer__close'); }
			});
		});
		$$('[data-dmhf-close="drawer"]', drawer).forEach(function (b) {
			b.addEventListener('click', function () { closeLayer(drawer, 'drawer'); });
		});
		drawer.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { closeLayer(drawer, 'drawer'); }
			trap(drawer, e);
		});

		// Accordion submenus.
		$$('.dmhf-drawer-nav li').forEach(function (li) {
			var sub = null;
			for (var i = 0; i < li.children.length; i++) {
				if (li.children[i].matches('.sub-menu, .children')) { sub = li.children[i]; break; }
			}
			if (!sub) { return; }
			var link = li.querySelector('a');
			var label = link ? link.textContent.trim() : '';
			var btn = d.createElement('button');
			btn.type = 'button';
			btn.className = 'dmhf-sub-toggle';
			btn.setAttribute('aria-expanded', 'false');
			btn.setAttribute('aria-label', (cfg.toggle || 'Toggle submenu') + (label ? ': ' + label : ''));
			btn.innerHTML = cfg.chev || '';
			li.insertBefore(btn, sub);

			btn.addEventListener('click', function () { toggleSub(li, sub, btn); });
			if (link) {
				var href = link.getAttribute('href');
				if (!href || href === '#') {
					link.addEventListener('click', function (e) { e.preventDefault(); toggleSub(li, sub, btn); });
				}
			}
			if (li.classList.contains('current-menu-ancestor') || li.classList.contains('current-menu-parent') || li.classList.contains('current_page_ancestor')) {
				li.classList.add('is-open');
				sub.style.height = 'auto';
				btn.setAttribute('aria-expanded', 'true');
			}
		});

		// Close after tapping a same-page anchor link.
		$$('.dmhf-drawer-nav a').forEach(function (a) {
			a.addEventListener('click', function () {
				var href = a.getAttribute('href') || '';
				if (href.length > 1 && href.charAt(0) === '#') { closeLayer(drawer, 'drawer'); }
			});
		});

		// Close if resized to desktop.
		var onMq = function () { if (!mqMobile.matches) { closeLayer(drawer, 'drawer'); } };
		if (mqMobile.addEventListener) { mqMobile.addEventListener('change', onMq); } else if (mqMobile.addListener) { mqMobile.addListener(onMq); }
	}

	function toggleSub(li, sub, btn) {
		var open = !li.classList.contains('is-open');
		if (reduceMotion) {
			sub.style.height = open ? 'auto' : '0px';
		} else if (open) {
			sub.style.height = sub.scrollHeight + 'px';
			var done = function () { if (li.classList.contains('is-open')) { sub.style.height = 'auto'; } sub.removeEventListener('transitionend', done); };
			sub.addEventListener('transitionend', done);
		} else {
			sub.style.height = sub.scrollHeight + 'px';
			void sub.offsetHeight; // reflow
			sub.style.height = '0px';
		}
		li.classList.toggle('is-open', open);
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	/* ------------------------------------------------------------------ */
	function initSearch() {
		var box = d.getElementById('dmhf-search');
		if (!box) { return; }
		$$('[data-dmhf-toggle="search"]').forEach(function (b) {
			b.addEventListener('click', function () { openLayer(box, 'search', 'input[type=search]'); });
		});
		$$('[data-dmhf-close="search"]', box).forEach(function (b) {
			b.addEventListener('click', function () { closeLayer(box, 'search'); });
		});
		box.addEventListener('click', function (e) { if (e.target === box) { closeLayer(box, 'search'); } });
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { closeLayer(box, 'search'); }
			trap(box, e);
		});
	}

	/* ------------------------------------------------------------------ */
	function initBackToTop() {
		var b = $('.dmhf-backtotop');
		if (!b) { return; }
		var t = false;
		window.addEventListener('scroll', function () {
			if (t) { return; }
			t = true;
			window.requestAnimationFrame(function () { b.classList.toggle('is-visible', window.pageYOffset > 500); t = false; });
		}, { passive: true });
		b.addEventListener('click', function () {
			window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
			var skip = $('.dmhf-brand');
			if (skip) { skip.focus({ preventScroll: true }); }
		});
	}

	/* ------------------------------------------------------------------ */
	function initFooterAccordion() {
		$$('.dmhf-acc-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (!mqFooter.matches) { return; }
				var col = btn.closest('.dmhf-f-col');
				var open = !col.classList.contains('is-open');
				col.classList.toggle('is-open', open);
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});
	}

	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
})();

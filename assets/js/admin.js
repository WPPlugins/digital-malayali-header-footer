/* Digital Malayali Header & Footer — admin */
(function () {
	'use strict';
	var d = document;
	var cfg = window.dmhfAdmin || {};
	var form = d.getElementById('dmhf-form');
	var wrap = d.querySelector('.dmhf-wrap');
	if (!wrap) { return; }

	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }

	/* ---- Tabs ---- */
	var tabs = $$('.dmhf-tabs a');
	function show(id) {
		if (!d.querySelector('.dmhf-panel[data-panel="' + id + '"]')) { id = 'general'; }
		tabs.forEach(function (t) { t.classList.toggle('is-active', t.getAttribute('data-tab') === id); });
		$$('.dmhf-panel').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-panel') === id); });
		wrap.classList.toggle('dmhf-on-tools', id === 'tools');
		try { localStorage.setItem('dmhf_tab', id); } catch (e) {}
	}
	tabs.forEach(function (t) {
		t.addEventListener('click', function (e) {
			e.preventDefault();
			var id = t.getAttribute('data-tab');
			show(id);
			history.replaceState(null, '', '#' + id);
			window.scrollTo(0, 0);
		});
	});
	var start = (location.hash || '').replace('#', '');
	if (!start) { try { start = localStorage.getItem('dmhf_tab') || ''; } catch (e) {} }
	show(start || 'general');
	window.addEventListener('hashchange', function () { show((location.hash || '').replace('#', '')); });

	/* ---- Value lookup for conditional rows ---- */
	function val(key) {
		var els = $$('[data-key="' + key + '"]');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.type === 'checkbox') { return el.checked ? '1' : '0'; }
			if (el.type === 'radio') { if (el.checked) { return el.value; } continue; }
			return el.value;
		}
		return '';
	}
	function conditions() {
		$$('[data-show-if]').forEach(function (row) {
			var ok = row.getAttribute('data-show-if').split('&').every(function (rule) {
				var p = rule.split(':');
				return p[1].split('|').indexOf(val(p[0])) !== -1;
			});
			row.classList.toggle('is-hidden', !ok);
			row.style.display = ok ? '' : 'none';
		});
	}
	conditions();

	/* ---- Dirty state + preview links ---- */
	function previews() {
		var h = d.querySelector('.dmhf-preview-h');
		var f = d.querySelector('.dmhf-preview-f');
		var base = cfg.home || '/';
		var sep = base.indexOf('?') === -1 ? '?' : '&';
		if (h) { h.href = base + sep + 'dmhf_hs=' + encodeURIComponent(val('header_style')) + '&dmhf_fs=' + encodeURIComponent(val('footer_style')); }
		if (f) { f.href = base + sep + 'dmhf_fs=' + encodeURIComponent(val('footer_style')) + '&dmhf_hs=' + encodeURIComponent(val('header_style')); }
	}
	previews();

	if (form) {
		var dirty = false;
		var mark = function () { dirty = true; wrap.classList.add('dmhf-form-dirty'); conditions(); previews(); };
		form.addEventListener('input', mark);
		form.addEventListener('change', mark);
		form.addEventListener('submit', function () { dirty = false; });
		window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

		// Ctrl/Cmd + S saves.
		d.addEventListener('keydown', function (e) {
			if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') { e.preventDefault(); dirty = false; form.submit(); }
		});
	}

	/* ---- Colour code labels ---- */
	$$('.dmhf-color input[type=color]').forEach(function (inp) {
		inp.addEventListener('input', function () { inp.nextElementSibling.textContent = inp.value; });
	});

	/* ---- Colour presets ---- */
	$$('.dmhf-preset i[data-c]').forEach(function (i) { i.style.background = i.getAttribute('data-c'); });
	$$('.dmhf-preset').forEach(function (b) {
		b.addEventListener('click', function () {
			var set = JSON.parse(b.getAttribute('data-set'));
			Object.keys(set).forEach(function (k) {
				var inp = d.querySelector('input[type=color][data-key="' + k + '"]');
				if (inp) {
					inp.value = set[k];
					inp.nextElementSibling.textContent = set[k];
					inp.dispatchEvent(new Event('input', { bubbles: true }));
				}
			});
		});
	});

	/* ---- Media picker ---- */
	$$('.dmhf-media').forEach(function (box) {
		var input = box.querySelector('input[type=hidden]');
		var prev = box.querySelector('.dmhf-media-prev');
		var frame = null;
		box.querySelector('.dmhf-media-pick').addEventListener('click', function () {
			if (!window.wp || !wp.media) { return; }
			if (!frame) {
				frame = wp.media({ title: cfg.choose, button: { text: cfg.use }, library: { type: 'image' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
					input.value = a.id;
					prev.innerHTML = '<img src="' + url + '" alt="">';
					box.classList.add('has-img');
					input.dispatchEvent(new Event('change', { bubbles: true }));
				});
			}
			frame.open();
		});
		box.querySelector('.dmhf-media-clear').addEventListener('click', function () {
			input.value = '0';
			prev.innerHTML = '<span class="dashicons dashicons-format-image"></span>';
			box.classList.remove('has-img');
			input.dispatchEvent(new Event('change', { bubbles: true }));
		});
	});

	/* ---- Reset confirm ---- */
	var reset = d.querySelector('.dmhf-reset-form');
	if (reset) {
		reset.addEventListener('submit', function (e) {
			if (!window.confirm(cfg.confirmReset)) { e.preventDefault(); }
		});
	}
})();

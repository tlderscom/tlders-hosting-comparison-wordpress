/* TLDers Hosting Comparison: interactive picker. Updates the table and a shareable ?compare= URL. */
(function (T) {
	'use strict';
	document.querySelectorAll('.tlders-cmp-tool').forEach(function (root) {
		var form = root.querySelector('form');
		var out = root.querySelector('.tlders-cmp-tool__out');
		var hint = out.querySelector('.tlders-cmp-tool__hint');
		var hintText = hint ? hint.textContent : '';

		form.addEventListener('change', function () {
			var hosts = Array.prototype.map.call(form.querySelectorAll('select'), function (s) { return s.value; })
				.filter(function (v, i, a) { return v && a.indexOf(v) === i; });

			var url = new URL(window.location.href);
			if (hosts.length) url.searchParams.set('compare', hosts.join(',')); else url.searchParams.delete('compare');
			window.history.replaceState(null, '', url);

			if (hosts.length < 2) {
				out.innerHTML = '<p class="tlders-cmp-tool__hint">' + T.esc(hintText || '') + '</p>';
				return;
			}
			out.setAttribute('aria-busy', 'true');
			T.api('compare', { hosts: hosts.join(',') })
				.then(function (d) { out.innerHTML = d.html; }) // Server-rendered and escaped by WordPress.
				.catch(function (e) { out.innerHTML = '<p class="tlders-error" role="alert">' + T.esc(e.message) + '</p>'; })
				.finally(function () { out.removeAttribute('aria-busy'); });
		});
	});
})(window.TLDers);

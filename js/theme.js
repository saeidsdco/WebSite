/* تم روشن / تیره / خودکار — در head بارگذاری می‌شود تا پرش رنگ رخ ندهد */
(function () {
	var KEY = 'theme-mode', root = document.documentElement;
	var ORDER = ['auto', 'light', 'dark'];
	var LABEL = { auto: 'خودکار (مطابق سیستم)', light: 'روشن', dark: 'تیره' };
	var mql = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

	function read() {
		try { var v = localStorage.getItem(KEY); return ORDER.indexOf(v) > -1 ? v : 'auto'; }
		catch (e) { return 'auto'; }
	}
	function apply(mode) {
		if (mode === 'auto') root.removeAttribute('data-theme');
		else root.setAttribute('data-theme', mode);
		var dark = mode === 'dark' || (mode === 'auto' && mql && mql.matches);
		var meta = document.querySelector('meta[name="theme-color"]');
		if (meta) meta.setAttribute('content', dark ? '#071629' : '#092e3a');
		document.querySelectorAll('.theme-toggle').forEach(function (b) {
			b.setAttribute('data-mode', mode);
			b.setAttribute('aria-label', 'تم: ' + LABEL[mode] + ' — برای تغییر کلیک کنید');
			b.title = 'تم: ' + LABEL[mode];
		});
	}

	apply(read());

	if (mql) {
		var onChange = function () { if (read() === 'auto') apply('auto'); };
		if (mql.addEventListener) mql.addEventListener('change', onChange);
		else if (mql.addListener) mql.addListener(onChange);
	}

	document.addEventListener('DOMContentLoaded', function () {
		apply(read());
		document.querySelectorAll('.theme-toggle').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var next = ORDER[(ORDER.indexOf(read()) + 1) % ORDER.length];
				try { localStorage.setItem(KEY, next); } catch (e) {}
				apply(next);
			});
		});
	});
})();

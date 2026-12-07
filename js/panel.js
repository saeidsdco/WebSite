/* رفتارهای رابط پنل (بدون بک‌اند — فقط نمایشی) */
document.addEventListener('DOMContentLoaded', function () {
	var side = document.querySelector('.p-side');
	var menu = document.querySelector('.p-menu');
	if (side && menu) {
		menu.addEventListener('click', function () { side.classList.toggle('open'); });
		document.addEventListener('click', function (e) {
			if (side.classList.contains('open') && !side.contains(e.target) && !menu.contains(e.target)) side.classList.remove('open');
		});
	}

	var toast = document.createElement('div');
	toast.className = 'toast'; toast.setAttribute('role', 'status');
	document.body.appendChild(toast);
	var timer;
	window.showToast = function (text) {
		toast.textContent = text; toast.classList.add('show');
		clearTimeout(timer); timer = setTimeout(function () { toast.classList.remove('show'); }, 2600);
	};

	// دکمه‌های نمایشی (دانلود و ...)
	document.querySelectorAll('[data-demo]').forEach(function (el) {
		el.addEventListener('click', function (e) { e.preventDefault(); showToast(el.getAttribute('data-demo')); });
	});

	// فرم‌های نمایشی
	document.querySelectorAll('form[data-demo-form]').forEach(function (f) {
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			var go = f.getAttribute('data-go');
			showToast(f.getAttribute('data-demo-form'));
			if (go) setTimeout(function () { location.href = go; }, 700);
			else f.reset();
		});
	});

	// فیلتر جدول با جستجو و وضعیت
	document.querySelectorAll('[data-filter-table]').forEach(function (box) {
		var table = document.querySelector(box.getAttribute('data-filter-table'));
		var q = box.querySelector('[data-q]'), st = box.querySelector('[data-status]');
		var run = function () {
			var text = q ? q.value.trim() : '', status = st ? st.value : '';
			table.querySelectorAll('tbody tr').forEach(function (tr) {
				var ok = (!text || tr.textContent.indexOf(text) > -1) && (!status || tr.getAttribute('data-status') === status);
				tr.style.display = ok ? '' : 'none';
			});
		};
		if (q) q.addEventListener('input', run);
		if (st) st.addEventListener('change', run);
	});

	// تب‌ها
	document.querySelectorAll('.tabs').forEach(function (tabs) {
		var panes = document.querySelectorAll('[data-pane]');
		tabs.querySelectorAll('button').forEach(function (b) {
			b.addEventListener('click', function () {
				tabs.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
				panes.forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== b.getAttribute('data-tab'); });
			});
		});
	});
});

document.addEventListener('DOMContentLoaded', function () {
	var header = document.querySelector('.site-header');
	var toggle = document.querySelector('.nav-toggle');
	var nav = document.querySelector('.main-nav');

	// منوی موبایل
	if (toggle && nav) {
		var setOpen = function (open) {
			nav.classList.toggle('open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			toggle.setAttribute('aria-label', open ? 'بستن منو' : 'باز کردن منو');
			document.body.style.overflow = open ? 'hidden' : '';
		};

		toggle.addEventListener('click', function () {
			setOpen(!nav.classList.contains('open'));
		});

		nav.querySelectorAll('a').forEach(function (link) {
			link.addEventListener('click', function () { setOpen(false); });
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('open')) {
				setOpen(false);
				toggle.focus();
			}
		});

		window.addEventListener('resize', function () {
			if (window.innerWidth > 1100 && nav.classList.contains('open')) setOpen(false);
		});
	}

	// سایه هدر هنگام اسکرول
	if (header) {
		var onScroll = function () {
			header.classList.toggle('scrolled', window.scrollY > 8);
		};
		onScroll();
		window.addEventListener('scroll', onScroll, { passive: true });
	}

	// ظاهر شدن تدریجی بخش‌ها
	var items = document.querySelectorAll('.reveal');
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('in');
					io.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -60px 0px', threshold: 0.1 });
		items.forEach(function (el) { io.observe(el); });
	} else {
		items.forEach(function (el) { el.classList.add('in'); });
	}
});

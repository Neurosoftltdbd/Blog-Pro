/* Homepage hero slider. Enqueued only on the front page (inc/performance.php).
 * Accessibility: inactive slides are inert + aria-hidden (no invisible
 * focusables), autoplay pauses on hover/focus and honours
 * prefers-reduced-motion, and non-first slide images hydrate on demand. */
document.addEventListener('DOMContentLoaded', function() {
	const slider = document.getElementById('heroSlider');
	if (!slider) return;
	const slides = Array.prototype.slice.call(slider.querySelectorAll('.slide'));
	const prevBtn = document.getElementById('prevSlide');
	const nextBtn = document.getElementById('nextSlide');
	const pauseBtn = document.getElementById('pauseSlide');
	const pauseIcon = document.getElementById('pauseSlideIcon');
	if (slides.length === 0) return;

	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	let currentSlide = 0;
	let userPaused = reduceMotion.matches;
	let hoverPaused = false;
	let autoTimer = null;

	function hydrate(slide) {
		slide.querySelectorAll('img[data-src]').forEach(function (img) {
			img.src = img.getAttribute('data-src');
			if (img.hasAttribute('data-srcset')) {
				img.srcset = img.getAttribute('data-srcset');
				img.removeAttribute('data-srcset');
			}
			img.removeAttribute('data-src');
		});
	}

	function showSlide(index) {
		currentSlide = ((index % slides.length) + slides.length) % slides.length;
		hydrate(slides[currentSlide]);
		hydrate(slides[(currentSlide + 1) % slides.length]);
		slides.forEach(function (slide, i) {
			const active = i === currentSlide;
			slide.classList.toggle('active', active);
			slide.style.opacity = active ? '1' : '0';
			slide.style.zIndex = active ? '2' : '1';
			slide.setAttribute('aria-hidden', active ? 'false' : 'true');
			if ('inert' in slide) {
				if (active) {
					slide.removeAttribute('inert');
				} else {
					slide.setAttribute('inert', '');
				}
			}
		});
	}

	function nextSlideFn() {
		showSlide(currentSlide + 1);
	}

	function prevSlideFn() {
		showSlide(currentSlide - 1);
	}

	function startAuto() {
		if (autoTimer !== null || userPaused || hoverPaused || document.hidden) return;
		autoTimer = setInterval(nextSlideFn, 5000);
	}

	function stopAuto() {
		if (autoTimer !== null) {
			clearInterval(autoTimer);
			autoTimer = null;
		}
	}

	function syncPauseButton() {
		if (!pauseBtn) return;
		const paused = userPaused || hoverPaused;
		pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
		pauseBtn.setAttribute('aria-label', userPaused ? pauseBtn.getAttribute('data-play-label') : pauseBtn.getAttribute('data-pause-label'));
		if (pauseIcon) pauseIcon.textContent = paused ? '▶' : '❚❚';
	}

	if (nextBtn) nextBtn.addEventListener('click', nextSlideFn);
	if (prevBtn) prevBtn.addEventListener('click', prevSlideFn);
	if (pauseBtn) {
		pauseBtn.addEventListener('click', function () {
			userPaused = !userPaused;
			if (userPaused) { stopAuto(); } else { startAuto(); }
			syncPauseButton();
		});
	}

	slider.addEventListener('mouseenter', function () { hoverPaused = true; stopAuto(); syncPauseButton(); });
	slider.addEventListener('mouseleave', function () { hoverPaused = false; startAuto(); syncPauseButton(); });
	slider.addEventListener('focusin', function () { hoverPaused = true; stopAuto(); syncPauseButton(); });
	slider.addEventListener('focusout', function () { hoverPaused = false; startAuto(); syncPauseButton(); });

	// Pause the auto-slide while the tab is hidden so it does not queue up.
	document.addEventListener('visibilitychange', function () {
		if (document.hidden) { stopAuto(); } else { startAuto(); }
	});

	if (reduceMotion.addEventListener) {
		reduceMotion.addEventListener('change', function (e) {
			userPaused = e.matches;
			if (userPaused) { stopAuto(); } else { startAuto(); }
			syncPauseButton();
		});
	}

	// Initialize
	showSlide(0);
	syncPauseButton();
	startAuto();
});

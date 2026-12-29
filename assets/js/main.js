/**
 * RASB theme script (no jQuery of its own, loaded with "defer"; part 9 uses
 * the jQuery that Popup Maker loads, only when it is there).
 *
 * 0. Sticky header: shorter once scrolled
 * 1. Mobile menu toggle, header sub-menus
 * 2. Fleet tabs (+ links like #fleet-touring open a tab)
 * 3. Day / Week / Month price switch (+ save badges)
 * 4. Booking forms (hero bar, bike page box): pre-filled WhatsApp message
 * 5. Card "Book" buttons: add the hero bar dates to the WhatsApp message
 * 6. Hero video: attached after window "load", desktop only
 * 7. Bike page gallery thumbnails
 * 8. FAQ page: live search and active topic
 * 9. Popup Maker: one popup at a time, Night Bot at night only, closed
 *    popups stay closed for the visit
 * 10. Tracking events for Google Tag Manager (window.dataLayer.push only)
 * 11. Contact page: sticky form column when it fits in the window
 */
(function () {
	'use strict';

	var cfg = window.RASB || { whatsapp: '', currency: '฿', i18n: {} };
	// t: the WhatsApp message words (always English: the team reads English).
	var t = cfg.i18n || {};

	// ui(): words shown on the page, read from the hidden list in the footer
	// (<div id="rasb-i18n">), so TranslatePress translates them (/th/ pages).
	var uiWords = {};
	Array.prototype.forEach.call(document.querySelectorAll('#rasb-i18n [data-i18n]'), function (el) {
		uiWords[el.getAttribute('data-i18n')] = el.textContent.trim();
	});
	function ui(key, fallback) { return uiWords[key] || fallback; }

	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

	function money(n) {
		return cfg.currency + Math.round(n).toLocaleString('en-US');
	}

	function openWhatsApp(text) {
		var url = 'https://wa.me/' + cfg.whatsapp + '?text=' + encodeURIComponent(text);
		var win = window.open(url, '_blank');
		if (win) {
			win.opener = null;
		} else {
			window.location.href = url;
		}
	}

	/* 0. Sticky header: shorter after 80px of scroll (html.is-scrolled).
	   Back to full size under 40px, so it never flickers at the limit. The
	   page does not move: see .site-header in main.css. */
	var root = document.documentElement;
	var scrollTicking = false;
	var updateHeader = function () {
		scrollTicking = false;
		var y = window.pageYOffset || root.scrollTop;
		var small = root.classList.contains('is-scrolled');
		if (!small && y > 80) {
			root.classList.add('is-scrolled');
		} else if (small && y < 40) {
			root.classList.remove('is-scrolled');
		}
	};
	window.addEventListener('scroll', function () {
		if (!scrollTicking) {
			scrollTicking = true;
			window.requestAnimationFrame(updateHeader);
		}
	}, { passive: true });
	updateHeader();

	/* 1. Mobile menu ---------------------------------------------------- */
	var toggle = $('.nav-toggle');
	var nav = $('#site-nav');
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', String(!open));
			document.body.classList.toggle('nav-open', !open);
		});
		nav.addEventListener('click', function (e) {
			if (e.target.closest('a')) {
				toggle.setAttribute('aria-expanded', 'false');
				document.body.classList.remove('nav-open');
			}
		});
	}

	/* 1b. Header sub-menus (items with sub-items in Appearance > Menus).
	   The parent stays a link; the arrow button after it opens the list.
	   Desktop: hover and keyboard focus open it too (CSS), Escape or the
	   arrow closes it (.is-closed), a click outside closes it. Phone menu:
	   the arrow expands the sub-list (.is-open). */
	// "Desktop" = the menu row is shown (no burger). Not a fixed width: from
	// 900px the burger is used when the real menu does not fit (part 13).
	var burger = $('.nav-toggle');
	var desktop = { get matches() { return !burger || window.getComputedStyle(burger).display === 'none'; } };
	var subItems = $$('.site-nav__list > .menu-item-has-children');
	subItems.forEach(function (item) {
		var btn = $('.sub-toggle', item);
		var sub = $('.sub-menu', item);
		if (!btn || !sub) {
			return;
		}
		var shown = function () { return window.getComputedStyle(sub).display !== 'none'; };
		var sync = function () { btn.setAttribute('aria-expanded', String(shown())); };
		var close = function () {
			item.classList.remove('is-open');
			item.classList.add('is-closed');
			sync();
		};
		btn.addEventListener('click', function () {
			if (shown()) {
				close();
			} else {
				item.classList.add('is-open');
				item.classList.remove('is-closed');
				sync();
			}
		});
		item.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && desktop.matches && shown()) {
				e.stopPropagation();
				close();
				btn.focus();
			}
		});
		// Desktop: leaving the item (mouse or focus) resets it.
		var reset = function () {
			if (desktop.matches) {
				item.classList.remove('is-open', 'is-closed');
				window.requestAnimationFrame(sync);
			}
		};
		item.addEventListener('mouseleave', reset);
		item.addEventListener('mouseenter', function () { window.requestAnimationFrame(sync); });
		item.addEventListener('focusout', function (e) {
			if (!item.contains(e.relatedTarget)) {
				reset();
			}
		});
		item.addEventListener('focusin', function () { window.requestAnimationFrame(sync); });
	});
	if (subItems.length) {
		document.addEventListener('click', function (e) {
			if (!desktop.matches) {
				return;
			}
			subItems.forEach(function (item) {
				if (item.classList.contains('is-open') && !item.contains(e.target)) {
					item.classList.remove('is-open');
					var btn = $('.sub-toggle', item);
					if (btn) {
						btn.setAttribute('aria-expanded', 'false');
					}
				}
			});
		});
	}

	/* 2. Tabs --------------------------------------------------------- */
	var tabs = $$('.tabs__tab');

	function selectTab(tab, focus) {
		var all = tab.getAttribute('data-class') === 'all'; // "All bikes": every panel, with its class heading.
		var fleet = tab.closest('.fleet');
		if (fleet) { fleet.classList.toggle('is-all', all); }
		tabs.forEach(function (other) {
			var active = other === tab;
			other.setAttribute('aria-selected', String(active));
			other.tabIndex = active ? 0 : -1;
			var panel = document.getElementById(other.getAttribute('aria-controls'));
			if (panel) {
				panel.toggleAttribute('data-inactive', !(active || all));
			}
		});
		if (focus) {
			tab.focus();
		}
	}

	tabs.forEach(function (tab, i) {
		tab.addEventListener('click', function () { selectTab(tab); });
		tab.addEventListener('keydown', function (e) {
			var next = null;
			if (e.key === 'ArrowRight') { next = tabs[(i + 1) % tabs.length]; }
			if (e.key === 'ArrowLeft') { next = tabs[(i - 1 + tabs.length) % tabs.length]; }
			if (e.key === 'Home') { next = tabs[0]; }
			if (e.key === 'End') { next = tabs[tabs.length - 1]; }
			if (next) {
				e.preventDefault();
				selectTab(next, true);
			}
		});
	});

	// "#fleet-touring" (footer links) opens that tab and scrolls to the fleet.
	function tabFromHash() {
		var match = /^#fleet-([a-z-]+)$/.exec(window.location.hash);
		if (!match) { return; }
		var tab = $('.tabs__tab[data-class="' + match[1] + '"]');
		var fleet = document.getElementById('fleet');
		if (tab) { selectTab(tab); }
		if (fleet) { fleet.scrollIntoView(); }
	}
	tabFromHash();
	window.addEventListener('hashchange', tabFromHash);

	/* Phones: review cards swipe sideways (scroll snap); the dots show the
	   card in view and scroll to a card. Their labels are in the HTML. */
	$$('[data-swipe-dots]').forEach(function (bar) {
		var list = document.getElementById(bar.getAttribute('data-swipe-dots'));
		var dots = $$('button', bar);
		if (!list || !dots.length) { return; }
		var cards = Array.prototype.slice.call(list.children);
		var start = function (card) { return card.offsetLeft - cards[0].offsetLeft; };
		dots.forEach(function (dot, i) {
			dot.addEventListener('click', function () {
				if (cards[i]) { list.scrollTo({ left: start(cards[i]), behavior: 'smooth' }); }
			});
		});
		var ticking = false;
		list.addEventListener('scroll', function () {
			if (ticking) { return; }
			ticking = true;
			window.requestAnimationFrame(function () {
				ticking = false;
				var best = 0;
				cards.forEach(function (card, i) {
					if (Math.abs(start(card) - list.scrollLeft) < Math.abs(start(cards[best]) - list.scrollLeft)) { best = i; }
				});
				dots.forEach(function (dot, i) {
					if (i === best) { dot.setAttribute('aria-current', 'true'); } else { dot.removeAttribute('aria-current'); }
				});
			});
		}, { passive: true });
	});

	/* Phones: the tab row scrolls sideways and fades on the right edge;
	   the fade goes once it is scrolled to the end or when all tabs fit. */
	$$('.tabs').forEach(function (row) {
		var edge = function () {
			var max = row.scrollWidth - row.clientWidth;
			row.classList.toggle('is-fit', max <= 1);
			row.classList.toggle('is-end', max > 1 && row.scrollLeft >= max - 4);
		};
		row.addEventListener('scroll', edge, { passive: true });
		window.addEventListener('resize', edge);
		edge();
	});

	/* 3. Day / Week / Month switch ------------------------------------- */
	var perLabel = {
		day: ui('per-day', '/ day'),
		week: ui('per-week', '/ week'),
		month: ui('per-month', '/ month')
	};

	$$('.period__btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var period = btn.getAttribute('data-period');
			$$('.period__btn').forEach(function (b) {
				b.setAttribute('aria-pressed', String(b === btn));
			});
			$$('[data-price]').forEach(function (el) {
				var value = parseFloat(el.getAttribute('data-' + period)) || 0;
				var strong = $('[data-price-value]', el);
				var per = $('[data-price-per]', el);
				if (strong) { strong.textContent = value ? money(value) : ui('on-request', 'On request'); }
				if (per) { per.textContent = value ? perLabel[period] : ''; }

				var save = el.parentNode ? $('[data-save]', el.parentNode) : null;
				var pct = period === 'day' ? 0 : parseInt(el.getAttribute('data-save-' + period), 10) || 0;
				if (save) {
					save.textContent = pct ? ui('save-pct', 'Save %s%').replace('%s', pct) : '';
					save.hidden = !pct;
				}
			});
		});
	});

	/* 4. Booking forms → WhatsApp -------------------------------------- */
	function dayCount(from, to) {
		if (!from || !to) { return 0; }
		var a = new Date(from + 'T12:00:00');
		var b = new Date(to + 'T12:00:00');
		return Math.round((b - a) / 86400000);
	}

	function prettyDate(value) {
		var d = new Date(value + 'T12:00:00');
		return d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
	}

	function daysText(days, onPage) {
		if (onPage) { return days + ' ' + (days === 1 ? ui('day', 'day') : ui('days', 'days')); }
		return days + ' ' + (days === 1 ? (t.day || 'day') : (t.days || 'days'));
	}

	/**
	 * Price estimate: monthly rate from 30 days, weekly rate from 7 days
	 * (7 to 29 days: never more than the month price; client, 28 Dec 2026),
	 * daily rate below (each only if that rate is filled in).
	 */
	function estimate(prices, days) {
		if (days >= 30 && prices.month) { return prices.month / 30 * days; }
		if (days >= 7 && prices.week) { return Math.min(prices.week / 7 * days, prices.month || Infinity); }
		if (prices.day) { return prices.day * days; }
		return 0;
	}

	/**
	 * The WhatsApp message: bike, dates (with number of days), place,
	 * estimate and bike page link, one per line.
	 */
	function buildMessage(bike, from, to, place, total) {
		var days = dayCount(from, to);
		var lines = [t.hello || 'Hi! I found you on rentascooterbangkok.com.\nI would like to book:'];
		if (bike && bike.name) { lines.push((t.bike || 'Bike') + ': ' + bike.name); }
		if (from) { lines.push((t.from || 'From') + ': ' + prettyDate(from)); }
		if (to) { lines.push((t.to || 'To') + ': ' + prettyDate(to) + (days > 0 ? ' (' + daysText(days) + ')' : '')); }
		if (place) { lines.push((t.place || 'Hotel / address') + ': ' + place); }
		if (total) { lines.push((t.estimate || 'Estimate') + ': ' + money(total)); }
		if (bike && bike.url) { lines.push((t.page || 'Page') + ': ' + bike.url); }
		return lines.join('\n');
	}

	// No past dates. Local date, not UTC.
	var now = new Date();
	var today = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);

	$$('[data-booking]').forEach(function (form) {
		var bikeEl = $('[data-field="bike"]', form);
		var fromEl = $('[data-field="from"]', form);
		var toEl = $('[data-field="to"]', form);
		var placeEl = $('[data-field="place"]', form);
		var textEl = $('[data-text]', form);
		var estEl = $('[data-estimate]', form);
		var errEl = $('[data-error]', form);

		fromEl.min = today;
		toEl.min = today;

		function selectedBike() {
			var src = bikeEl && bikeEl.tagName === 'SELECT' ? bikeEl.options[bikeEl.selectedIndex] : bikeEl;
			if (!src || !src.getAttribute('data-name')) { return null; }
			return {
				name: src.getAttribute('data-name'),
				url: src.getAttribute('data-url'),
				day: parseFloat(src.getAttribute('data-day')) || 0,
				week: parseFloat(src.getAttribute('data-week')) || 0,
				month: parseFloat(src.getAttribute('data-month')) || 0
			};
		}

		function update() {
			var bike = selectedBike();
			var days = dayCount(fromEl.value, toEl.value);
			if (errEl) { errEl.hidden = true; }
			if (fromEl.value) { toEl.min = fromEl.value; }

			var total = bike && days > 0 ? estimate(bike, days) : 0;
			if (estEl) {
				estEl.textContent = total ? ui('estimate', 'Estimate') + ': ' + money(total) + ' · ' + daysText(days, true) : '';
				estEl.hidden = !total;
			}
			textEl.value = buildMessage(bike, fromEl.value, toEl.value, placeEl ? placeEl.value.trim() : '', total);
			return days;
		}

		form.addEventListener('input', update);
		form.addEventListener('change', update);
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var days = update();
			if (days < 1) {
				if (errEl) {
					errEl.textContent = ui('bad-dates', 'The return date must be after the pick-up date.');
					errEl.hidden = false;
				}
				toEl.focus();
				return;
			}
			// Tracking (part 10): the booking starts and WhatsApp opens.
			var bk = selectedBike();
			var where = form.getAttribute('data-rasb-location') || 'other';
			track('booking_start', where, { bike: bk ? bk.name : '', rental_days: days });
			track('whatsapp_click', where, { bike: bk ? bk.name : '' });
			openWhatsApp(textEl.value);
		});
		update();
	});

	/* 5. Card "Book" buttons ------------------------------------------ */
	// The link already opens WhatsApp with the bike. If dates are filled in
	// the hero booking bar, they are added to the message.
	document.addEventListener('click', function (e) {
		var link = e.target.closest('[data-book-name]');
		var bar = $('.booking-bar');
		if (!link || !bar) { return; }
		var from = $('[data-field="from"]', bar).value;
		var to = $('[data-field="to"]', bar).value;
		if (!from || !to || dayCount(from, to) < 1) { return; }
		e.preventDefault();
		var price = link.closest('.bike-card');
		price = price ? $('[data-price]', price) : null;
		var bike = {
			name: link.getAttribute('data-book-name'),
			url: link.getAttribute('data-book-url'),
			day: price ? parseFloat(price.getAttribute('data-day')) || 0 : 0,
			week: price ? parseFloat(price.getAttribute('data-week')) || 0 : 0,
			month: price ? parseFloat(price.getAttribute('data-month')) || 0 : 0
		};
		openWhatsApp(buildMessage(bike, from, to, '', estimate(bike, dayCount(from, to))));
	});

	/* 7. Bike page gallery: a thumbnail shows its photo in the main frame. */
	$$('[data-gallery]').forEach(function (gallery) {
		var main = $('[data-gallery-main]', gallery);
		var thumbs = $$('.bike-gallery__thumb', gallery);
		// Never enlarged more than 1.5× (small old photos get blurry). Media
		// library photos carry the limit (data-style); others are measured
		// (without srcset, naturalWidth is the real file width).
		var capSize = function () {
			if (main && main.naturalWidth && !main.hasAttribute('srcset') && !main.getAttribute('style')) {
				// At most 1.5×, but at least 60% of the box (see rasb_image_max_style()).
				main.style.maxWidth = 'max(60%, ' + Math.round(main.naturalWidth * 1.5) + 'px)';
			}
		};
		if (main) {
			main.addEventListener('load', capSize);
			if (main.complete) { capSize(); }
		}
		thumbs.forEach(function (thumb) {
			thumb.addEventListener('click', function () {
				if (!main) { return; }
				var srcset = thumb.getAttribute('data-srcset');
				if (srcset) {
					main.setAttribute('srcset', srcset);
				} else {
					main.removeAttribute('srcset');
				}
				main.setAttribute('style', thumb.getAttribute('data-style') || '');
				main.src = thumb.getAttribute('data-full');
				main.alt = thumb.getAttribute('data-alt') || '';
				thumbs.forEach(function (other) {
					other.setAttribute('aria-pressed', String(other === thumb));
				});
			});
		});
	});

	/* 8. FAQ page: live search (no reload) and the active topic. -------- */
	var faqForm = $('[data-faq-search]');
	if (faqForm) {
		var faqInput = $('input', faqForm);
		var faqEmpty = $('[data-faq-empty]');
		var faqItems = $$('[data-faq-item]');
		var openAtStart = faqItems.map(function (d) { return d.open; });

		var runSearch = function () {
			var q = faqInput.value.trim().toLowerCase();
			var shown = 0;
			faqItems.forEach(function (item, i) {
				var hit = !q || item.textContent.toLowerCase().indexOf(q) !== -1;
				item.hidden = !hit;
				item.open = q ? hit : openAtStart[i];
				if (hit) { shown++; }
			});
			$$('[data-faq-group]').forEach(function (group) {
				var key = group.getAttribute('data-faq-group');
				var count = $$('[data-faq-item]:not([hidden])', group).length;
				group.hidden = count === 0;
				var badge = $('[data-faq-count="' + key + '"]');
				var link = $('[data-faq-link="' + key + '"]');
				if (badge) { badge.textContent = String(count); }
				if (link) { link.classList.toggle('is-muted', count === 0); }
			});
			if (faqEmpty) { faqEmpty.hidden = shown !== 0; }
		};
		faqInput.addEventListener('input', runSearch);
		faqForm.addEventListener('submit', function (e) {
			e.preventDefault();
			runSearch();
			var first = $('[data-faq-item]:not([hidden])');
			if (first) { first.scrollIntoView({ block: 'start' }); }
		});

		// Highlight the topic in view.
		var links = $$('[data-faq-link]');
		if ('IntersectionObserver' in window && links.length) {
			var observer = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (!entry.isIntersecting) { return; }
					var key = entry.target.getAttribute('data-faq-group');
					links.forEach(function (link) {
						link.classList.toggle('is-active', link.getAttribute('data-faq-link') === key);
					});
				});
			}, { rootMargin: '-20% 0px -70% 0px' });
			$$('[data-faq-group]').forEach(function (group) { observer.observe(group); });
		}
	}

	/* 6. Hero video ---------------------------------------------------- */
	// Poster first. The video starts loading only after the window "load"
	// event, and never with reduced motion or Save-Data. 900px+: hero.mp4
	// in the right panel. Phones: hero-mobile.mp4 in the phone hero box
	// (the poster only when that file is missing). One source is kept, so
	// a browser that ignores <source media> never loads the wrong file. If
	// autoplay is blocked (iPhone Low Power Mode) the video is removed on
	// phones, so the poster stays with no play button.
	var video = $('[data-hero-video]');
	if (video) {
		window.addEventListener('load', function () {
			var conn = navigator.connection || {};
			if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || conn.saveData) { return; }
			var phone = window.matchMedia('(max-width: 899px)').matches;
			var sources = $$('source[data-src]', video);
			var pick = sources.filter(function (s) { return s.media && window.matchMedia(s.media).matches; })[0];
			if (!pick) { return; }
			var box = $('.hero__poster');
			if (phone) {
				if (!box) { return; }
				box.appendChild(video);
			}
			sources.forEach(function (s) {
				if (s !== pick) { s.parentNode.removeChild(s); }
			});
			pick.src = pick.getAttribute('data-src');
			pick.removeAttribute('data-src');
			pick.removeAttribute('media');
			video.load();
			var stop = function () {
				if (phone && video.parentNode) { video.parentNode.removeChild(video); }
			};
			var play = video.play();
			if (play && play.catch) { play.catch(stop); }
			video.addEventListener('error', stop, true);
		});
	}

	/* 9. Popup Maker (holiday / maintenance notice 26980, Night Shift Bot
	   27355), through its jQuery events:
	   - never two popups at once: a popup that wants to open while another
	     is open waits, and opens once that one is closed;
	   - the Night Bot only from 18:00 to 09:30 Bangkok time and all day
	     Sunday (shop closed; client, 27 Nov 2026; checked here in the
	     browser, as pages are cached): in shop hours "preventOpen";
	   - a popup closed once stays closed for the visit (sessionStorage). */
	var jq = window.jQuery;
	if (jq) {
		var NIGHT = 27355; // RASB's "Night Shift Bot" (MCRB's is 8091, MRB's 8558; fixed 0.15.17)
		// Test link: ?nightbot=1 = always night, and the Night Bot always opens
		// (its "closed for this visit" memory is ignored).
		var nightTest = /[?&]nightbot=1(?:&|$)/.test(window.location.search);
		var store = function (id, value) {
			try {
				if (value) { window.sessionStorage.setItem('rasb-pum-closed-' + id, '1'); }
				return window.sessionStorage.getItem('rasb-pum-closed-' + id) === '1';
			} catch (e) { return false; }
		};
		// Bangkok time (UTC+7, no summer time): minutes since midnight and the day.
		var bangkok = function () { return new Date(Date.now() + 7 * 3600 * 1000); };
		var bangkokMinutes = function () { var d = bangkok(); return d.getUTCHours() * 60 + d.getUTCMinutes(); };
		// Night bot: 18:00–09:30 and all day Sunday (shop closed; client, 27 Nov 2026).
		// 0.9.41: the hours come from PHP rasb_night_bot_hours() (RASB.night),
		// the same values as the page texts; 18:00 / 09:30 if missing.
		var toMinutes = function (t, d) { var p = /^(\d{1,2}):(\d{2})$/.exec(String(t || '')); return p ? parseInt(p[1], 10) * 60 + parseInt(p[2], 10) : d; };
		var nightCfg = (window.RASB && window.RASB.night) || {};
		var nightStart = toMinutes(nightCfg.start, 18 * 60);
		var nightEnd = toMinutes(nightCfg.end, 9 * 60 + 30);
		// Party pages (client, 11 Dec 2026): never the scooter night bot.
		var partyPage = document.body.classList.contains('rasb-party');
		var isNight = function () { if (partyPage) { return false; } if (nightTest) { return true; } if (bangkok().getUTCDay() === 0) { return true; } var m = bangkokMinutes(); return m >= nightStart || m < nightEnd; };
		var closed = function (id) { return !(nightTest && id === NIGHT) && store(id); };
		var popupId = function (el) { return parseInt(String(el.id || '').replace('pum-', ''), 10) || 0; };
		var waiting = [];
		var openNow = function (except) {
			return jq('.pum').filter(function () { return this !== except && jq(this).is(':visible'); }).length > 0;
		};
		jq(document).on('pumBeforeOpen', '.pum', function () {
			var el = this;
			var id = popupId(el);
			var stop = closed(id) || (id === NIGHT && !isNight());
			if (!stop && openNow(el)) {
				stop = true;
				if (waiting.indexOf(id) < 0) { waiting.push(id); }
			}
			if (stop) { jq(el).addClass('preventOpen'); }
		});
		jq(document).on('pumAfterClose', '.pum', function () {
			store(popupId(this), true);
			var next = waiting.shift();
			if (next && window.PUM && typeof window.PUM.open === 'function') {
				window.setTimeout(function () {
					if (!closed(next) && !(next === NIGHT && !isNight()) && !openNow(null)) { window.PUM.open(next); }
				}, 600);
			}
		});
	}

	/* 11. Contact page (1024px+): the form column is sticky only when it
	   fits in the window under the sticky header (never cut off). */
	var fit = $('[data-sticky-fit]');
	if (fit) {
		var checkFit = function () {
			var header = $('.site-header');
			var top = (header ? header.getBoundingClientRect().height : 0) + 24;
			var ok = window.matchMedia('(min-width: 1024px)').matches && fit.offsetHeight + top + 24 <= window.innerHeight;
			fit.classList.toggle('is-sticky', ok);
		};
		checkFit();
		window.addEventListener('resize', checkFit, { passive: true });
		window.addEventListener('load', checkFit);
	}

	/* 10. Tracking events for Google Tag Manager: window.dataLayer.push()
	   only (no Google or Meta tag here). One push per click, the link is
	   never delayed. The company's standard names (the same on every
	   website: whatsapp_click, clic_mail, clic_tel,
	   generate_lead_contact_form), generic fields. Every event has
	   click_location (the data-rasb-location of the link / form,
	   "night_bot_popup" in popup 27355, else "other"), page_type and
	   site_lang. No personal data. README: "Tracking events (for GTM)".
	   RASB sends the same 6 events as MRB; quote_click (BTH's "Get a quote")
	   was dropped by client, 30 Nov 2026. */
	function track(event, location, extra) {
		var data = {
			event: event,
			click_location: location || 'other',
			page_type: (cfg.track && cfg.track.page_type) || 'other',
			site_lang: /^th/i.test(document.documentElement.getAttribute('lang') || '') ? 'th' : 'en'
		};
		Object.keys(extra || {}).forEach(function (key) { data[key] = extra[key]; });
		try {
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push(data);
		} catch (err) { /* never stop the click */ }
	}
	// For the board scripts (homepage booking box, bike page box): same event format as MRB.
	window.rasbTrack = track;
	function trackLocation(el) {
		var box = el.closest('[data-rasb-location]');
		if (box) { return box.getAttribute('data-rasb-location'); }
		return el.closest('#pum-27355, #popmake-27355') ? 'night_bot_popup' : 'other';
	}
	function trackBike(el) {
		var named = el.closest('[data-book-name]');
		return named ? named.getAttribute('data-book-name') : ((cfg.track && cfg.track.bike) || '');
	}
	window.dataLayer = window.dataLayer || [];
	// Capture phase: the push happens before any other click handler.
	document.addEventListener('click', function (e) {
		var el = e.target && e.target.closest ? e.target.closest('a[href], button') : null;
		if (!el) { return; }
		var href = el.getAttribute('href') || '';
		var where = trackLocation(el);
		if (el.closest('#popmake-27355 .pum-content, #pum-27355 .pum-content')) {
			track('chatbot_click', 'night_bot_popup', {}); // "Start chatbot booking".
		}
		if (/^(?:https?:)?\/\/(?:www\.)?(?:wa\.me|api\.whatsapp\.com|web\.whatsapp\.com|chat\.whatsapp\.com)(?:\/|\?|$)/i.test(href) || /^whatsapp:/i.test(href)) {
			track('whatsapp_click', where, { bike: trackBike(el) });
		} else if (/^tel:/i.test(href)) {
			track('clic_tel', where, {});
		} else if (/^mailto:/i.test(href)) {
			track('clic_mail', where, {});
		}
	}, true);
	// Forms: after a successful send (the success message is on the page),
	// once; the tracking parameters are then taken out of the address, so a
	// reload does not count the same request again.
	[['rasb-contact-success', 'generate_lead_contact_form'], ['rasb-job-success', 'job_application']].forEach(function (pair) {
		var el = document.getElementById(pair[0]);
		if (!el) { return; }
		var where = (cfg.track && cfg.track.page_type) === 'contact' ? 'contact_page' : 'other';
		if (pair[1] === 'generate_lead_contact_form') {
			track(pair[1], where, { interest: el.getAttribute('data-rasb-interest') || '', bike: el.getAttribute('data-rasb-bike') || '' });
		} else {
			track(pair[1], where, { job_role: el.getAttribute('data-rasb-role') || '' });
		}
		try {
			var url = new URL(window.location.href);
			['rasb_contact', 'rasb_ci', 'rasb_cb', 'rasb_apply', 'rasb_jr'].forEach(function (p) { url.searchParams.delete(p); });
			window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
		} catch (err) { /* old browser: nothing */ }
	});
	/* 12. Social Chat button in Thai (fallback, inc/social-chat.php): on Thai
	   pages window.RASB_CHAT_TH lists the plugin's English texts and their
	   Thai; exactly those strings are swapped inside .qlwapp, also when the
	   plugin draws the button after the page loaded. --------------------- */
	(function () {
		var map = window.RASB_CHAT_TH;
		if (!map || typeof map !== 'object' || !window.MutationObserver) { return; }
		function swap(root) {
			var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
			var node;
			while ((node = walker.nextNode())) {
				var key = node.nodeValue.replace(/\s+/g, ' ').trim();
				if (key && Object.prototype.hasOwnProperty.call(map, key)) {
					node.nodeValue = node.nodeValue.replace(node.nodeValue.trim(), map[key]);
				}
			}
		}
		function run() {
			var boxes = document.querySelectorAll('.qlwapp, #qlwapp');
			for (var i = 0; i < boxes.length; i++) { swap(boxes[i]); }
		}
		run();
		var timer = null;
		new MutationObserver(function () {
			if (timer) { return; }
			timer = setTimeout(function () { timer = null; run(); }, 50);
		}).observe(document.body, { childList: true, subtree: true });
	})();

	/* 13. Header fit (0.9.2). From 900px the row is logo | menu | Book on
	   WhatsApp (EN / TH is in the top bar). The real menu is measured (EN
	   or TH labels, the client's menu): if it does not fit with 40px before the
	   button, the header uses the burger menu (html.nav-burger, main.css)
	   instead of a cramped row. Measured with the full-size (not scrolled)
	   logo, so scrolling never flips it. ------------------------------- */
	(function () {
		var root = document.documentElement;
		var list = document.querySelector('.site-nav__list');
		var cta = document.querySelector('.site-nav__cta');
		var tgl = document.querySelector('.nav-toggle');
		if (!list || !cta || !window.matchMedia) { return; }
		var wide = window.matchMedia('(min-width: 900px)');
		function fit() {
			var was = root.classList.contains('nav-burger');
			var scrolled = root.classList.contains('is-scrolled');
			root.classList.remove('nav-burger');
			var burger = false;
			if (wide.matches) {
				if (scrolled) { root.classList.remove('is-scrolled'); }
				var last = list.lastElementChild;
				burger = list.scrollWidth > list.clientWidth + 1 || !last || cta.getBoundingClientRect().left - last.getBoundingClientRect().right < 40 || cta.getBoundingClientRect().right > list.parentNode.getBoundingClientRect().right + 1;
				if (scrolled) { root.classList.add('is-scrolled'); }
			}
			root.classList.toggle('nav-burger', burger);
			if (was && !burger && tgl) { // Back to the row: close the burger panel.
				tgl.setAttribute('aria-expanded', 'false');
				document.body.classList.remove('nav-open');
			}
		}
		var t = null;
		window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(fit, 80); });
		if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); }
		window.addEventListener('load', fit);
		fit();
	})();

	/* 14. Blog topic chips (0.9.16): filter the post cards on the page by
	   their theme topic (li[data-topic]); no new URLs. Without JS the chips
	   are hidden (.js-only) and every post shows. -------------------------- */
	(function () {
		var chips = document.querySelector('[data-topic-chips]');
		var grid = document.querySelector('.blog-list .post-grid');
		if (!chips || !grid) { return; }
		chips.addEventListener('click', function (e) {
			var btn = e.target.closest('button[data-topic]');
			if (!btn) { return; }
			var topic = btn.getAttribute('data-topic');
			Array.prototype.forEach.call(chips.querySelectorAll('button'), function (b) {
				var on = b === btn;
				b.classList.toggle('is-active', on);
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			Array.prototype.forEach.call(grid.children, function (li) {
				li.hidden = !!topic && li.getAttribute('data-topic') !== topic;
			});
		});
	})();

	/* 15. Headings: a line break point (<wbr>) after a "/" between letters
	   ("TRAVELERS/FOREIGNERS" wraps after the slash on phones, 0.9.25).
	   Display only: the title text is unchanged. ----------------------- */
	(function () {
		var heads = document.querySelectorAll('h1, h2, h3, .blog-featured__title, .post-card__title');
		Array.prototype.forEach.call(heads, function (h) {
			var walker = document.createTreeWalker(h, NodeFilter.SHOW_TEXT, null);
			var nodes = [];
			while (walker.nextNode()) { if (/[^\s\/]\/[^\s\/]/.test(walker.currentNode.nodeValue)) { nodes.push(walker.currentNode); } }
			nodes.forEach(function (node) {
				var parts = node.nodeValue.split(/(\/)(?=[^\s\/])/);
				var frag = document.createDocumentFragment();
				parts.forEach(function (part) {
					frag.appendChild(document.createTextNode(part));
					if (part === '/') { frag.appendChild(document.createElement('wbr')); }
				});
				node.parentNode.replaceChild(frag, node);
			});
		});
	})();

	/* 16. Homepage hero slideshow (0.9.36, client 30 Nov 2026). Desktop
	   (all widths since 0.9.44; was 900px+), never with reduced motion. After the window "load"
	   event (the first photo stays the LCP), the old slider photos are
	   added behind it (decorative: alt "", aria-hidden, lazy); each photo
	   shows 5 s, then a 1 s crossfade, in a loop. Paused while the tab is
	   hidden. A photo not loaded yet is waited for. */
	var slideBox = $('[data-hero-slides]');
	if (slideBox) {
		window.addEventListener('load', function () {
			// 0.9.44 (client, 2 Dec 2026): phones too (was 900px+ only).
			if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
			var first = $('.hero__img', slideBox);
			var list;
			try { list = JSON.parse(slideBox.getAttribute('data-hero-slides')) || []; } catch (e) { return; }
			if (!first || !list.length) { return; }
			var slides = [first];
			list.forEach(function (s) {
				if (!s || !s.src) { return; }
				var img = document.createElement('img');
				img.className = 'hero__img hero__slide';
				img.alt = '';
				img.setAttribute('aria-hidden', 'true');
				img.loading = 'lazy';
				img.decoding = 'async';
				if (s.srcset) { img.srcset = s.srcset; img.sizes = '(max-width: 899px) 92vw, 600px'; }
				img.src = s.src;
				slideBox.appendChild(img);
				slides.push(img);
			});
			if (slides.length < 2) { return; }
			first.classList.add('hero__slide', 'is-active');
			slideBox.classList.add('is-slideshow');
			var current = 0;
			var timer = null;
			var next = function () {
				var n = (current + 1) % slides.length;
				var img = slides[n];
				if (!img.complete || !img.naturalWidth) { return; } // Not loaded yet: try again next time.
				slides.forEach(function (el) { el.classList.remove('is-prev'); });
				slides[current].classList.remove('is-active');
				slides[current].classList.add('is-prev');
				img.classList.add('is-active');
				current = n;
			};
			var start = function () { if (!timer) { timer = window.setInterval(next, 6000); } };
			var stop = function () { if (timer) { window.clearInterval(timer); timer = null; } };
			document.addEventListener('visibilitychange', function () { if (document.hidden) { stop(); } else { start(); } });
			if (!document.hidden) { start(); }
		});
	}
})();

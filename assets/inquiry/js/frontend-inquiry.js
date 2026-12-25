/**
 * Inquiry & Forms — 前台交互。
 *
 * - 表单 AJAX 提交与错误提示（无 JS 时回退 admin-post）
 * - Product Type 联动过滤 GM 产品
 * - Popup 触发器
 * - Consent 门控的访客追踪
 */
(function () {
	'use strict';

	var cfg = window.gmInquiryFront || {};
	var strings = cfg.strings || {};
	var trackCfg = cfg.tracking || {};
	var forms = Array.prototype.slice.call(document.querySelectorAll('[data-gm-inquiry-form]'));
	var consent = { granted: false, provider: trackCfg.consentProvider || 'auto' };
	var ids = { visitor: readCookie('gm_inquiry_vid') || '', session: readCookie('gm_inquiry_sid') || '' };
	var pageViewSent = false;

	function readCookie(name) {
		var match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)'));
		return match ? decodeURIComponent(match[1]) : '';
	}

	function writeCookie(name, value, days) {
		var expires = new Date(Date.now() + days * 864e5).toUTCString();
		document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + expires + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
	}

	function validId(value) {
		return /^[a-f0-9]{32}$/.test(String(value || ''));
	}

	function syncHiddenIds() {
		forms.forEach(function (form) {
			var v = form.querySelector('[data-gm-inquiry-visitor]');
			var s = form.querySelector('[data-gm-inquiry-session]');
			if (v && ids.visitor) {
				v.value = ids.visitor;
			}
			if (s && ids.session) {
				s.value = ids.session;
			}
		});
	}

	function randomId() {
		var bytes = new Uint8Array(16);

		if (window.crypto && window.crypto.getRandomValues) {
			window.crypto.getRandomValues(bytes);
		} else {
			for (var i = 0; i < 16; i++) {
				bytes[i] = Math.floor(Math.random() * 256);
			}
		}

		return Array.prototype.map.call(bytes, function (b) {
			return ('0' + b.toString(16)).slice(-2);
		}).join('');
	}

	function ensureIds() {
		if (!validId(ids.visitor)) {
			ids.visitor = randomId();
			writeCookie('gm_inquiry_vid', ids.visitor, 180);
		}

		if (!validId(ids.session)) {
			ids.session = randomId();
			writeCookie('gm_inquiry_sid', ids.session, 1 / 48);
		}

		attribution = captureAttribution(true);
		syncHiddenIds();
		syncAttribution();
	}

	/* ── Attribution（Google Ads / UTM） ───────────────── */

	var attribution = captureAttribution(false);
	var consentMode = trackCfg.consentMode || 'builtin';

	function captureAttribution(persist) {
		var stored = {};

		try {
			stored = JSON.parse(window.localStorage.getItem('gm_inq_attribution') || '{}') || {};
		} catch (e) {
			stored = {};
		}

		var params = new URLSearchParams(window.location.search);
		var keys = ['gclid', 'gbraid', 'wbraid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
		var changed = false;

		keys.forEach(function (key) {
			var value = params.get(key);

			if (value) {
				stored[key] = value;
				changed = true;
			}
		});

		if (!stored.landing_page) {
			stored.landing_page = window.location.href;
			changed = true;
		}

		if (changed && persist) {
			stored.captured_at = new Date().toISOString();

			try {
				window.localStorage.setItem('gm_inq_attribution', JSON.stringify(stored));
			} catch (e) {
				/* private mode: keep in memory only */
			}
		}

		return stored;
	}

	function syncAttribution() {
		forms.forEach(function (form) {
			form.querySelectorAll('[data-gm-attribution]').forEach(function (input) {
				var key = input.getAttribute('data-gm-attribution');

				if (key && attribution[key]) {
					input.value = attribution[key];
				}
			});
		});
	}

	/* ── Consent banner（无 CMP 时的内置回退） ─────────── */

	function hasCmp() {
		return Boolean(
			readCookie('cookieyes-consent')
			|| readCookie('CookieConsent')
			|| typeof window.cmplz_has_consent === 'function'
			|| (window.Cookiebot && window.Cookiebot.consent)
		);
	}

	function hideConsentBanner() {
		var banner = document.querySelector('.gm-inq-consent-banner');

		document.body.classList.remove('gm-inq-consent-open');

		if (banner) {
			banner.parentNode.removeChild(banner);
		}
	}

	function showConsentBanner() {
		if (document.querySelector('.gm-inq-consent-banner')) {
			return;
		}

		var banner = document.createElement('div');
		banner.className = 'gm-inq-consent-banner';
		banner.setAttribute('role', 'dialog');
		banner.setAttribute('aria-label', 'Cookie consent');

		var text = document.createElement('p');
		text.className = 'gm-inq-consent-banner__text';
		text.textContent = trackCfg.bannerText || 'We use analytics cookies to understand how visitors use this site. You can accept or decline.';

		var actions = document.createElement('div');
		actions.className = 'gm-inq-consent-banner__actions';

		if (cfg.privacyUrl) {
			var link = document.createElement('a');
			link.href = cfg.privacyUrl;
			link.target = '_blank';
			link.rel = 'noopener';
			link.textContent = 'Privacy Policy';
			actions.appendChild(link);
		}

		var decline = document.createElement('button');
		decline.type = 'button';
		decline.className = 'gm-inq-consent-banner__decline';
		decline.textContent = 'Decline';
		decline.addEventListener('click', function () {
			writeCookie('gm_inquiry_consent', 'denied', 30);
			hideConsentBanner();
		});

		var accept = document.createElement('button');
		accept.type = 'button';
		accept.className = 'gm-inq-consent-banner__accept';
		accept.textContent = 'Accept analytics';
		accept.addEventListener('click', function () {
			writeCookie('gm_inquiry_consent', 'granted', 180);
			consent.granted = true;
			hideConsentBanner();
			startTracking();
		});

		actions.appendChild(decline);
		actions.appendChild(accept);
		banner.appendChild(text);
		banner.appendChild(actions);
		document.body.appendChild(banner);
		document.body.classList.add('gm-inq-consent-open');
	}

	function maybeShowConsentBanner() {
		if ('builtin' !== consentMode || 'none' === consent.provider) {
			return;
		}

		if (readCookie('gm_inquiry_consent') || detectConsent() || hasCmp()) {
			return;
		}

		showConsentBanner();
	}

	/* ── Consent ─────────────────────────────────────── */

	function detectConsent() {
		if (consent.provider === 'none') {
			return false;
		}

		if (window.gmInquiryTrackingConsent === true) {
			return true;
		}

		if (readCookie('gm_inquiry_consent') === 'granted') {
			return true;
		}

		if (window.cmplz_has_consent && window.cmplz_has_consent('statistics')) {
			return true;
		}

		if (window.Cookiebot && window.Cookiebot.consent && window.Cookiebot.consent.statistics) {
			return true;
		}

		var cookieYes = readCookie('cookieyes-consent') || '';
		if (/analytics:yes/i.test(cookieYes)) {
			return true;
		}

		var cookieConsent = readCookie('CookieConsent') || '';
		if (cookieConsent) {
			try {
				var parsed = JSON.parse(cookieConsent);
				if (parsed && (parsed.statistics === true || parsed.analytics === true)) {
					return true;
				}
			} catch (e) {
				/* ignore malformed cookie */
			}
		}

		if (window.gmInquiryHasConsent && typeof window.gmInquiryHasConsent === 'function') {
			return window.gmInquiryHasConsent() === true;
		}

		return false;
	}

	function applyConsent() {
		var granted = detectConsent();

		if (granted && !consent.granted) {
			consent.granted = true;
			writeCookie('gm_inquiry_consent', 'granted', 180);
			ensureIds();
			hideConsentBanner();
			startTracking();
		} else if (!granted && consent.granted && trackCfg.stopOnWithdrawal !== false) {
			consent.granted = false;
			writeCookie('gm_inquiry_consent', 'denied', 30);
		}
	}

	function watchConsent() {
		applyConsent();
		maybeShowConsentBanner();

		['cookieyes_consent_update', 'CookiebotOnAccept', 'CookiebotOnDecline', 'cmplz_event_status'].forEach(function (eventName) {
			document.addEventListener(eventName, applyConsent);
		});

		document.addEventListener('gm_inquiry_consent', function (event) {
			var detail = event && event.detail ? event.detail : {};
			if (detail.analytics === true) {
				consent.granted = true;
				writeCookie('gm_inquiry_consent', 'granted', 180);
				ensureIds();
				hideConsentBanner();
				startTracking();
			} else {
				consent.granted = false;
				writeCookie('gm_inquiry_consent', 'denied', 30);
				hideConsentBanner();
			}
		});

		var polls = 0;
		var timer = window.setInterval(function () {
			polls++;
			applyConsent();

			if (consent.granted || polls >= 24) {
				window.clearInterval(timer);
			}
		}, 5000);
	}

	/* ── Tracking ────────────────────────────────────── */

	function startTracking() {
		if (!cfg.restUrl || pageViewSent) {
			return;
		}

		ensureIds();
		pageViewSent = true;
		track('page_view', {});
		setupFormObservers();
	}

	function track(eventType, extra) {
		if (!consent.granted || !cfg.restUrl) {
			return;
		}

		var params = new URLSearchParams(window.location.search);
		var payload = {
			event_type: eventType,
			consent: true,
			visitor_id: ids.visitor,
			session_id: ids.session,
			url: window.location.href,
			page_title: document.title,
			page_type: document.body ? (document.body.className || '').slice(0, 60) : '',
			referrer: document.referrer || '',
			language: navigator.language || '',
			screen: (window.screen ? window.screen.width + 'x' + window.screen.height : ''),
			utm: {
				source: attribution.utm_source || params.get('utm_source') || '',
				medium: attribution.utm_medium || params.get('utm_medium') || '',
				campaign: attribution.utm_campaign || params.get('utm_campaign') || '',
				term: attribution.utm_term || params.get('utm_term') || '',
				content: attribution.utm_content || params.get('utm_content') || '',
				gclid: attribution.gclid || '',
				gbraid: attribution.gbraid || '',
				wbraid: attribution.wbraid || '',
				landing_page: attribution.landing_page || window.location.href
			}
		};

		if (extra) {
			Object.keys(extra).forEach(function (key) {
				payload[key] = extra[key];
			});
		}

		window.fetch(cfg.restUrl + 'event', {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.restNonce || ''
			},
			body: JSON.stringify(payload)
		}).then(function (response) {
			return response.json();
		}).then(function (data) {
			if (data && data.visitor_id) {
				ids.visitor = data.visitor_id;
				ids.session = data.session_id || ids.session;
				syncHiddenIds();
			}
		}).catch(function () {
			/* tracking must never block the form */
		});
	}

	var observed = typeof WeakSet !== 'undefined' ? new WeakSet() : null;

	function setupFormObservers() {
		var observer = null;

		if (typeof IntersectionObserver !== 'undefined') {
			observer = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting && !observed.has(entry.target)) {
						observed.add(entry.target);
						track('form_view', { form_id: entry.target.getAttribute('data-gm-inquiry-form') });
					}
				});
			}, { threshold: 0.25 });
		}

		forms.forEach(function (form) {
			if (observed && !observed.has(form)) {
				if (observer) {
					observer.observe(form);
				} else {
					observed.add(form);
				}
			}
		});
	}

	/* ── 表单提交 ─────────────────────────────────────── */

	function noticeNode(form) {
		return form.querySelector('.gm-inq-form__notice');
	}

	function clearNotice(form) {
		var notice = noticeNode(form);
		if (notice) {
			notice.className = 'gm-inq-form__notice';
			notice.innerHTML = '';
		}
	}

	function showNotice(form, type, message, list) {
		var notice = noticeNode(form);
		if (!notice) {
			return;
		}

		notice.className = 'gm-inq-form__notice is-visible ' + (type === 'success' ? 'is-success' : 'is-error');
		notice.innerHTML = '';

		var p = document.createElement('div');
		p.textContent = message || strings.error || 'Something went wrong.';
		notice.appendChild(p);

		if (list && list.length) {
			var ul = document.createElement('ul');
			list.forEach(function (item) {
				var li = document.createElement('li');
				li.textContent = item;
				ul.appendChild(li);
			});
			notice.appendChild(ul);
		}

		if (type !== 'success') {
			notice.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}
	}

	function setupForm(form) {
		var started = false;

		form.addEventListener('input', function () {
			if (!started) {
				started = true;
				track('form_start', { form_id: form.getAttribute('data-gm-inquiry-form') });
			}
		});

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			clearNotice(form);

			if (!form.checkValidity()) {
				form.reportValidity();
				showNotice(form, 'error', strings.required || 'Please fill in the required fields.');
				track('form_submit_failed', { form_id: form.getAttribute('data-gm-inquiry-form') });
				return;
			}

			var button = form.querySelector('.gm-inq-submit');
			var label = button ? button.querySelector('.gm-inq-submit__label') : null;
			var original = label ? label.textContent : '';

			if (button) {
				button.disabled = true;
			}
			if (label) {
				label.textContent = strings.submitting || 'Sending…';
			}

			var data = new FormData(form);

			window.fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: data
			}).then(function (response) {
				return response.json();
			}).then(function (json) {
				if (json && json.success) {
					var result = json.data || {};
					showNotice(form, 'success', result.message || 'Thank you.');
					form.classList.add('is-submitted');

					var fields = form.querySelector('.gm-inq-form__fields');
					var actions = form.querySelector('.gm-inq-form__actions');
					var consentBox = form.querySelector('.gm-inq-consent');
					var captcha = form.querySelector('[data-gm-inquiry-captcha]');
					if (fields) {
						fields.style.display = 'none';
					}
					if (actions) {
						actions.style.display = 'none';
					}
					if (consentBox) {
						consentBox.style.display = 'none';
					}
					if (captcha) {
						captcha.style.display = 'none';
					}

					track('form_submit_success', { form_id: form.getAttribute('data-gm-inquiry-form') });

					var conversion = {
						event: 'gm_inquiry_submitted',
						inquiry_reference: result.reference || '',
						form_id: form.getAttribute('data-gm-inquiry-form') || '',
						product_type: data.get('product_type') || '',
						gclid: attribution.gclid || '',
						utm_source: attribution.utm_source || '',
						utm_medium: attribution.utm_medium || '',
						utm_campaign: attribution.utm_campaign || ''
					};

					window.dataLayer = window.dataLayer || [];
					window.dataLayer.push(conversion);

					try {
						window.dispatchEvent(new CustomEvent('gmInquirySubmitted', { detail: conversion }));
					} catch (e) {
						/* older browsers */
					}

					if (result.redirect_url && result.after_submit === 'redirect') {
						window.setTimeout(function () {
							window.location.href = result.redirect_url;
						}, 1200);
					}
				} else {
					var error = (json && json.data) || {};
					showNotice(form, 'error', error.message || strings.error, error.errors || []);
					track('form_submit_failed', { form_id: form.getAttribute('data-gm-inquiry-form') });
				}
			}).catch(function () {
				showNotice(form, 'error', strings.error || 'Something went wrong.');
				track('form_submit_failed', { form_id: form.getAttribute('data-gm-inquiry-form') });
			}).then(function () {
				if (button) {
					button.disabled = false;
				}
				if (label) {
					label.textContent = original;
				}
			});
		});
	}

	/* ── 产品类型联动 ─────────────────────────────────── */

	function setupProducts(form) {
		var typeSelect = form.querySelector('[data-gm-inquiry-type]');
		var products = form.querySelector('[data-gm-inquiry-products]');

		if (!products) {
			return;
		}

		function apply() {
			var type = typeSelect ? typeSelect.value : '';

			Array.prototype.forEach.call(products.options, function (option) {
				var match = !type || option.getAttribute('data-type') === type;
				option.hidden = !match;
				option.disabled = !match;
				option.style.display = match ? '' : 'none';

				if (!match) {
					option.selected = false;
				}
			});
		}

		if (typeSelect) {
			typeSelect.addEventListener('change', apply);
		}

		apply();
	}

	/* ── 弹窗 ─────────────────────────────────────────── */

	function openModal(modal) {
		if (!modal) {
			return;
		}

		modal.hidden = false;
		document.body.classList.add('gm-inq-modal-open');
		var first = modal.querySelector('input:not([type="hidden"]):not([name="gm_hp"]), select, textarea');
		if (first) {
			window.setTimeout(function () {
				first.focus();
			}, 60);
		}
	}

	function closeModal(modal) {
		if (!modal) {
			return;
		}

		modal.hidden = true;
		document.body.classList.remove('gm-inq-modal-open');
	}

	function setupModals() {
		document.querySelectorAll('[data-gm-inquiry-open]').forEach(function (trigger) {
			// 修正常见配置错误：把 data-gm-inquiry-open="1" 误填进 Elementor 的链接字段，
			// 会生成 href="http://data-gm-inquiry-open=1"。没有可用 href 时回退到联系页。
			var href = trigger.getAttribute('href') || '';

			if (!href || href.indexOf('data-gm-inquiry-open') !== -1) {
				trigger.setAttribute(
					'href',
					(window.gmInquiryFront && gmInquiryFront.contactUrl) || '/contact-us/'
				);
			}

			trigger.addEventListener('click', function (event) {
				var id = trigger.getAttribute('data-gm-inquiry-open');
				var modal = document.querySelector('[data-gm-inquiry-modal="' + id + '"]');

				if (!modal) {
					return;
				}

				event.preventDefault();
				openModal(modal);
			});
		});

		document.querySelectorAll('[data-gm-inquiry-modal]').forEach(function (modal) {
			modal.querySelectorAll('[data-gm-inquiry-close]').forEach(function (closer) {
				closer.addEventListener('click', function () {
					closeModal(modal);
				});
			});
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				document.querySelectorAll('[data-gm-inquiry-modal]:not([hidden])').forEach(closeModal);
			}
		});
	}

	/* ── 验证码刷新 ───────────────────────────────────── */

	function setupCaptcha(form) {
		var box = form.querySelector('[data-gm-inquiry-captcha]');
		var button = box ? box.querySelector('[data-gm-captcha-refresh]') : null;

		if (!box || !button) {
			return;
		}

		button.addEventListener('click', function () {
			var data = new FormData();
			data.append('action', 'gm_inquiry_captcha');
			data.append('form_id', box.getAttribute('data-form-id') || '');
			data.append('nonce', cfg.captchaNonce || '');

			button.disabled = true;

			window.fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: data
			}).then(function (response) {
				return response.json();
			}).then(function (json) {
				if (json && json.success && json.data) {
					var question = box.querySelector('[data-gm-captcha-question]');
					var token = box.querySelector('[data-gm-captcha-token]');
					var answer = box.querySelector('input[name="gm_captcha_answer"]');

					if (question) {
						question.textContent = json.data.question || '';
					}
					if (token) {
						token.value = json.data.token || '';
					}
					if (answer) {
						answer.value = '';
						answer.focus();
					}
				}
			}).catch(function () {
				/* keep current challenge */
			}).then(function () {
				button.disabled = false;
			});
		});
	}

	/* ── 启动 ─────────────────────────────────────────── */

	function boot() {
		forms.forEach(function (form) {
			setupForm(form);
			setupProducts(form);
			setupCaptcha(form);
		});

		syncHiddenIds();
		syncAttribution();
		setupModals();
		watchConsent();

		if (consent.granted) {
			startTracking();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();

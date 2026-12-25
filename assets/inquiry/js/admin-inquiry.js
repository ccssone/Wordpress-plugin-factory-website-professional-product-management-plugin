/**
 * Inquiry & Forms — 后台交互。
 *
 * 只处理原型页面的局部交互；所有保存仍由服务端重新校验。
 */
(function () {
	'use strict';

	var config = window.gmInquiryAdmin || {};
	var strings = config.strings || {};

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	/* 复制短代码 */
	ready(function () {
		document.querySelectorAll('[data-gm-copy]').forEach(function (node) {
			node.title = 'Click to copy';
			node.addEventListener('click', function () {
				var text = node.getAttribute('data-gm-copy') || node.textContent || '';
				var done = function () {
					var old = node.textContent;
					node.textContent = strings.copied || 'Copied';
					window.setTimeout(function () {
						node.textContent = old;
					}, 1200);
				};

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(done, done);
				} else {
					var area = document.createElement('textarea');
					area.value = text;
					document.body.appendChild(area);
					area.select();
					try {
						document.execCommand('copy');
						done();
					} catch (e) {
						/* noop */
					}
					document.body.removeChild(area);
				}
			});
		});
	});

	/* Form Builder 字段行 */
	ready(function () {
		var tbody = document.querySelector('[data-gm-inq-fields]');
		var addButton = document.querySelector('[data-gm-inq-add-field]');
		var template = document.getElementById('gm-inq-field-row-template');

		if (!tbody || !addButton || !template) {
			return;
		}

		var counter = tbody.querySelectorAll('[data-gm-inq-field-row]').length;

		function nextIndex() {
			return counter++;
		}

		function bindRow(row) {
			var details = row.nextElementSibling;
			var toggle = row.querySelector('[data-gm-inq-toggle-details]');
			var remove = row.querySelector('[data-gm-inq-remove-field]');
			var label = row.querySelector('input[name$="[label]"]');
			var key = row.querySelector('input[name$="[key]"]');

			if (toggle && details) {
				toggle.addEventListener('click', function () {
					details.hidden = !details.hidden;
				});
			}

			if (remove) {
				remove.addEventListener('click', function () {
					if (details) {
						details.parentNode.removeChild(details);
					}
					row.parentNode.removeChild(row);
					renumber();
				});
			}

			if (label && key) {
				label.addEventListener('blur', function () {
					if (key.value.trim() !== '') {
						return;
					}

					key.value = label.value
						.toLowerCase()
						.replace(/[^a-z0-9]+/g, '_')
						.replace(/^_+|_+$/g, '')
						.slice(0, 60);
				});
			}
		}

		function renumber() {
			tbody.querySelectorAll('[data-gm-inq-field-row]').forEach(function (row, index) {
				var cell = row.querySelector('.gm-inq-order');
				if (cell) {
					cell.textContent = String(index + 1);
				}
			});
		}

		addButton.addEventListener('click', function () {
			var index = nextIndex();
			var html = template.innerHTML.replace(/__i__/g, String(index));
			var holder = document.createElement('tbody');
			holder.innerHTML = html.trim();

			while (holder.firstChild) {
				tbody.appendChild(holder.firstChild);
			}

			var rows = tbody.querySelectorAll('[data-gm-inq-field-row]');
			var row = rows[rows.length - 1];

			if (row) {
				bindRow(row);
				var first = row.querySelector('input[name$="[label]"]');
				if (first) {
					first.focus();
				}
			}

			renumber();
		});

		tbody.querySelectorAll('[data-gm-inq-field-row]').forEach(bindRow);
	});

	/* 展示模式 / 提交后行为 / 邮件方式 的显隐 */
	ready(function () {
		var after = document.querySelector('[data-gm-inq-after]');
		var success = document.querySelector('[data-gm-inq-success]');
		var redirect = document.querySelector('[data-gm-inq-redirect]');

		function syncAfter() {
			if (!after) {
				return;
			}

			var value = after.value;
			if (success) {
				success.hidden = value !== 'success_message' && value !== 'thank_you';
			}
			if (redirect) {
				redirect.hidden = value !== 'redirect';
			}
		}

		if (after) {
			after.addEventListener('change', syncAfter);
			syncAfter();
		}

		var method = document.querySelector('[data-gm-inq-mail-method]');
		var smtp = document.querySelector('[data-gm-inq-smtp]');

		function syncMailer() {
			if (!method || !smtp) {
				return;
			}
			smtp.hidden = method.value !== 'smtp';
		}

		if (method) {
			method.addEventListener('change', syncMailer);
			syncMailer();
		}

		/* SMTP 服务商预设：非 custom 时自动填值并锁定 Host/Port/Encryption */
		var preset = document.querySelector('[data-gm-inq-smtp-preset]');
		var host = document.querySelector('[data-gm-inq-smtp-host]');
		var port = document.querySelector('[data-gm-inq-smtp-port]');
		var encryption = document.querySelector('[data-gm-inq-smtp-encryption]');
		var presets = config.smtpPresets || {};

		function syncPreset() {
			if (!preset || !host || !port || !encryption) {
				return;
			}

			var selected = presets[preset.value];

			if (!selected) {
				return;
			}

			var custom = preset.value === 'custom';

			if (!custom) {
				host.value = selected.host || '';
				port.value = String(selected.port || '');
				encryption.value = selected.encryption || 'ssl';
			}

			host.readOnly = !custom;
			port.readOnly = !custom;
			encryption.disabled = !custom;
		}

		if (preset) {
			preset.addEventListener('change', syncPreset);
			syncPreset();
		}
	});
})();

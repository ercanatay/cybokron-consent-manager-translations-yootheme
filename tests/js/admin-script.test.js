'use strict';

/**
 * Tests of the settings screen: real template, real script, simulated browser.
 *
 * Needs jsdom and jquery (see CONTRIBUTING.md). Without them the tests are skipped,
 * unless CYBOCOMA_REQUIRE_DOM_TESTS is set.
 */

const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');

const pluginDir = process.env.CYBOCOMA_TEST_PLUGIN_DIR || path.resolve(__dirname, '../..');
const script = fs.readFileSync(path.join(pluginDir, 'admin/js/admin-script.js'), 'utf8');

let JSDOM;
let jquery;
try {
	({ JSDOM } = require('jsdom'));
	const jqueryDir = path.dirname(require.resolve('jquery/package.json'));
	jquery = fs.readFileSync(path.join(jqueryDir, 'dist/jquery.js'), 'utf8');
} catch (error) {
	if (process.env.CYBOCOMA_REQUIRE_DOM_TESTS) {
		throw error;
	}
}

const options = { skip: JSDOM && jquery ? false : 'jsdom and jquery are not installed' };
const link = 'Read our <a href="%s">Privacy Policy</a>.';

/** Open the settings page with stored custom strings. */
function openPage(customStrings = {}) {
	const html = execFileSync('php', [path.join(__dirname, 'render-settings-page.php'), JSON.stringify(customStrings)], { encoding: 'utf8' });
	const dom = new JSDOM(`<!DOCTYPE html><body>${html}</body>`, { runScripts: 'outside-only', url: 'https://example.test/wp-admin/' });
	const { window } = dom;

	const page = {
		window,
		document: window.document,
		requests: [],
		parsed: [],
		field: (key) => window.document.querySelector(`[name="strings[${key}]"]`),
		preview: (key) => window.document.querySelector(`[data-preview-key="${key}"]`),
		type(key, value) {
			page.field(key).value = value;
			page.field(key).dispatchEvent(new window.Event('input', { bubbles: true }));
		},
		select(id, value) {
			const element = window.document.getElementById(id);
			element.value = value;
			element.dispatchEvent(new window.Event('change', { bubbles: true }));
		},
		/** Text of the open in-page confirmation, or null. */
		question() {
			const overlay = window.document.getElementById('cybocoma-confirm-modal');
			return overlay.classList.contains('show') ? window.document.getElementById('cybocoma-confirm-text').textContent : null;
		},
		answer(accept) {
			assert.ok(page.question(), 'a question is open');
			window.document.querySelector(accept ? '#cybocoma-confirm-submit' : '#cybocoma-confirm-modal .cybocoma-modal-close').click();
			assert.equal(page.question(), null);
		},
		press(element, key, init = {}) {
			element.dispatchEvent(new window.KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...init }));
		}
	};

	// Everything parsed as HTML inside the live document could load images and run handlers.
	const { set, get } = Object.getOwnPropertyDescriptor(window.Element.prototype, 'innerHTML');
	Object.defineProperty(window.Element.prototype, 'innerHTML', {
		configurable: true,
		get,
		set(value) {
			page.parsed.push(String(value));
			set.call(this, value);
		}
	});

	window.scrollTo = () => {};
	window.confirm = () => assert.fail('questions are asked in the page');
	window.cybocomaAdmin = { ajaxUrl: '/ajax', nonce: 'nonce', rtlLanguages: ['ar', 'fa', 'he'], strings: { error: 'Generic error' } };
	window.eval(jquery);
	window.jQuery.fx.off = true;
	window.jQuery.ajax = (request) => page.requests.push(request);
	window.eval(script);

	return new Promise((resolve) => window.jQuery(() => window.setTimeout(() => resolve(page), 0)));
}

function assertInert(page) {
	assert.deepEqual(page.parsed.filter((html) => /onerror|onload|<script>alert/i.test(html)), [], 'value was parsed as HTML in the live document');
	assert.equal(page.document.querySelectorAll('[data-preview-key] :not(a)').length, 0, 'preview holds unexpected elements');
}

const payloads = {
	'encoded image': '&lt;img src=x onerror="window.hacked=1"&gt;',
	'double-encoded image': '&amp;lt;img src=x onerror="window.hacked=1"&amp;gt;',
	'numeric entities': '&#60;img src=x onerror="window.hacked=1"&#62;',
	'plain image': '<img src=x onerror="window.hacked=1">',
	'svg handler': '<svg onload="window.hacked=1"></svg>',
	'script': '<script>alert(1)</script>',
	'image inside a link': '<a href="%s"><img src=x onerror="window.hacked=1">text</a>',
	'link with handler': '<a href="%s" onclick="window.hacked=1" style="color:red">text</a>'
};

for (const [name, payload] of Object.entries(payloads)) {
	for (const key of ['banner_link', 'modal_content_link', 'button_accept', 'modal_content']) {
		test(`preview is inert: ${name} in ${key}, stored and typed`, options, async () => {
			const stored = await openPage({ [key]: payload });
			assertInert(stored);

			const typed = await openPage();
			typed.type(key, payload);
			assertInert(typed);
			for (const anchor of typed.preview(key).querySelectorAll('a')) {
				assert.deepEqual(anchor.getAttributeNames().filter((attribute) => !['href', 'title', 'rel'].includes(attribute)), []);
			}
		});
	}
}

test('fields show stored character references unchanged', options, async () => {
	const value = '&lt;b&gt; &amp; "c"';
	const page = await openPage({ button_accept: value, modal_content: value });
	assert.equal(page.field('button_accept').value, value);
	assert.equal(page.field('modal_content').value, value);
});

test('preview links keep safe addresses only', options, async () => {
	const page = await openPage();
	const cases = {
		'%s': '#',
		'%1$s': '#',
		'https://example.test/a?b=c:d': 'https://example.test/a?b=c:d',
		'mailto:a@example.test': 'mailto:a@example.test',
		'/privacy:policy': '/privacy:policy',
		'javascript:alert(1)': null,
		'JaVaScRiPt:alert(1)': null,
		' java\tscript:alert(1)': null,
		'javascript&colon;alert(1)': null,
		'&#106;avascript:alert(1)': null,
		'data:text/html,x': null,
		'vbscript:x': null
	};
	for (const [href, expected] of Object.entries(cases)) {
		page.type('banner_link', `Read <a href="${href}" title="t">it</a>.`);
		const anchor = page.preview('banner_link').querySelector('a');
		assert.equal(anchor.getAttribute('href'), expected, href);
		assert.equal(anchor.getAttribute('rel'), 'noopener noreferrer');
		assert.equal(page.preview('banner_link').textContent, 'Read it.');
	}
	page.type('banner_link', `100%% private: ${link}`);
	assert.equal(page.preview('banner_link').textContent, '100% private: Read our Privacy Policy.');
});

test('inline validation reports unsafe values', options, async () => {
	const page = await openPage();
	const invalid = (key) => page.field(key).getAttribute('aria-invalid');
	assert.equal(invalid('banner_link'), 'false');

	for (const value of [`100% private: ${link}`, `${link} %s`, 'none', '%2$s', '%d %s', '&lt;i&gt; %s']) {
		page.type('banner_link', value);
		assert.equal(invalid('banner_link'), 'true', value);
	}
	for (const value of [link, link.replace('%s', '%1$s'), `100%% ${link}`]) {
		page.type('banner_link', value);
		assert.equal(invalid('banner_link'), 'false', value);
	}

	page.type('button_accept', '&amp;lt;img src=x&amp;gt;');
	assert.equal(invalid('button_accept'), 'true');
	page.type('button_accept', '100% &amp; 5 &lt; 6');
	assert.equal(invalid('button_accept'), 'false');

	const feedback = page.document.getElementById(page.field('button_accept').getAttribute('aria-describedby'));
	assert.equal(feedback.dataset.key, 'button_accept');
});

test('every tab opens its own panel and all 25 fields are reachable', options, async () => {
	const page = await openPage();
	const tabs = [...page.document.querySelectorAll('.cybocoma-tab')];
	const visible = () => [...page.document.querySelectorAll('.cybocoma-tab-content')].filter((panel) => !panel.hidden);
	const reached = new Set();

	assert.deepEqual(tabs.map((tab) => tab.dataset.tab), ['banner', 'modal', 'categories', 'buttons', 'services']);
	for (const tab of tabs) {
		tab.click();
		assert.deepEqual(visible().map((panel) => panel.id), [`cybocoma-tab-${tab.dataset.tab}`]);
		assert.equal(tab.getAttribute('aria-selected'), 'true');
		visible()[0].querySelectorAll('[name^="strings["]').forEach((field) => reached.add(field.name));
	}
	assert.equal(reached.size, 25);

	page.press(tabs[4], 'Home');
	page.press(tabs[0], 'ArrowLeft');
	assert.equal(page.document.activeElement, tabs[4]);
	assert.deepEqual(visible().map((panel) => panel.id), ['cybocoma-tab-services']);
});

test('a failed scope change keeps the form on the old locale', options, async () => {
	const page = await openPage();
	const scope = page.document.getElementById('cybocoma-scope-locale');
	const hidden = page.document.getElementById('cybocoma-settings-locale');
	const save = page.document.getElementById('cybocoma-save-btn');

	page.select('cybocoma-scope-locale', 'tr_TR');
	assert.equal(save.disabled, true, 'saving waits for the request');
	const [request] = page.requests;
	request.error({ responseJSON: { data: { message: 'Permission denied.' } } });
	request.complete();
	assert.equal(scope.value, 'en_US');
	assert.equal(hidden.value, 'en_US');
	assert.equal(save.disabled, false);
	assert.equal(page.document.getElementById('cybocoma-message').textContent, 'Permission denied.');
});

test('only the latest scope response is used', options, async () => {
	const page = await openPage();
	const respond = (request, locale) => {
		request.success({ success: true, data: { scope: { scopeLocale: locale } } });
		request.complete();
	};
	page.select('cybocoma-scope-locale', 'tr_TR');
	page.select('cybocoma-scope-locale', 'de_DE');
	respond(page.requests[1], 'de_DE');
	respond(page.requests[0], 'tr_TR');
	assert.equal(page.document.getElementById('cybocoma-settings-locale').value, 'de_DE');
	assert.equal(page.document.getElementById('cybocoma-scope-locale').value, 'de_DE');
});

test('unsaved texts are not discarded without confirmation', options, async () => {
	const page = await openPage();
	const scope = page.document.getElementById('cybocoma-scope-locale');
	const language = page.document.getElementById('cybocoma-language');
	page.type('button_accept', 'Mine');

	page.select('cybocoma-scope-locale', 'tr_TR');
	assert.match(page.question(), /unsaved changes/);
	assert.equal(scope.value, 'en_US', 'the select waits for the answer');
	page.answer(false);
	assert.equal(scope.value, 'en_US');

	page.select('cybocoma-language', 'tr');
	assert.match(page.question(), /replaces the customized texts/);
	page.press(page.document.activeElement, 'Escape');
	assert.equal(page.question(), null, 'Escape means no');
	assert.equal(language.value, 'en');
	assert.equal(page.requests.length, 0);
	assert.equal(page.field('button_accept').value, 'Mine');

	page.select('cybocoma-language', 'tr');
	page.answer(true);
	assert.equal(page.requests.length, 1);
	assert.equal(page.requests[0].data.language, 'tr');
	assert.equal(language.value, 'tr');

	page.select('cybocoma-scope-locale', 'tr_TR');
	page.answer(true);
	assert.equal(page.requests.length, 2);
	assert.equal(page.requests[1].data.settings_locale, 'tr_TR');
	assert.equal(scope.value, 'tr_TR');
});

test('reset asks first and is sent only after a yes', options, async () => {
	const page = await openPage({ button_accept: 'Mine' });
	const reset = page.document.getElementById('cybocoma-reset-btn');
	reset.focus();
	reset.click();
	assert.equal(page.document.querySelector('#cybocoma-confirm-modal [role]').getAttribute('role'), 'alertdialog');
	assert.ok(page.document.activeElement.classList.contains('cybocoma-modal-close'), 'the safe answer has focus');

	page.press(page.document.body, 's', { ctrlKey: true });
	assert.equal(page.requests.length, 0, 'the save shortcut is off while a dialog is open');
	page.answer(false);
	assert.equal(page.document.activeElement, reset);
	assert.equal(page.requests.length, 0);

	reset.click();
	page.answer(true);
	assert.equal(page.requests[0].data.action, 'cybocoma_reset_settings');
	assert.equal(reset.disabled, true);
	assert.match(reset.textContent, /Resetting/);
	page.requests[0].complete();
	assert.equal(reset.disabled, false);
	assert.equal(reset.textContent, 'Reset to Default');
});

test('copying asks above the dialog and shows errors inside it', options, async () => {
	const page = await openPage();
	const modal = page.document.getElementById('cybocoma-copy-locale-modal');
	const form = page.document.getElementById('cybocoma-copy-locale-form');
	const submit = () => form.dispatchEvent(new page.window.Event('submit', { bubbles: true, cancelable: true }));
	page.document.getElementById('cybocoma-copy-locale-btn').click();

	submit();
	assert.equal(page.question(), null);
	assert.match(modal.querySelector('[role="alert"]').textContent, /Select a source locale first/);

	page.document.getElementById('cybocoma-copy-source-locale').value = 'tr_TR';
	submit();
	assert.match(page.question(), /overwrite current settings/);
	assert.equal(modal.inert, true);
	page.press(page.document.activeElement, 'Escape');
	assert.ok(modal.classList.contains('show'), 'Escape closes the question only');
	assert.equal(modal.inert, false);

	submit();
	page.answer(true);
	assert.equal(page.requests[0].data.source_locale, 'tr_TR');
	page.requests[0].success({ success: false, data: { message: 'No <b>copy</b>.' } });
	assert.equal(modal.querySelector('[role="alert"]').textContent, 'No <b>copy</b>.');

	// An answer that arrives after the dialog was closed is not shown the next time.
	page.press(page.document.activeElement, 'Escape');
	page.requests[0].success({ success: false, data: { message: 'Late.' } });
	page.document.getElementById('cybocoma-copy-locale-btn').click();
	assert.equal(modal.querySelector('[role="alert"]').textContent, '');
	page.requests[0].success({ success: true, data: { message: 'Done', scope: { scopeLocale: 'en_US' } } });
	assert.ok(!modal.classList.contains('show'));
	assert.equal(page.document.querySelector('.cybocoma-wrap').inert, false);
});

test('import shows the file, rejects other types and confirms another locale', options, async () => {
	const page = await openPage();
	const modal = page.document.getElementById('cybocoma-import-modal');
	const input = page.document.getElementById('cybocoma-import-file');
	const area = modal.querySelector('.cybocoma-file-input-wrapper');
	const alert = modal.querySelector('[role="alert"]');
	const submit = () => page.document.getElementById('cybocoma-import-form').dispatchEvent(new page.window.Event('submit', { bubbles: true, cancelable: true }));
	const choose = (name) => {
		const files = name ? [new page.window.File(['{}'], name)] : [];
		Object.defineProperty(input, 'files', { configurable: true, value: files });
		Object.defineProperty(input, 'value', { configurable: true, writable: true, value: name ? `C:\\fakepath\\${name}` : '' });
		input.dispatchEvent(new page.window.Event('change', { bubbles: true }));
	};
	page.document.getElementById('cybocoma-import-btn').click();

	choose('<img src=x onerror="window.hacked=1">.csv');
	assertInert(page);
	assert.ok(area.classList.contains('is-bad'));
	assert.match(alert.textContent, /Only JSON files/);
	submit();
	assert.equal(page.requests.length, 0);

	choose('export.json');
	assert.ok(area.classList.contains('has-file') && !area.classList.contains('is-bad'));
	assert.equal(modal.querySelector('.cybocoma-file-name').textContent, 'export.json');
	assert.equal(alert.textContent, '');

	const request = () => page.requests[page.requests.length - 1];
	submit();
	assert.equal(request().data.get('confirm_locale'), null);
	request().success({ success: false, data: { code: 'locale_mismatch', message: 'Settings for de_DE. Import anyway?' } });
	request().complete();
	assert.equal(page.question(), 'Settings for de_DE. Import anyway?');
	page.answer(true);
	assert.equal(page.requests.length, 2);
	assert.equal(request().data.get('confirm_locale'), '1');
	request().success({ success: true, data: { scope: { scopeLocale: 'en_US' } } });
	request().complete();
	assert.ok(!modal.classList.contains('show'));
	assert.ok(modal.querySelector('.cybocoma-file-name').hidden);
});

test('status texts of the page follow the form', options, async () => {
	const page = await openPage({ button_accept: 'Mine' });
	const count = (group) => page.document.querySelector(`#cybocoma-tab-btn-${group} .ccm-n`);
	const dirty = page.document.getElementById('cybocoma-dirty');
	const group = page.field('button_accept').closest('.cybocoma-string-group');

	assert.equal(count('banner').hidden, false);
	assert.equal(count('banner').textContent.trim(), '1 customized');
	assert.equal(count('modal').hidden, true);
	assert.equal(page.document.getElementById('cybocoma-stats-bar').getAttribute('aria-valuenow'), '1');
	assert.ok(group.classList.contains('is-custom'));
	assert.equal(dirty.hidden, true);

	group.querySelector('.cybocoma-reset-field').click();
	assert.equal(count('banner').hidden, true);
	assert.ok(!group.classList.contains('is-custom'));
	assert.equal(dirty.hidden, false);
	page.type('button_accept', 'Mine');
	assert.equal(dirty.hidden, true);

	page.field('button_accept').focus();
	assert.ok(page.preview('button_accept').classList.contains('is-live'));
	page.field('button_reject').focus();
	assert.ok(!page.preview('button_accept').classList.contains('is-live'));
});

test('texts and preview get the language and direction of the preset', options, async () => {
	const page = await openPage();
	const areas = () => [page.field('button_accept'), page.field('modal_content'), page.document.getElementById('cybocoma-preview')];
	const check = (lang, dir) => areas().forEach((area) => assert.deepEqual([area.lang, area.dir], [lang, dir]));
	check('en', 'ltr');

	page.select('cybocoma-language', 'ar');
	page.requests[0].success({ success: true, data: { resolvedLanguage: 'ar', translations: { button_accept: 'قبول' } } });
	check('ar', 'rtl');

	page.select('cybocoma-scope-locale', 'de_DE');
	page.answer(true);
	page.requests[1].success({ success: true, data: { scope: { scopeLocale: 'de_DE', resolvedLanguage: 'de' } } });
	check('de', 'ltr');
	assert.equal(page.document.getElementById('cybocoma-scope-current').textContent, 'de_DE');
});

test('search shows matching sections only', options, async () => {
	const page = await openPage();
	const search = page.document.getElementById('cybocoma-search-strings');
	const none = page.document.getElementById('cybocoma-no-results');
	const clear = page.document.getElementById('cybocoma-search-clear');
	const panels = () => [...page.document.querySelectorAll('.cybocoma-tab-content')].filter((panel) => !panel.hidden).map((panel) => panel.id);
	const find = (query) => {
		search.value = query;
		search.dispatchEvent(new page.window.Event('input', { bubbles: true }));
	};

	find('show services');
	assert.deepEqual(panels(), ['cybocoma-tab-buttons']);
	assert.equal(clear.hidden, false);
	find('newsletter');
	assert.deepEqual(panels(), []);
	assert.equal(none.hidden, false);
	clear.click();
	assert.deepEqual(panels(), ['cybocoma-tab-banner']);
	assert.equal(none.hidden, true);
	assert.equal(clear.hidden, true);
	assert.equal(page.document.activeElement, search);
});

test('server messages, health and quality results are shown as text', options, async () => {
	const page = await openPage();
	const html = '<img src=x onerror="window.hacked=1"> %s';
	const quality = { status: 'error', issues: [html], warnings: [html] };
	const health = { status: 'warning', issues: [html], warnings: [html] };
	page.select('cybocoma-scope-locale', 'tr_TR');
	page.requests[0].success({ success: true, data: { scope: {
		scopeLocale: 'tr_TR', quality, health,
		snapshots: [{ id: '1', label: 'manual_save', title: html, created_at: '2026-12-28T11:20:05+00:00' }],
		updater: { status: 'error', statusLabel: html, lastError: html, lastCheckedAt: html }
	} } });
	page.select('cybocoma-scope-locale', 'de_DE');
	page.requests[1].error({ responseJSON: { data: { message: html } } });

	assert.deepEqual(page.parsed.filter((parsed) => /<img/i.test(parsed)), [], 'a message was parsed as HTML');
	assert.equal(page.document.querySelectorAll('.cybocoma-wrap img').length, 1, 'only the logo');
	assert.equal(page.document.querySelectorAll('#cybocoma-quality-report li').length, 2);
	assert.equal(page.document.querySelector('#cybocoma-health-list li').textContent, html);
	assert.equal(page.document.getElementById('cybocoma-message').textContent, html);
	assert.equal(page.document.getElementById('cybocoma-updater-status').className, 'is-err');
	assert.match(page.document.querySelectorAll('#cybocoma-snapshot-select option')[1].textContent, /2026/);
});

test('dialogs are labelled, take focus and close with Escape', options, async () => {
	const page = await openPage();
	for (const [button, overlay] of [['cybocoma-import-btn', 'cybocoma-import-modal'], ['cybocoma-copy-locale-btn', 'cybocoma-copy-locale-modal']]) {
		const trigger = page.document.getElementById(button);
		const modal = page.document.getElementById(overlay);
		const dialog = modal.querySelector('[role="dialog"][aria-modal="true"]');
		assert.ok(page.document.getElementById(dialog.getAttribute('aria-labelledby')).textContent);

		trigger.focus();
		trigger.click();
		assert.ok(modal.classList.contains('show'));
		assert.ok(modal.contains(page.document.activeElement));

		const buttons = modal.querySelectorAll('button');
		buttons[buttons.length - 1].focus();
		page.press(page.document.activeElement, 'Tab');
		assert.equal(page.document.activeElement, modal.querySelector('input, select'));

		page.press(page.document.activeElement, 'Escape');
		assert.ok(!modal.classList.contains('show'));
		assert.equal(page.document.activeElement, trigger);
	}
});

test('default texts show no warnings', options, async () => {
	const page = await openPage();
	assert.equal(page.document.querySelectorAll('.cybocoma-inline-warning, .cybocoma-inline-error').length, 0);
});

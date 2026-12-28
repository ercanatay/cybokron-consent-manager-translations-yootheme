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
		confirms: [],
		confirmAnswer: true,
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
	window.confirm = (message) => {
		page.confirms.push(message);
		return page.confirmAnswer;
	};
	window.cybocomaAdmin = { ajaxUrl: '/ajax', nonce: 'nonce', strings: { error: 'Generic error' } };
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
	page.type('button_accept', 'Mine');
	page.confirmAnswer = false;

	page.select('cybocoma-scope-locale', 'tr_TR');
	assert.equal(page.document.getElementById('cybocoma-scope-locale').value, 'en_US');
	page.select('cybocoma-language', 'tr');
	assert.equal(page.document.getElementById('cybocoma-language').value, 'en');
	assert.equal(page.confirms.length, 2);
	assert.equal(page.requests.length, 0);
	assert.equal(page.field('button_accept').value, 'Mine');

	page.confirmAnswer = true;
	page.select('cybocoma-language', 'tr');
	assert.equal(page.requests.length, 1);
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

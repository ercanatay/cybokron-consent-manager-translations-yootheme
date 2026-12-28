<?php
/**
 * Admin Settings Page Template
 *
 * @package CYBOCOMA_Consent_Translations
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!current_user_can('manage_options')) {
	return;
}

$cybocoma_scope_locale = CYBOCOMA_Options::normalize_locale(get_locale());
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view parameter.
$cybocoma_scope_locale_input = isset($_GET['scope_locale']) && is_scalar($_GET['scope_locale']) ? sanitize_text_field(wp_unslash((string) $_GET['scope_locale'])) : '';
if (CYBOCOMA_Options::is_valid_locale($cybocoma_scope_locale_input)) {
	$cybocoma_scope_locale = CYBOCOMA_Options::normalize_locale($cybocoma_scope_locale_input);
}

$cybocoma_options = CYBOCOMA_Options::get_options($cybocoma_scope_locale);
$cybocoma_enabled = isset($cybocoma_options['enabled']) ? (bool) $cybocoma_options['enabled'] : true;
$cybocoma_current_language = isset($cybocoma_options['language']) ? $cybocoma_options['language'] : 'en';
$cybocoma_custom_strings = isset($cybocoma_options['custom_strings']) && is_array($cybocoma_options['custom_strings']) ? $cybocoma_options['custom_strings'] : [];

$cybocoma_languages = CYBOCOMA_Strings::get_languages();
if (!isset($cybocoma_languages[$cybocoma_current_language])) {
	$cybocoma_current_language = 'en';
}

$cybocoma_scope_locales = CYBOCOMA_Strings::get_supported_wp_locales();
$cybocoma_scope_lookup = array_fill_keys($cybocoma_scope_locales, true);
if (!isset($cybocoma_scope_lookup[$cybocoma_scope_locale])) {
	$cybocoma_scope_locales[] = $cybocoma_scope_locale;
	sort($cybocoma_scope_locales);
}

$cybocoma_detected_language = CYBOCOMA_Strings::detect_language_from_locale($cybocoma_scope_locale);
$cybocoma_effective_language = $cybocoma_current_language === 'auto'
	? $cybocoma_detected_language
	: CYBOCOMA_Strings::resolve_language_code($cybocoma_current_language, false);
$cybocoma_detected_name = CYBOCOMA_Strings::get_auto_language_label($cybocoma_scope_locale);
$cybocoma_string_groups = CYBOCOMA_Strings::get_string_groups();
$cybocoma_translations = CYBOCOMA_Strings::get_translations($cybocoma_effective_language);
$cybocoma_original_strings = CYBOCOMA_Strings::get_string_keys();

$cybocoma_effective_strings = $cybocoma_translations;
foreach ($cybocoma_custom_strings as $cybocoma_key => $cybocoma_value) {
	if ($cybocoma_value !== '') {
		$cybocoma_effective_strings[$cybocoma_key] = $cybocoma_value;
	}
}

$cybocoma_health = CYBOCOMA_Health::build_summary($cybocoma_enabled);
$cybocoma_snapshots = CYBOCOMA_Options::get_snapshots($cybocoma_scope_locale);
$cybocoma_updater = CYBOCOMA_Updater::get_admin_payload();
$cybocoma_update_channel_enabled = isset($cybocoma_updater['enabled']) ? (bool) $cybocoma_updater['enabled'] : true;
$cybocoma_updater_status = isset($cybocoma_updater['status']) ? (string) $cybocoma_updater['status'] : 'idle';
$cybocoma_updater_status_label = !empty($cybocoma_updater['statusLabel'])
	? (string) $cybocoma_updater['statusLabel']
	: CYBOCOMA_Updater::get_status_label($cybocoma_updater_status);

// Class and icon of the updater status. Keep in sync with updaterKinds in admin-script.js.
$cybocoma_updater_kinds = [
	'up_to_date' => ['is-ok', 'yes-alt'],
	'updated' => ['is-ok', 'yes-alt'],
	'update_available' => ['is-new', 'update'],
	'error' => ['is-err', 'warning'],
	'update_failed' => ['is-err', 'warning'],
];
$cybocoma_updater_kind = isset($cybocoma_updater_kinds[$cybocoma_updater_status]) ? $cybocoma_updater_kinds[$cybocoma_updater_status] : ['is-idle', ''];

$cybocoma_text_direction = CYBOCOMA_Strings::is_rtl_language($cybocoma_effective_language) ? 'rtl' : 'ltr';
$cybocoma_preview_keys = ['banner_text', 'banner_link', 'button_accept', 'button_reject', 'button_settings', 'modal_title', 'modal_content', 'modal_content_link', 'modal_accept', 'modal_reject', 'modal_save'];

/**
 * Escape a form value so that the field shows exactly what is stored.
 *
 * esc_attr() leaves existing character references alone, so a stored "&lt;img&gt;"
 * would reach scripts as "<img>". Encoding every ampersand keeps it as text.
 */
$cybocoma_field_value = static function ($cybocoma_text) {
	return htmlspecialchars((string) $cybocoma_text, ENT_QUOTES, 'UTF-8', true);
};

/**
 * Print the effective text of a key as preview text.
 */
$cybocoma_preview_text = static function ($cybocoma_key) use ($cybocoma_effective_strings) {
	echo esc_html(isset($cybocoma_effective_strings[$cybocoma_key]) ? $cybocoma_effective_strings[$cybocoma_key] : '');
};

/**
 * Print a privacy link string for the preview, with "#" in place of the URL.
 */
$cybocoma_preview_link = static function ($cybocoma_key) use ($cybocoma_effective_strings) {
	$cybocoma_text = isset($cybocoma_effective_strings[$cybocoma_key]) ? (string) $cybocoma_effective_strings[$cybocoma_key] : '';
	echo wp_kses(strtr($cybocoma_text, ['%%' => '%', '%1$s' => '#', '%s' => '#']), CYBOCOMA_Strings::get_allowed_html());
};

/**
 * Print an icon of the sprite at the top of the page.
 */
$cybocoma_icon = static function ($cybocoma_name, $cybocoma_size = 18, $cybocoma_class = '') {
	printf(
		'<svg class="%1$s" width="%2$d" height="%2$d" aria-hidden="true" focusable="false"><use href="#cybocoma-icon-%3$s"></use></svg>',
		esc_attr(trim('ccm-i ' . $cybocoma_class)),
		(int) $cybocoma_size,
		esc_attr($cybocoma_name)
	);
};
?>

<div id="cybocoma-app">
	<?php // Dashicons paths. SVG sprite for this template and admin-script.js. ?>
	<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
		<symbol id="cybocoma-icon-arrow-down" viewBox="0 0 20 20"><path d="M15 8l-4.03 6L7 8h8z"/></symbol>
		<symbol id="cybocoma-icon-backup" viewBox="0 0 20 20"><path d="M13.65 2.88c3.93 2.01 5.48 6.84 3.47 10.77s-6.83 5.48-10.77 3.47c-1.87-.96-3.2-2.56-3.86-4.4l1.64-1.03c.45 1.57 1.52 2.95 3.08 3.76 3.01 1.54 6.69.35 8.23-2.66 1.55-3.01.36-6.69-2.65-8.24C9.78 3.01 6.1 4.2 4.56 7.21l1.88.97-4.95 3.08-.39-5.82 1.78.91C4.9 2.4 9.75.89 13.65 2.88zm-4.36 7.83C9.11 10.53 9 10.28 9 10c0-.07.03-.12.04-.19h-.01L10 5l.97 4.81L14 13l-4.5-2.12.02-.02c-.08-.04-.16-.09-.23-.15z"/></symbol>
		<symbol id="cybocoma-icon-dismiss" viewBox="0 0 20 20"><path d="M10 2c4.42 0 8 3.58 8 8s-3.58 8-8 8-8-3.58-8-8 3.58-8 8-8zm5 11l-3-3 3-3-2-2-3 3-3-3-2 2 3 3-3 3 2 2 3-3 3 3z"/></symbol>
		<symbol id="cybocoma-icon-download" viewBox="0 0 20 20"><path d="M14.01 4v6h2V2H4v8h2.01V4h8zm-2 2v6h3l-5 6-5-6h3V6h4z"/></symbol>
		<symbol id="cybocoma-icon-hidden" viewBox="0 0 20 20"><path d="M17.3 3.3c-.4-.4-1.1-.4-1.6 0l-2.4 2.4c-1.1-.4-2.2-.6-3.3-.6-3.8.1-7.2 2.1-9 5.4.2.4.5.8.8 1.2.8 1.1 1.8 2 2.9 2.7L3 16.1c-.4.4-.5 1.1 0 1.6.4.4 1.1.5 1.6 0L17.3 4.9c.4-.5.4-1.2 0-1.6zm-10.6 9l-1.3 1.3c-1.2-.7-2.3-1.7-3.1-2.9C3.5 9 5.1 7.8 7 7.2c-1.3 1.4-1.4 3.6-.3 5.1zM10.1 9c-.5-.5-.4-1.3.1-1.8.5-.4 1.2-.4 1.7 0L10.1 9zm8.2.5c-.5-.7-1.1-1.4-1.8-1.9l-1 1c.8.6 1.5 1.3 2.1 2.2C15.9 13.4 13 15 9.9 15h-.8l-1 1c.7-.1 1.3 0 1.9 0 3.3 0 6.4-1.6 8.3-4.3.3-.4.5-.8.8-1.2-.3-.3-.5-.7-.8-1zM14 10l-4 4c2.2 0 4-1.8 4-4z"/></symbol>
		<symbol id="cybocoma-icon-no-alt" viewBox="0 0 20 20"><path d="M14.95 6.46L11.41 10l3.54 3.54-1.41 1.41L10 11.42l-3.53 3.53-1.42-1.42L8.58 10 5.05 6.47l1.42-1.42L10 8.58l3.54-3.53z"/></symbol>
		<symbol id="cybocoma-icon-search" viewBox="0 0 20 20"><path d="M12.14 4.18c1.87 1.87 2.11 4.75.72 6.89.12.1.22.21.36.31.2.16.47.36.81.59.34.24.56.39.66.47.42.31.73.57.94.78.32.32.6.65.84 1 .25.35.44.69.59 1.04.14.35.21.68.18 1-.02.32-.14.59-.36.81s-.49.34-.81.36c-.31.02-.65-.04-.99-.19-.35-.14-.7-.34-1.04-.59-.35-.24-.68-.52-1-.84-.21-.21-.47-.52-.77-.93-.1-.13-.25-.35-.47-.66-.22-.32-.4-.57-.56-.78-.16-.2-.29-.35-.44-.5-2.07 1.09-4.69.76-6.44-.98-2.14-2.15-2.14-5.64 0-7.78 2.15-2.15 5.63-2.15 7.78 0zm-1.41 6.36c1.36-1.37 1.36-3.58 0-4.95-1.37-1.37-3.59-1.37-4.95 0-1.37 1.37-1.37 3.58 0 4.95 1.36 1.37 3.58 1.37 4.95 0z"/></symbol>
		<symbol id="cybocoma-icon-translation" viewBox="0 0 20 20"><path d="M11 7H9.49c-.63 0-1.25.3-1.59.7L7 5H4.13l-2.39 7h1.69l.74-2H7v4H2c-1.1 0-2-.9-2-2V5c0-1.1.9-2 2-2h7c1.1 0 2 .9 2 2v2zM6.51 9H4.49l1-2.93zM10 8h7c1.1 0 2 .9 2 2v7c0 1.1-.9 2-2 2h-7c-1.1 0-2-.9-2-2v-7c0-1.1.9-2 2-2zm7.25 5v-1.08h-3.17V9.75h-1.16v2.17H9.75V13h1.28c.11.85.56 1.85 1.28 2.62-.87.36-1.89.62-2.31.62-.01.02.22.97.2 1.46.84 0 2.21-.5 3.28-1.15 1.09.65 2.48 1.15 3.34 1.15-.02-.49.2-1.44.2-1.46-.43 0-1.49-.27-2.38-.63.7-.77 1.14-1.77 1.25-2.61h1.36zm-3.81 1.93c-.5-.46-.85-1.13-1.01-1.93h2.09c-.17.8-.51 1.47-1 1.93l-.04.03s-.03-.02-.04-.03z"/></symbol>
		<symbol id="cybocoma-icon-undo" viewBox="0 0 20 20"><path d="M12 5H7V2L1 6l6 4V7h5c2.2 0 4 1.8 4 4s-1.8 4-4 4H7v2h5c3.3 0 6-2.7 6-6s-2.7-6-6-6z"/></symbol>
		<symbol id="cybocoma-icon-update" viewBox="0 0 20 20"><path d="M10.2 3.28c3.53 0 6.43 2.61 6.92 6h2.08l-3.5 4-3.5-4h2.32c-.45-1.97-2.21-3.45-4.32-3.45-1.45 0-2.73.71-3.54 1.78L4.95 5.66C6.23 4.2 8.11 3.28 10.2 3.28zm-.4 13.44c-3.52 0-6.43-2.61-6.92-6H.8l3.5-4c1.17 1.33 2.33 2.67 3.5 4H5.48c.45 1.97 2.21 3.45 4.32 3.45 1.45 0 2.73-.71 3.54-1.78l1.71 1.95c-1.28 1.46-3.15 2.38-5.25 2.38z"/></symbol>
		<symbol id="cybocoma-icon-upload" viewBox="0 0 20 20"><path d="M8 14V8H5l5-6 5 6h-3v6H8zm-2 2v-6H4v8h12.01v-8H14v6H6z"/></symbol>
		<symbol id="cybocoma-icon-warning" viewBox="0 0 20 20"><path d="M10 2c4.42 0 8 3.58 8 8s-3.58 8-8 8-8-3.58-8-8 3.58-8 8-8zm1.13 9.38l.35-6.46H8.52l.35 6.46h2.26zm-.09 3.36c.24-.23.37-.55.37-.96 0-.42-.12-.74-.36-.97s-.59-.35-1.06-.35-.82.12-1.07.35-.37.55-.37.97c0 .41.13.73.38.96.26.23.61.34 1.06.34s.8-.11 1.05-.34z"/></symbol>
		<symbol id="cybocoma-icon-yes-alt" viewBox="0 0 20 20"><path d="M10 2c-4.42 0-8 3.58-8 8s3.58 8 8 8 8-3.58 8-8-3.58-8-8-8zm-.615 12.66h-1.34l-3.24-4.54 1.34-1.25 2.57 2.4 5.14-5.93 1.34.94-5.81 8.38z"/></symbol>
	</svg>

	<div class="cybocoma-wrap">
		<div class="cybocoma-header">
			<img src="<?php echo esc_url(CYBOCOMA_PLUGIN_URL . 'assets/images/icon-64-white.png'); ?>" alt="" width="40" height="40" class="cybocoma-header-icon">
			<div>
				<h1><?php esc_html_e('Cybokron Consent Manager Translations for YOOtheme Pro', 'cybokron-consent-manager-translations-yootheme'); ?></h1>
				<p><?php esc_html_e('Locale-aware consent translation management with live preview, health checks, and rollback snapshots.', 'cybokron-consent-manager-translations-yootheme'); ?></p>
			</div>
		</div>

		<div id="cybocoma-message" class="cybocoma-message" role="status" aria-live="polite"></div>

		<form id="cybocoma-settings-form" method="post">
			<input type="hidden" id="cybocoma-settings-locale" name="settings_locale" value="<?php echo esc_attr($cybocoma_scope_locale); ?>">
			<input type="hidden" name="enabled" value="0">
			<input type="hidden" name="update_channel_enabled" value="0">

			<div class="cybocoma-top-bar">
				<div class="cybocoma-language-select">
					<label for="cybocoma-scope-locale"><?php esc_html_e('Settings Locale Scope:', 'cybokron-consent-manager-translations-yootheme'); ?></label>
					<span class="ccm-sel">
						<select id="cybocoma-scope-locale" name="scope_locale">
							<?php foreach ($cybocoma_scope_locales as $cybocoma_locale_option) : ?>
								<option value="<?php echo esc_attr($cybocoma_locale_option); ?>" <?php selected($cybocoma_scope_locale, $cybocoma_locale_option); ?>>
									<?php echo esc_html(CYBOCOMA_Strings::get_locale_label($cybocoma_locale_option)); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<?php $cybocoma_icon('arrow-down', 18, 'chev'); ?>
					</span>
				</div>

				<div class="cybocoma-language-select">
					<label for="cybocoma-language"><?php esc_html_e('Language Preset:', 'cybokron-consent-manager-translations-yootheme'); ?></label>
					<span class="ccm-sel">
						<select id="cybocoma-language" name="language" aria-describedby="cybocoma-scope-help">
							<?php foreach ($cybocoma_languages as $cybocoma_code => $cybocoma_name) : ?>
								<option value="<?php echo esc_attr($cybocoma_code); ?>" <?php selected($cybocoma_current_language, $cybocoma_code); ?>>
									<?php
									if ($cybocoma_code === 'auto') {
										printf('%s -> %s', esc_html($cybocoma_name), esc_html($cybocoma_detected_name));
									} else {
										echo esc_html($cybocoma_name) . ' (' . esc_html(strtoupper($cybocoma_code)) . ')';
									}
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<?php $cybocoma_icon('arrow-down', 18, 'chev'); ?>
					</span>
					<small class="cybocoma-help-text" id="cybocoma-scope-help">
						<?php
						/* translators: %s WordPress locale code */
						printf(esc_html__('Scope locale: %s', 'cybokron-consent-manager-translations-yootheme'), '<strong id="cybocoma-scope-current">' . esc_html($cybocoma_scope_locale) . '</strong>');
						?>
					</small>
				</div>

				<label class="sw-l cybocoma-toggle" for="cybocoma-enabled">
					<span><?php esc_html_e('Enable Translations:', 'cybokron-consent-manager-translations-yootheme'); ?></span>
					<span class="cybocoma-switch">
						<input type="checkbox" role="switch" id="cybocoma-enabled" name="enabled" value="1" <?php checked($cybocoma_enabled); ?>>
						<span class="cybocoma-switch-slider" aria-hidden="true"></span>
					</span>
				</label>
			</div>

			<div class="ccm-bench">
				<div class="ccm-edit">
					<div
						class="cybocoma-tabs"
						role="tablist"
						aria-orientation="horizontal"
						aria-label="<?php esc_attr_e('Translation sections', 'cybokron-consent-manager-translations-yootheme'); ?>"
					>
						<?php foreach ($cybocoma_string_groups as $cybocoma_group_id => $cybocoma_group) :
							$cybocoma_is_active = $cybocoma_group_id === 'banner';
							?>
							<button
								type="button"
								id="cybocoma-tab-btn-<?php echo esc_attr($cybocoma_group_id); ?>"
								class="cybocoma-tab<?php echo $cybocoma_is_active ? ' active' : ''; ?>"
								data-tab="<?php echo esc_attr($cybocoma_group_id); ?>"
								role="tab"
								aria-selected="<?php echo $cybocoma_is_active ? 'true' : 'false'; ?>"
								aria-controls="cybocoma-tab-<?php echo esc_attr($cybocoma_group_id); ?>"
								tabindex="<?php echo esc_attr($cybocoma_is_active ? '0' : '-1'); ?>"
							><?php echo esc_html($cybocoma_group['label']); ?><b class="ccm-n" hidden><span class="ccm-n-value"></span><span class="screen-reader-text"> <?php esc_html_e('customized', 'cybokron-consent-manager-translations-yootheme'); ?></span></b></button>
						<?php endforeach; ?>
					</div>

					<div class="cybocoma-search-bar">
						<div class="cybocoma-search-wrapper">
							<?php $cybocoma_icon('search'); ?>
							<input type="text" id="cybocoma-search-strings" class="cybocoma-search-input" aria-label="<?php esc_attr_e('Search translation strings', 'cybokron-consent-manager-translations-yootheme'); ?>" placeholder="<?php esc_attr_e('Search translation strings...', 'cybokron-consent-manager-translations-yootheme'); ?>">
							<button type="button" id="cybocoma-search-clear" class="cybocoma-search-clear" aria-label="<?php esc_attr_e('Clear search', 'cybokron-consent-manager-translations-yootheme'); ?>" hidden><?php $cybocoma_icon('no-alt', 20); ?></button>
						</div>
						<div class="cybocoma-stats-info">
							<div class="cybocoma-stats-bar" id="cybocoma-stats-bar" role="progressbar" aria-labelledby="cybocoma-stats-text" aria-valuemin="0" aria-valuemax="<?php echo esc_attr((string) count($cybocoma_original_strings)); ?>" aria-valuenow="0">
								<div class="cybocoma-stats-fill" id="cybocoma-stats-bar-fill" style="width:0"></div>
							</div>
							<span class="cybocoma-stats-text" id="cybocoma-stats-text"></span>
						</div>
					</div>

					<div id="cybocoma-no-results" class="cybocoma-no-results" role="status" hidden>
						<?php esc_html_e('No matching strings found.', 'cybokron-consent-manager-translations-yootheme'); ?>
					</div>

					<?php foreach ($cybocoma_string_groups as $cybocoma_group_id => $cybocoma_group) :
						$cybocoma_is_active = $cybocoma_group_id === 'banner';
						?>
						<div
							id="cybocoma-tab-<?php echo esc_attr($cybocoma_group_id); ?>"
							class="cybocoma-tab-content<?php echo $cybocoma_is_active ? ' active' : ''; ?>"
							role="tabpanel"
							aria-labelledby="cybocoma-tab-btn-<?php echo esc_attr($cybocoma_group_id); ?>"
							aria-hidden="<?php echo esc_attr($cybocoma_is_active ? 'false' : 'true'); ?>"
							<?php if (!$cybocoma_is_active) : ?>
								hidden
							<?php endif; ?>
						>
							<div class="cybocoma-category-header">
								<span class="cybocoma-category-icon" aria-hidden="true"><?php echo esc_html(strtoupper(substr($cybocoma_group_id, 0, 1))); ?></span>
								<h2>
									<?php
									/* translators: %s: name of a string group, such as "Banner". */
									printf(esc_html__('%s Strings', 'cybokron-consent-manager-translations-yootheme'), esc_html($cybocoma_group['label']));
									?>
								</h2>
							</div>

							<?php foreach ($cybocoma_group['keys'] as $cybocoma_key) :
								$cybocoma_original = isset($cybocoma_original_strings[$cybocoma_key]) ? $cybocoma_original_strings[$cybocoma_key] : '';
								$cybocoma_value = isset($cybocoma_effective_strings[$cybocoma_key]) ? $cybocoma_effective_strings[$cybocoma_key] : '';
								$cybocoma_preset = isset($cybocoma_translations[$cybocoma_key]) ? $cybocoma_translations[$cybocoma_key] : '';
								$cybocoma_label = CYBOCOMA_Strings::get_key_label($cybocoma_key);
								$cybocoma_has_placeholder = CYBOCOMA_Strings::has_placeholder($cybocoma_key);
								$cybocoma_is_long = strlen($cybocoma_original) > 100;
								$cybocoma_description = ($cybocoma_has_placeholder ? 'cybocoma-note-' . $cybocoma_key . ' ' : '') . 'cybocoma-feedback-' . $cybocoma_key;
								?>
								<div class="cybocoma-string-group" data-key="<?php echo esc_attr($cybocoma_key); ?>">
									<div class="ccm-l">
										<label class="cybocoma-string-label" for="cybocoma-string-<?php echo esc_attr($cybocoma_key); ?>"><?php echo esc_html($cybocoma_label); ?></label>
										<?php if (!in_array($cybocoma_key, $cybocoma_preview_keys, true)) : ?>
											<span class="ccm-np"><?php $cybocoma_icon('hidden', 16); ?><?php esc_html_e('Not in preview', 'cybokron-consent-manager-translations-yootheme'); ?></span>
										<?php endif; ?>
									</div>

									<div class="cybocoma-original">
										<strong><?php esc_html_e('Original:', 'cybokron-consent-manager-translations-yootheme'); ?></strong>
										<span lang="en" dir="ltr"><?php echo wp_kses(str_replace('%s', '<code>%s</code>', esc_html($cybocoma_original)), ['code' => []]); ?></span>
									</div>

									<div class="ccm-c">
										<?php if ($cybocoma_is_long) : ?>
											<textarea
												id="cybocoma-string-<?php echo esc_attr($cybocoma_key); ?>"
												name="strings[<?php echo esc_attr($cybocoma_key); ?>]"
												class="cybocoma-input cybocoma-textarea"
												lang="<?php echo esc_attr($cybocoma_effective_language); ?>"
												dir="<?php echo esc_attr($cybocoma_text_direction); ?>"
												data-key="<?php echo esc_attr($cybocoma_key); ?>"
												data-original-length="<?php echo esc_attr(strlen($cybocoma_original)); ?>"
												data-preset="<?php echo $cybocoma_field_value($cybocoma_preset); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by htmlspecialchars(). ?>"
												aria-describedby="<?php echo esc_attr($cybocoma_description); ?>"
												placeholder="<?php esc_attr_e('Enter translation...', 'cybokron-consent-manager-translations-yootheme'); ?>"
											><?php echo esc_textarea($cybocoma_value); ?></textarea>
										<?php else : ?>
											<input
												type="text"
												id="cybocoma-string-<?php echo esc_attr($cybocoma_key); ?>"
												name="strings[<?php echo esc_attr($cybocoma_key); ?>]"
												class="cybocoma-input"
												lang="<?php echo esc_attr($cybocoma_effective_language); ?>"
												dir="<?php echo esc_attr($cybocoma_text_direction); ?>"
												value="<?php echo $cybocoma_field_value($cybocoma_value); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by htmlspecialchars(). ?>"
												data-key="<?php echo esc_attr($cybocoma_key); ?>"
												data-original-length="<?php echo esc_attr(strlen($cybocoma_original)); ?>"
												data-preset="<?php echo $cybocoma_field_value($cybocoma_preset); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by htmlspecialchars(). ?>"
												aria-describedby="<?php echo esc_attr($cybocoma_description); ?>"
												placeholder="<?php esc_attr_e('Enter translation...', 'cybokron-consent-manager-translations-yootheme'); ?>"
											>
										<?php endif; ?>

										<div class="cybocoma-field-tools">
											<span class="cybocoma-field-metrics" data-key="<?php echo esc_attr($cybocoma_key); ?>"></span>
											<button type="button" class="cybocoma-btn-link cybocoma-reset-field" data-key="<?php echo esc_attr($cybocoma_key); ?>">
												<?php $cybocoma_icon('undo', 16); ?><span><?php esc_html_e('Reset Field', 'cybokron-consent-manager-translations-yootheme'); ?></span><span class="screen-reader-text">: <?php echo esc_html($cybocoma_label); ?></span>
											</button>
										</div>

										<?php if ($cybocoma_has_placeholder) : ?>
											<p class="cybocoma-placeholder-note" id="cybocoma-note-<?php echo esc_attr($cybocoma_key); ?>">
												<?php
												printf(
													/* translators: 1: %s placeholder token, 2: %1$s placeholder token, 3: escaped percent sign. */
													esc_html__('Keep %1$s or %2$s in your translation. It will be replaced with the Privacy Policy URL. Write a literal percent sign as %3$s.', 'cybokron-consent-manager-translations-yootheme'),
													'<code>%s</code>',
													'<code>%1$s</code>',
													'<code>%%</code>'
												);
												?>
											</p>
										<?php endif; ?>

										<p class="cybocoma-inline-feedback" id="cybocoma-feedback-<?php echo esc_attr($cybocoma_key); ?>" data-key="<?php echo esc_attr($cybocoma_key); ?>"></p>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<aside class="cybocoma-preview-panel" id="cybocoma-preview-panel" aria-labelledby="cybocoma-preview-title">
					<h2 id="cybocoma-preview-title"><?php esc_html_e('Live Preview', 'cybokron-consent-manager-translations-yootheme'); ?></h2>
					<p class="description"><?php esc_html_e('Text preview. Your site uses its own YOOtheme styles.', 'cybokron-consent-manager-translations-yootheme'); ?></p>
					<div class="pv" id="cybocoma-preview" lang="<?php echo esc_attr($cybocoma_effective_language); ?>" dir="<?php echo esc_attr($cybocoma_text_direction); ?>">
						<div class="cybocoma-preview-banner">
							<p data-preview-key="banner_text"><?php $cybocoma_preview_text('banner_text'); ?></p>
							<p class="cybocoma-preview-link" data-preview-key="banner_link"><?php $cybocoma_preview_link('banner_link'); ?></p>
							<div class="cybocoma-preview-actions">
								<span class="pv-b is-p" data-preview-key="button_accept"><?php $cybocoma_preview_text('button_accept'); ?></span>
								<span class="pv-b" data-preview-key="button_reject"><?php $cybocoma_preview_text('button_reject'); ?></span>
								<span class="pv-b" data-preview-key="button_settings"><?php $cybocoma_preview_text('button_settings'); ?></span>
							</div>
						</div>
						<div class="cybocoma-preview-modal">
							<h3 data-preview-key="modal_title"><?php $cybocoma_preview_text('modal_title'); ?></h3>
							<p data-preview-key="modal_content"><?php $cybocoma_preview_text('modal_content'); ?></p>
							<p class="cybocoma-preview-link" data-preview-key="modal_content_link"><?php $cybocoma_preview_link('modal_content_link'); ?></p>
							<div class="cybocoma-preview-actions">
								<span class="pv-b is-p" data-preview-key="modal_accept"><?php $cybocoma_preview_text('modal_accept'); ?></span>
								<span class="pv-b" data-preview-key="modal_reject"><?php $cybocoma_preview_text('modal_reject'); ?></span>
								<span class="pv-b" data-preview-key="modal_save"><?php $cybocoma_preview_text('modal_save'); ?></span>
							</div>
						</div>
					</div>
				</aside>
			</div>

			<div class="cybocoma-footer">
				<button type="submit" id="cybocoma-save-btn" class="button button-primary"><span><?php esc_html_e('Save Changes', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
				<p class="ccm-dirty" id="cybocoma-dirty" hidden><i aria-hidden="true"></i><?php esc_html_e('Unsaved changes', 'cybokron-consent-manager-translations-yootheme'); ?></p>
				<button type="button" id="cybocoma-reset-btn" class="button is-danger"><span><?php esc_html_e('Reset to Default', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
			</div>

			<div class="ccm-tools">
				<section id="cybocoma-health-panel" class="ccm-card cybocoma-health cybocoma-health-<?php echo esc_attr($cybocoma_health['status']); ?>" aria-labelledby="cybocoma-health-title">
					<h2 id="cybocoma-health-title"><?php esc_html_e('Compatibility Health', 'cybokron-consent-manager-translations-yootheme'); ?></h2>
					<p class="description"><?php esc_html_e('Monitors compatibility with YOOtheme consent source strings.', 'cybokron-consent-manager-translations-yootheme'); ?></p>
					<ul class="cybocoma-health-list" id="cybocoma-health-list">
						<?php foreach ($cybocoma_health['issues'] as $cybocoma_issue) : ?>
							<li class="cybocoma-health-issue"><?php $cybocoma_icon('dismiss', 20); ?><span><?php echo esc_html($cybocoma_issue); ?></span></li>
						<?php endforeach; ?>
						<?php foreach ($cybocoma_health['warnings'] as $cybocoma_warning) : ?>
							<li class="cybocoma-health-warning"><?php $cybocoma_icon('warning', 20); ?><span><?php echo esc_html($cybocoma_warning); ?></span></li>
						<?php endforeach; ?>
						<?php if (empty($cybocoma_health['issues']) && empty($cybocoma_health['warnings'])) : ?>
							<li class="cybocoma-health-ok"><?php $cybocoma_icon('yes-alt', 20); ?><span><?php esc_html_e('No compatibility issues reported.', 'cybokron-consent-manager-translations-yootheme'); ?></span></li>
						<?php endif; ?>
					</ul>
					<div id="cybocoma-quality-report" class="cybocoma-quality-report" aria-live="polite"></div>
					<div class="ccm-acts">
						<button type="button" id="cybocoma-health-btn" class="button"><span><?php esc_html_e('Run Health Check', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
						<button type="button" id="cybocoma-quality-btn" class="button"><span><?php esc_html_e('Run QA Check', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
					</div>
				</section>

				<section class="ccm-card" aria-labelledby="cybocoma-data-title">
					<h2 id="cybocoma-data-title"><?php esc_html_e('Data', 'cybokron-consent-manager-translations-yootheme'); ?></h2>
					<div class="ccm-acts">
						<button type="button" id="cybocoma-import-btn" class="button"><?php $cybocoma_icon('upload'); ?><span><?php esc_html_e('Import', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
						<button type="button" id="cybocoma-export-btn" class="button"><?php $cybocoma_icon('download'); ?><span><?php esc_html_e('Export', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
						<button type="button" id="cybocoma-copy-locale-btn" class="button"><?php $cybocoma_icon('translation'); ?><span><?php esc_html_e('Copy From Locale', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
					</div>
					<div class="cybocoma-snapshot-tools">
						<label for="cybocoma-snapshot-select"><?php esc_html_e('Snapshots:', 'cybokron-consent-manager-translations-yootheme'); ?></label>
						<span class="ccm-sel">
							<select id="cybocoma-snapshot-select">
								<option value=""><?php esc_html_e('Select a snapshot', 'cybokron-consent-manager-translations-yootheme'); ?></option>
								<?php foreach ($cybocoma_snapshots as $cybocoma_snapshot) : ?>
									<?php $cybocoma_snapshot_title = CYBOCOMA_Options::get_snapshot_title($cybocoma_snapshot['label']); ?>
									<option value="<?php echo esc_attr($cybocoma_snapshot['id']); ?>" data-title="<?php echo esc_attr($cybocoma_snapshot_title); ?>" data-date="<?php echo esc_attr($cybocoma_snapshot['created_at']); ?>">
										<?php echo esc_html(sprintf('%s - %s', $cybocoma_snapshot_title, $cybocoma_snapshot['created_at'])); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<?php $cybocoma_icon('arrow-down', 18, 'chev'); ?>
						</span>
						<button type="button" id="cybocoma-restore-btn" class="button"><?php $cybocoma_icon('backup'); ?><span><?php esc_html_e('Restore Snapshot', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
					</div>
				</section>

				<section id="cybocoma-updater-panel" class="ccm-card cybocoma-updater-panel" aria-labelledby="cybocoma-updater-title">
					<h2 id="cybocoma-updater-title"><?php esc_html_e('WordPress.org Update Status', 'cybokron-consent-manager-translations-yootheme'); ?></h2>
					<dl class="cybocoma-updater-grid">
						<div class="cybocoma-updater-item">
							<dt><?php esc_html_e('Current Version:', 'cybokron-consent-manager-translations-yootheme'); ?></dt>
							<dd id="cybocoma-updater-current-version"><?php echo esc_html(isset($cybocoma_updater['currentVersion']) ? $cybocoma_updater['currentVersion'] : CYBOCOMA_VERSION); ?></dd>
						</div>
						<div class="cybocoma-updater-item">
							<dt><?php esc_html_e('Latest Version:', 'cybokron-consent-manager-translations-yootheme'); ?></dt>
							<dd id="cybocoma-updater-latest-version"><?php echo esc_html(!empty($cybocoma_updater['latestVersion']) ? $cybocoma_updater['latestVersion'] : __('Unknown', 'cybokron-consent-manager-translations-yootheme')); ?></dd>
						</div>
						<div class="cybocoma-updater-item">
							<dt><?php esc_html_e('Last Status:', 'cybokron-consent-manager-translations-yootheme'); ?></dt>
							<dd id="cybocoma-updater-status" class="<?php echo esc_attr($cybocoma_updater_kind[0]); ?>">
								<?php
								if ($cybocoma_updater_kind[1] !== '') {
									$cybocoma_icon($cybocoma_updater_kind[1]);
								}
								echo esc_html($cybocoma_updater_status_label);
								?>
							</dd>
						</div>
						<div class="cybocoma-updater-item">
							<dt><?php esc_html_e('Last Check:', 'cybokron-consent-manager-translations-yootheme'); ?></dt>
							<dd><bdi id="cybocoma-updater-last-check" data-date="<?php echo esc_attr($cybocoma_updater['lastCheckedAt']); ?>"><?php echo esc_html(!empty($cybocoma_updater['lastCheckedAt']) ? $cybocoma_updater['lastCheckedAt'] : __('Never', 'cybokron-consent-manager-translations-yootheme')); ?></bdi></dd>
						</div>
						<div class="cybocoma-updater-item">
							<dt><?php esc_html_e('Last Install:', 'cybokron-consent-manager-translations-yootheme'); ?></dt>
							<dd><bdi id="cybocoma-updater-last-install" data-date="<?php echo esc_attr($cybocoma_updater['lastInstallAt']); ?>"><?php echo esc_html(!empty($cybocoma_updater['lastInstallAt']) ? $cybocoma_updater['lastInstallAt'] : __('Never', 'cybokron-consent-manager-translations-yootheme')); ?></bdi></dd>
						</div>
						<div class="cybocoma-updater-item">
							<dt><?php esc_html_e('Last Error:', 'cybokron-consent-manager-translations-yootheme'); ?></dt>
							<dd id="cybocoma-updater-last-error"><?php echo esc_html(!empty($cybocoma_updater['lastError']) ? $cybocoma_updater['lastError'] : __('None', 'cybokron-consent-manager-translations-yootheme')); ?></dd>
						</div>
					</dl>
					<div class="ccm-acts">
						<button type="button" id="cybocoma-check-update-btn" class="button"><span><?php esc_html_e('Check Now', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
					</div>
					<div class="ccm-per">
						<label class="sw-l cybocoma-toggle" for="cybocoma-update-channel-enabled">
							<span><?php esc_html_e('Enable Periodic Checks:', 'cybokron-consent-manager-translations-yootheme'); ?></span>
							<span class="cybocoma-switch">
								<input type="checkbox" role="switch" id="cybocoma-update-channel-enabled" name="update_channel_enabled" value="1" aria-describedby="cybocoma-updater-help" <?php checked($cybocoma_update_channel_enabled); ?>>
								<span class="cybocoma-switch-slider" aria-hidden="true"></span>
							</span>
						</label>
						<p class="cybocoma-help-text" id="cybocoma-updater-help"><?php esc_html_e('This setting is site-wide (not locale scoped). It refreshes WordPress.org update metadata every 12 hours.', 'cybokron-consent-manager-translations-yootheme'); ?></p>
					</div>
				</section>
			</div>
		</form>
	</div>

	<div id="cybocoma-import-modal" class="cybocoma-modal-overlay">
		<div class="cybocoma-modal" role="dialog" aria-modal="true" aria-labelledby="cybocoma-import-title">
			<h2 id="cybocoma-import-title"><?php esc_html_e('Import Settings', 'cybokron-consent-manager-translations-yootheme'); ?></h2>
			<form id="cybocoma-import-form" enctype="multipart/form-data">
				<div class="cybocoma-file-input-wrapper">
					<input type="file" id="cybocoma-import-file" accept=".json" aria-label="<?php esc_attr_e('Settings file (JSON)', 'cybokron-consent-manager-translations-yootheme'); ?>" aria-describedby="cybocoma-import-error">
					<?php $cybocoma_icon('upload', 28); ?>
					<p><?php esc_html_e('Click or drag a JSON file here', 'cybokron-consent-manager-translations-yootheme'); ?></p>
					<p class="cybocoma-file-name" hidden></p>
				</div>
				<p class="cybocoma-inline-feedback cybocoma-modal-error" id="cybocoma-import-error" role="alert"></p>
				<div class="cybocoma-modal-actions">
					<button type="button" class="button cybocoma-modal-close"><span><?php esc_html_e('Cancel', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
					<button type="submit" id="cybocoma-import-submit" class="button button-primary"><span><?php esc_html_e('Import', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
				</div>
			</form>
		</div>
	</div>

	<div id="cybocoma-copy-locale-modal" class="cybocoma-modal-overlay">
		<div class="cybocoma-modal" role="dialog" aria-modal="true" aria-labelledby="cybocoma-copy-locale-title" aria-describedby="cybocoma-copy-locale-help">
			<h2 id="cybocoma-copy-locale-title"><?php esc_html_e('Copy Settings From Another Locale', 'cybokron-consent-manager-translations-yootheme'); ?></h2>
			<p class="description" id="cybocoma-copy-locale-help"><?php esc_html_e('Select a source locale to copy all translation settings from. This will overwrite the current locale scope settings.', 'cybokron-consent-manager-translations-yootheme'); ?></p>
			<form id="cybocoma-copy-locale-form">
				<div class="cybocoma-copy-locale-select">
					<label for="cybocoma-copy-source-locale"><?php esc_html_e('Source Locale:', 'cybokron-consent-manager-translations-yootheme'); ?></label>
					<span class="ccm-sel">
						<select id="cybocoma-copy-source-locale" aria-describedby="cybocoma-copy-locale-error">
							<option value=""><?php esc_html_e('Select a locale...', 'cybokron-consent-manager-translations-yootheme'); ?></option>
							<?php foreach ($cybocoma_scope_locales as $cybocoma_locale_option) : ?>
								<option value="<?php echo esc_attr($cybocoma_locale_option); ?>">
									<?php echo esc_html(CYBOCOMA_Strings::get_locale_label($cybocoma_locale_option)); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<?php $cybocoma_icon('arrow-down', 18, 'chev'); ?>
					</span>
				</div>
				<p class="cybocoma-inline-feedback cybocoma-modal-error" id="cybocoma-copy-locale-error" role="alert"></p>
				<div class="cybocoma-modal-actions">
					<button type="button" class="button cybocoma-modal-close"><span><?php esc_html_e('Cancel', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
					<button type="submit" id="cybocoma-copy-locale-submit" class="button button-primary"><span><?php esc_html_e('Copy Settings', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
				</div>
			</form>
		</div>
	</div>

	<?php // Filled by confirmAction() in admin-script.js. ?>
	<div id="cybocoma-confirm-modal" class="cybocoma-modal-overlay">
		<div class="cybocoma-modal" role="alertdialog" aria-modal="true" aria-labelledby="cybocoma-confirm-title" aria-describedby="cybocoma-confirm-text">
			<h2 id="cybocoma-confirm-title"></h2>
			<p class="description" id="cybocoma-confirm-text"></p>
			<div class="cybocoma-modal-actions">
				<button type="button" class="button cybocoma-modal-close"><span><?php esc_html_e('Cancel', 'cybokron-consent-manager-translations-yootheme'); ?></span></button>
				<button type="button" id="cybocoma-confirm-submit" class="button"></button>
			</div>
		</div>
	</div>
</div>

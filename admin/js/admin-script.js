/**
 * Cybokron Consent Manager Translations for YOOtheme Pro - Admin Script
 *
 * @package CYBOCOMA_Consent_Translations
 */

(function($) {
    'use strict';

    var $form = $('#cybocoma-settings-form');
    var $saveBtn = $('#cybocoma-save-btn');
    var $resetBtn = $('#cybocoma-reset-btn');
    var $exportBtn = $('#cybocoma-export-btn');
    var $importBtn = $('#cybocoma-import-btn');
    var $qualityBtn = $('#cybocoma-quality-btn');
    var $healthBtn = $('#cybocoma-health-btn');
    var $restoreBtn = $('#cybocoma-restore-btn');
    var $checkUpdateBtn = $('#cybocoma-check-update-btn');
    var $languageSelect = $('#cybocoma-language');
    var $scopeSelect = $('#cybocoma-scope-locale');
    var $scopeHidden = $('#cybocoma-settings-locale');
    var $message = $('#cybocoma-message');
    var $tabs = $('.cybocoma-tab');
    var $tabContents = $('.cybocoma-tab-content');
    var $modal = $('#cybocoma-import-modal');
    var $copyLocaleModal = $('#cybocoma-copy-locale-modal');
    var $qualityReport = $('#cybocoma-quality-report');
    var $searchInput = $('#cybocoma-search-strings');
    var $searchClear = $('#cybocoma-search-clear');
    var $noResults = $('#cybocoma-no-results');
    var $copyLocaleBtn = $('#cybocoma-copy-locale-btn');
    var $confirmModal = $('#cybocoma-confirm-modal');
    var $preview = $('#cybocoma-preview');
    var $dirty = $('#cybocoma-dirty');

    var state = {
        initialHash: '',
        isDirty: false,
        isSearching: false,
        language: '',
        scopeRequest: 0
    };

    // Open dialogs, the topmost last. A confirmation can open above another dialog.
    var openModals = [];
    var pendingConfirm = null;
    var messageTimer = null;

    // Class and icon of the updater status. Keep in sync with settings-page.php.
    var updaterKinds = {
        up_to_date: ['is-ok', 'yes-alt'],
        updated: ['is-ok', 'yes-alt'],
        update_available: ['is-new', 'update'],
        error: ['is-err', 'warning'],
        update_failed: ['is-err', 'warning']
    };

    /**
     * Get a localized string, with an English fallback.
     */
    function text(key, fallback) {
        return (cybocomaAdmin.strings && cybocomaAdmin.strings[key]) || fallback;
    }

    /**
     * Get the markup of an icon from the sprite in settings-page.php.
     */
    function icon(name, size) {
        return '<svg class="ccm-i" width="' + size + '" height="' + size + '" aria-hidden="true" focusable="false"><use href="#cybocoma-icon-' + name + '"></use></svg>';
    }

    /**
     * Disable a button and show the running text. Returns a function that restores it.
     */
    function setBusy($btn, label) {
        var original = $btn.html();
        $btn.prop('disabled', true)
            .html('<span class="cybocoma-spinner" aria-hidden="true"></span><span>' + escapeHtml(label) + '</span>');

        return function() {
            $btn.prop('disabled', false).html(original);
        };
    }

    /**
     * Get the server message of a failed AJAX request.
     */
    function requestErrorMessage(xhr) {
        var data = xhr && xhr.responseJSON && xhr.responseJSON.data;
        return (data && data.message) || cybocomaAdmin.strings.error;
    }

    function init() {
        bindEvents();
        initTabs();
        initializePresetValues();
        formatServerDates();
        refreshAllUiState();
        captureInitialState();
    }

    function bindEvents() {
        $form.on('submit', function(e) {
            e.preventDefault();
            saveSettings();
        });

        $resetBtn.on('click', function(e) {
            e.preventDefault();
            confirmAction({
                title: text('actionReset', 'Reset to Default'),
                message: text('confirmReset', 'Are you sure you want to reset all settings for this locale scope to defaults?'),
                action: text('actionReset', 'Reset to Default'),
                danger: true,
                onConfirm: resetSettings
            });
        });

        $exportBtn.on('click', function(e) {
            e.preventDefault();
            exportSettings();
        });

        $importBtn.on('click', function(e) {
            e.preventDefault();
            showImportModal();
        });

        $qualityBtn.on('click', function(e) {
            e.preventDefault();
            runQualityCheck();
        });

        $healthBtn.on('click', function(e) {
            e.preventDefault();
            runHealthCheck();
        });

        $restoreBtn.on('click', function(e) {
            e.preventDefault();
            restoreSnapshot();
        });

        $checkUpdateBtn.on('click', function(e) {
            e.preventDefault();
            checkUpdateNow();
        });

        $scopeSelect.on('change', function() {
            var locale = $(this).val();
            if (!state.isDirty) {
                loadScope(locale);
                return;
            }

            // The select keeps showing the loaded scope until the question is answered.
            $scopeSelect.val(getScopeLocale());
            confirmAction({
                title: text('titleScope', 'Settings Locale Scope'),
                message: text('confirmScope', 'You have unsaved changes. Switch the locale scope and discard them?'),
                action: text('actionDiscard', 'Discard changes'),
                danger: true,
                onConfirm: function() {
                    $scopeSelect.val(locale);
                    loadScope(locale);
                }
            });
        });

        $languageSelect.on('change', function() {
            var language = $(this).val();
            if (countCustomized().customized === 0) {
                loadLanguagePreset(language);
                return;
            }

            $languageSelect.val(state.language);
            confirmAction({
                title: text('titleLanguage', 'Language Preset'),
                message: text('confirmLanguage', 'Loading a language preset replaces the customized texts in this form. Continue?'),
                action: text('actionContinue', 'Continue'),
                onConfirm: function() {
                    $languageSelect.val(language);
                    loadLanguagePreset(language);
                }
            });
        });

        $tabs.on('click', function() {
            switchTab($(this).data('tab'));
        });

        $tabs.on('keydown', function(e) {
            if (e.altKey || e.ctrlKey || e.metaKey) {
                return;
            }

            var key = e.key || e.which || e.keyCode;
            var index = $tabs.index(this);
            var nextIndex = index;
            // The first tab is on the right in right-to-left languages.
            var step = document.documentElement.dir === 'rtl' ? -1 : 1;

            if (key === 'ArrowRight' || key === 39) {
                nextIndex = index + step;
            } else if (key === 'ArrowLeft' || key === 37) {
                nextIndex = index - step;
            } else if (key === 'Home' || key === 36) {
                nextIndex = 0;
            } else if (key === 'End' || key === 35) {
                nextIndex = $tabs.length - 1;
            } else {
                return;
            }

            e.preventDefault();

            if (nextIndex >= $tabs.length) {
                nextIndex = 0;
            } else if (nextIndex < 0) {
                nextIndex = $tabs.length - 1;
            }

            var $nextTab = $tabs.eq(nextIndex);
            if (!$nextTab.length) {
                return;
            }

            switchTab($nextTab.data('tab'));
            $nextTab.focus();
        });

        $('.cybocoma-modal-close').on('click', closeTopModal);

        $('.cybocoma-modal-overlay').on('click', function(e) {
            if (e.target === this) {
                closeTopModal();
            }
        });

        $('#cybocoma-confirm-submit').on('click', function() {
            var onConfirm = pendingConfirm;
            closeTopModal();
            if (onConfirm) {
                onConfirm();
            }
        });

        $('#cybocoma-import-form').on('submit', function(e) {
            e.preventDefault();
            importSettings(false);
        });

        $('#cybocoma-import-file').on('change', function() {
            showImportFile($(this).val().split('\\').pop());
        });

        $searchInput.on('input', function() {
            filterStrings($(this).val());
        });

        $searchClear.on('click', function() {
            $searchInput.val('');
            filterStrings('');
            $searchInput.focus();
        });

        $(document).on('keydown', handleModalKeydown);

        $(document).on('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.keyCode === 83)) {
                e.preventDefault();
                if (!$saveBtn.prop('disabled') && !openModals.length) {
                    saveSettings();
                }
            }
        });

        $copyLocaleBtn.on('click', function(e) {
            e.preventDefault();
            showCopyLocaleModal();
        });

        $('#cybocoma-copy-locale-form').on('submit', function(e) {
            e.preventDefault();
            confirmCopyLocale();
        });

        $form.on('input', 'input[name^="strings["], textarea[name^="strings["]', function() {
            var $input = $(this);
            var key = $input.data('key');
            validateField(key, $input);
            updatePreviewForKey(key, $input.val());
            updateFieldMetrics(key, $input);
            updateStatisticsBar();
            markDirtyIfNeeded();
        });

        // Outline the text being edited in the preview.
        $form.on('focusin focusout', '.cybocoma-input', function(e) {
            $('[data-preview-key="' + $(this).data('key') + '"]').toggleClass('is-live', e.type === 'focusin');
        });

        $form.on('click', '.cybocoma-reset-field', function(e) {
            e.preventDefault();
            var key = $(this).data('key');
            resetFieldToPreset(key);
            markDirtyIfNeeded();
        });

        $form.on('change', '#cybocoma-enabled, #cybocoma-update-channel-enabled', function() {
            markDirtyIfNeeded();
        });

        $(window).on('beforeunload', function(e) {
            if (!state.isDirty) {
                return;
            }

            e.preventDefault();
            e.returnValue = cybocomaAdmin.strings.unsavedChanges;
            return cybocomaAdmin.strings.unsavedChanges;
        });
    }

    function initializePresetValues() {
        $form.find('input[name^="strings["], textarea[name^="strings["]').each(function() {
            var $input = $(this);
            if ($input.attr('data-preset') === undefined) {
                $input.attr('data-preset', $input.val() || '');
            }
        });
    }

    function initTabs() {
        var activeTab = $tabs.filter('.active').data('tab') || 'banner';
        switchTab(activeTab);
    }

    function switchTab(tabId) {
        var validTabs = $tabs.map(function() {
            return $(this).data('tab');
        }).get();
        if (validTabs.indexOf(tabId) === -1) {
            tabId = 'banner';
        }

        $tabs.removeClass('active')
            .attr('aria-selected', 'false')
            .attr('tabindex', '-1');

        $tabs.filter('[data-tab="' + tabId + '"]')
            .addClass('active')
            .attr('aria-selected', 'true')
            .attr('tabindex', '0');

        $tabContents.removeClass('active')
            .prop('hidden', true)
            .attr('aria-hidden', 'true');

        $('#cybocoma-tab-' + tabId)
            .addClass('active')
            .prop('hidden', false)
            .attr('aria-hidden', 'false');
    }

    function getScopeLocale() {
        return $scopeHidden.val() || $scopeSelect.val() || '';
    }

    function serializeFormState() {
        var payload = {
            enabled: $('#cybocoma-enabled').is(':checked'),
            update_channel_enabled: $('#cybocoma-update-channel-enabled').is(':checked'),
            language: $languageSelect.val(),
            settings_locale: getScopeLocale(),
            strings: {}
        };

        $form.find('input[name^="strings["], textarea[name^="strings["]').each(function() {
            var $input = $(this);
            payload.strings[$input.data('key')] = $input.val();
        });

        return JSON.stringify(payload);
    }

    function captureInitialState() {
        state.initialHash = serializeFormState();
        state.language = $languageSelect.val();
        setDirty(false);
    }

    function markDirtyIfNeeded() {
        setDirty(serializeFormState() !== state.initialHash);
    }

    function setDirty(isDirty) {
        state.isDirty = isDirty;
        $dirty.prop('hidden', !isDirty);
    }

    /**
     * Mark the translations and the preview with the language of the preset.
     */
    function setTextLanguage(language) {
        if (!language) {
            return;
        }

        var direction = (cybocomaAdmin.rtlLanguages || []).indexOf(language) === -1 ? 'ltr' : 'rtl';
        $form.find('.cybocoma-input').add($preview).attr({ lang: language, dir: direction });
    }

    function refreshAllUiState() {
        validateAllFields();
        refreshPreview();
        refreshFieldMetrics();
        updateStatisticsBar();
    }

    function refreshPreview() {
        $form.find('input[name^="strings["], textarea[name^="strings["]').each(function() {
            var $input = $(this);
            updatePreviewForKey($input.data('key'), $input.val());
        });
    }

    function updatePreviewForKey(key, value) {
        if (!key) {
            return;
        }

        var $targets = $('[data-preview-key="' + key + '"]');
        if (!$targets.length) {
            return;
        }

        if (key === 'banner_link' || key === 'modal_content_link') {
            var htmlValue = (value || '').replace(/%%|%1\$s|%s/g, function(token) {
                return token === '%%' ? '%' : '#';
            });
            $targets.each(function() {
                $(this).empty().append(buildLinkPreview(htmlValue));
            });
            return;
        }

        $targets.text(value || '');
    }

    /**
     * Build preview nodes from a privacy link string.
     *
     * DOMParser returns an inert document: it runs no scripts and loads no images.
     * Only text and rebuilt links leave it, so no markup from the value reaches the page.
     */
    function buildLinkPreview(html) {
        var fragment = document.createDocumentFragment();
        var parsed = new DOMParser().parseFromString(html, 'text/html');

        Array.prototype.forEach.call(parsed.body.childNodes, function(node) {
            if (node.nodeType === 3) {
                fragment.appendChild(document.createTextNode(node.nodeValue));
            } else if (node.nodeType === 1 && node.nodeName === 'A') {
                var link = document.createElement('a');
                var href = node.getAttribute('href');
                var title = node.getAttribute('title');
                if (href && isSafeHref(href)) {
                    link.setAttribute('href', href);
                }
                if (title) {
                    link.setAttribute('title', title);
                }
                link.setAttribute('rel', 'noopener noreferrer');
                link.textContent = node.textContent;
                fragment.appendChild(link);
            }
        });

        return fragment;
    }

    /**
     * Allow http(s), mailto, fragment and relative addresses only.
     */
    function isSafeHref(href) {
        // Browsers ignore control characters and spaces while reading the scheme.
        var normalized = String(href).replace(/[\u0000-\u0020\u007f-\u00a0]/g, '');
        var scheme = normalized.match(/^([^\/?#:]*):/);
        return !scheme || /^(https?|mailto)$/i.test(scheme[1]);
    }

    /**
     * Same rule as CYBOCOMA_Strings::is_valid_link_format().
     */
    function isValidLinkFormat(value) {
        var withoutLiterals = value.replace(/%%/g, '');
        var placeholders = withoutLiterals.match(/%(?:1\$)?s/g) || [];
        return placeholders.length === 1 && withoutLiterals.replace(placeholders[0], '').indexOf('%') === -1;
    }

    /**
     * Detect tags written as character references, such as "&lt;img&gt;".
     */
    function hasEncodedHtml(value) {
        return /(?:&lt;?|&#0*60;?|&#x0*3c;?)[a-z\/!?]/i.test(value.replace(/&(?:amp|#0*38|#x0*26);?/gi, '&').replace(/&(?:amp;?)+/gi, '&'));
    }

    function validateAllFields() {
        $form.find('input[name^="strings["], textarea[name^="strings["]').each(function() {
            var $input = $(this);
            validateField($input.data('key'), $input);
        });
    }

    function validateField(key, $input) {
        if (!key || !$input || !$input.length) {
            return;
        }

        var value = ($input.val() || '').trim();
        var originalLength = parseInt($input.attr('data-original-length'), 10) || 0;
        var issues = [];
        var warnings = [];

        if ((key === 'banner_link' || key === 'modal_content_link') && value !== '') {
            if (!isValidLinkFormat(value)) {
                issues.push(text('fieldPlaceholder', 'Use %s or %1$s exactly once. Write a literal percent sign as %%.'));
            }
        }

        if (hasEncodedHtml(value)) {
            issues.push(text('fieldEncodedHtml', 'Encoded HTML tags are not allowed.'));
        }

        if (value !== '' && value.indexOf('<a ') !== -1) {
            var openCount = (value.match(/<a\s/gi) || []).length;
            var closeCount = (value.match(/<\/a>/gi) || []).length;
            if (openCount !== closeCount) {
                warnings.push(text('fieldUnbalanced', 'Anchor HTML may be unbalanced.'));
            }
        }

        if (originalLength > 40 && value.length > 0) {
            var ratio = value.length / originalLength;
            if (ratio > 1.8) {
                warnings.push(text('fieldTooLong', 'Text is much longer than the original and may overflow.'));
            }
        }

        var $feedback = $('.cybocoma-inline-feedback[data-key="' + key + '"]');
        $feedback.removeClass('cybocoma-inline-error cybocoma-inline-warning').empty();
        $input.removeClass('cybocoma-field-error cybocoma-field-warning').attr('aria-invalid', issues.length ? 'true' : 'false');

        if (issues.length) {
            $feedback.addClass('cybocoma-inline-error').html(feedbackHtml(issues[0]));
            $input.addClass('cybocoma-field-error');
        } else if (warnings.length) {
            $feedback.addClass('cybocoma-inline-warning').html(feedbackHtml(warnings[0]));
            $input.addClass('cybocoma-field-warning');
        }
    }

    function feedbackHtml(message) {
        return icon('warning', 18) + '<span>' + markTokens(message, /%1\$s|%s/g) + '</span>';
    }

    /**
     * Escape a message and set its placeholders apart as code.
     */
    function markTokens(message, tokens) {
        return escapeHtml(message).replace(tokens, function(token) {
            return '<code>' + token + '</code>';
        });
    }

    function refreshFieldMetrics() {
        $form.find('input[name^="strings["], textarea[name^="strings["]').each(function() {
            var $input = $(this);
            updateFieldMetrics($input.data('key'), $input);
        });
    }

    function updateFieldMetrics(key, $input) {
        if (!key || !$input || !$input.length) {
            return;
        }

        var value = $input.val() || '';
        var preset = $input.attr('data-preset') || '';
        var originalLength = parseInt($input.attr('data-original-length'), 10) || 0;
        var parts = [text('metricChars', '{count} chars').replace('{count}', String(value.length))];

        if (originalLength > 0) {
            parts.push(text('metricOriginal', 'orig {count}').replace('{count}', String(originalLength)));
        }

        var isCustomized = preset.length > 0 && value !== preset;
        var $metrics = $('.cybocoma-field-metrics[data-key="' + key + '"]').text(parts.join(' | '));
        if (isCustomized) {
            $metrics.append(document.createTextNode(' | '), $('<b>').text(text('metricCustomized', 'customized')));
        }

        $input.closest('.cybocoma-string-group').toggleClass('is-custom', isCustomized);
    }

    function resetFieldToPreset(key) {
        var $input = $form.find('[name="strings[' + key + ']"]');
        if (!$input.length) {
            return;
        }

        var preset = $input.attr('data-preset') || '';
        $input.val(preset);
        validateField(key, $input);
        updatePreviewForKey(key, preset);
        updateFieldMetrics(key, $input);
        updateStatisticsBar();
    }

    function saveSettings() {
        var restoreButton = setBusy($saveBtn, text('saving', 'Saving...'));

        var formData = new FormData($form[0]);
        formData.append('action', 'cybocoma_save_settings');
        formData.append('nonce', cybocomaAdmin.nonce);
        formData.set('settings_locale', getScopeLocale());

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.data && response.data.scope) {
                    applyScopePayload(response.data.scope, false);
                    showMessage(response.data.message || cybocomaAdmin.strings.saved, 'success');
                    captureInitialState();
                } else {
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                showMessage(requestErrorMessage(xhr), 'error');
            },
            complete: restoreButton
        });
    }

    function resetSettings() {
        var restoreButton = setBusy($resetBtn, text('resetting', 'Resetting...'));

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_reset_settings',
                nonce: cybocomaAdmin.nonce,
                settings_locale: getScopeLocale()
            },
            success: function(response) {
                if (response.success && response.data && response.data.scope) {
                    applyScopePayload(response.data.scope, false);
                    showMessage(response.data.message || cybocomaAdmin.strings.resetSuccess, 'success');
                    captureInitialState();
                } else {
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                showMessage(requestErrorMessage(xhr), 'error');
            },
            complete: restoreButton
        });
    }

    function exportSettings() {
        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_export_settings',
                nonce: cybocomaAdmin.nonce,
                settings_locale: getScopeLocale()
            },
            success: function(response) {
                if (response.success && response.data) {
                    var dataStr = JSON.stringify(response.data.data, null, 2);
                    var blob = new Blob([dataStr], { type: 'application/json' });
                    var url = URL.createObjectURL(blob);
                    var link = document.createElement('a');
                    link.href = url;
                    link.download = response.data.filename || 'cybokron-consent-manager-translations-yootheme-export.json';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                } else {
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                showMessage(requestErrorMessage(xhr), 'error');
            }
        });
    }

    function openModal($overlay) {
        // Everything below the new dialog leaves the tab order and the accessibility tree.
        openModals.push({ $overlay: $overlay, trigger: document.activeElement });
        showModalError($overlay, '');
        updateModalLayers();
        $overlay.addClass('show');
        getFocusable($overlay).first().trigger('focus');
    }

    function closeModal($overlay) {
        var index = openModals.map(function(modal) {
            return modal.$overlay[0];
        }).indexOf($overlay[0]);
        if (index === -1) {
            return;
        }

        var closed = openModals[index];
        openModals.splice(index).forEach(function(modal) {
            modal.$overlay.removeClass('show');
        });
        updateModalLayers();
        if (closed.trigger) {
            closed.trigger.focus();
        }
    }

    function updateModalLayers() {
        var top = openModals.length - 1;
        $('.cybocoma-wrap').prop('inert', top >= 0);
        openModals.forEach(function(modal, index) {
            modal.$overlay.prop('inert', index < top);
        });
        $('body').css('overflow', top >= 0 ? 'hidden' : '');
    }

    function closeTopModal() {
        if (!openModals.length) {
            return;
        }

        var $overlay = openModals[openModals.length - 1].$overlay;
        if ($overlay.is($modal)) {
            hideImportModal();
        } else if ($overlay.is($copyLocaleModal)) {
            hideCopyLocaleModal();
        } else {
            pendingConfirm = null;
            closeModal($overlay);
        }
    }

    function getFocusable($overlay) {
        return $overlay.find('input, select, button').not(':disabled');
    }

    /**
     * Close the topmost dialog with Escape and keep Tab inside it.
     */
    function handleModalKeydown(e) {
        if (!openModals.length) {
            return;
        }

        if (e.key === 'Escape') {
            closeTopModal();
            return;
        }

        if (e.key !== 'Tab') {
            return;
        }

        var $overlay = openModals[openModals.length - 1].$overlay;
        var $focusable = getFocusable($overlay);
        var edge = e.shiftKey ? $focusable.get(0) : $focusable.get(-1);
        if (document.activeElement === edge || !$overlay[0].contains(document.activeElement)) {
            e.preventDefault();
            $focusable.get(e.shiftKey ? -1 : 0).focus();
        }
    }

    /**
     * Ask a question in a dialog. Closing it any other way than with the action button cancels.
     */
    function confirmAction(options) {
        $('#cybocoma-confirm-title').text(options.title);
        $('#cybocoma-confirm-text').text(options.message);
        $('#cybocoma-confirm-submit')
            .text(options.action)
            .toggleClass('is-danger', !!options.danger)
            .toggleClass('button-primary', !options.danger);
        pendingConfirm = options.onConfirm;
        openModal($confirmModal);
    }

    /**
     * Show an error inside a dialog, because the page message is behind it.
     */
    function showModalError($overlay, message) {
        $overlay.find('.cybocoma-modal-error').html(message ? feedbackHtml(message) : '');
    }

    function showImportModal() {
        openModal($modal);
    }

    function hideImportModal() {
        closeModal($modal);
        $('#cybocoma-import-file').val('');
        showImportFile('');
    }

    function isJsonFile(fileName) {
        return /\.json$/i.test(fileName);
    }

    /**
     * Show the chosen file, or the empty drop area without a name.
     */
    function showImportFile(fileName) {
        var isBad = fileName !== '' && !isJsonFile(fileName);
        $modal.find('.cybocoma-file-input-wrapper').toggleClass('has-file', fileName !== '').toggleClass('is-bad', isBad);
        $modal.find('.cybocoma-file-name')
            .prop('hidden', fileName === '')
            .html(fileName === '' ? '' : icon(isBad ? 'dismiss' : 'yes-alt', 18))
            .append(fileName === '' ? '' : $('<bdi>').text(fileName));
        $('#cybocoma-import-file').attr('aria-invalid', isBad ? 'true' : 'false');
        showModalError($modal, isBad ? text('invalidFileType', 'Invalid file type. Only JSON files are allowed.') : '');
    }

    function importSettings(confirmLocale) {
        var fileInput = $('#cybocoma-import-file')[0];
        var fail = function(message) {
            showModalError($modal, message);
            showMessage(message, 'error');
        };

        var file = fileInput.files && fileInput.files[0];
        if (!file) {
            fail(text('invalidFile', 'Please select a valid JSON file.'));
            return;
        }

        if (!isJsonFile(file.name)) {
            fail(text('invalidFileType', 'Invalid file type. Only JSON files are allowed.'));
            return;
        }

        var restoreButton = setBusy($('#cybocoma-import-submit'), text('importing', 'Importing...'));
        showModalError($modal, '');

        var formData = new FormData();
        formData.append('action', 'cybocoma_import_settings');
        formData.append('nonce', cybocomaAdmin.nonce);
        formData.append('settings_locale', getScopeLocale());
        formData.append('import_file', file);
        if (confirmLocale) {
            formData.append('confirm_locale', '1');
        }

        var mismatchMessage = '';

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.data && response.data.scope) {
                    hideImportModal();
                    applyScopePayload(response.data.scope, false);
                    showMessage(response.data.message || cybocomaAdmin.strings.importSuccess, 'success');
                    captureInitialState();
                } else if (response.data && response.data.code === 'locale_mismatch' && !confirmLocale) {
                    mismatchMessage = response.data.message;
                } else {
                    fail((response.data && response.data.message) || cybocomaAdmin.strings.error);
                }
            },
            error: function(xhr) {
                fail(requestErrorMessage(xhr));
            },
            complete: function() {
                restoreButton();
                if (mismatchMessage && openModals.length) {
                    confirmAction({
                        title: text('titleImport', 'Import Settings'),
                        message: mismatchMessage,
                        action: text('actionImport', 'Import'),
                        onConfirm: function() {
                            importSettings(true);
                        }
                    });
                }
            }
        });
    }

    function loadLanguagePreset(language) {
        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_load_language',
                nonce: cybocomaAdmin.nonce,
                language: language,
                settings_locale: getScopeLocale()
            },
            success: function(response) {
                if (response.success && response.data && response.data.translations) {
                    $.each(response.data.translations, function(key, value) {
                        var $input = $form.find('[name="strings[' + key + ']"]');
                        if ($input.length) {
                            $input.val(value);
                            $input.attr('data-preset', value);
                        }
                    });

                    state.language = language;
                    setTextLanguage(response.data.resolvedLanguage);
                    refreshAllUiState();
                    markDirtyIfNeeded();
                    showMessage(cybocomaAdmin.strings.languageLoaded, 'success');
                } else {
                    $languageSelect.val(state.language);
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                $languageSelect.val(state.language);
                showMessage(requestErrorMessage(xhr), 'error');
            }
        });
    }

    function loadScope(scopeLocale) {
        // Only the latest request may change the form; saving waits until it is done.
        var requestId = ++state.scopeRequest;
        var isCurrent = function() {
            return requestId === state.scopeRequest;
        };
        var fail = function(message) {
            $scopeSelect.val(getScopeLocale());
            showMessage(message, 'error');
        };

        $saveBtn.prop('disabled', true);

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_load_scope',
                nonce: cybocomaAdmin.nonce,
                settings_locale: scopeLocale
            },
            success: function(response) {
                if (!isCurrent()) {
                    return;
                }

                if (response.success && response.data && response.data.scope) {
                    applyScopePayload(response.data.scope, true);
                    showMessage(cybocomaAdmin.strings.scopeLoaded, 'success');
                    captureInitialState();
                } else {
                    fail((response.data && response.data.message) || cybocomaAdmin.strings.error);
                }
            },
            error: function(xhr) {
                if (isCurrent()) {
                    fail(requestErrorMessage(xhr));
                }
            },
            complete: function() {
                if (isCurrent()) {
                    $saveBtn.prop('disabled', false);
                }
            }
        });
    }

    function applyScopePayload(scope, setScopeSelect) {
        if (!scope) {
            return;
        }

        if (scope.scopeLocale) {
            $scopeHidden.val(scope.scopeLocale);
            $('#cybocoma-scope-current').text(scope.scopeLocale);
            if (setScopeSelect !== false) {
                $scopeSelect.val(scope.scopeLocale);
            }
        }

        if (scope.options) {
            if (scope.options.enabled !== undefined) {
                $('#cybocoma-enabled').prop('checked', !!scope.options.enabled);
            }

            if (scope.options.language) {
                $languageSelect.val(scope.options.language);
            }
        }

        if (scope.presetTranslations) {
            $.each(scope.presetTranslations, function(key, value) {
                var $input = $form.find('[name="strings[' + key + ']"]');
                if ($input.length) {
                    $input.attr('data-preset', value);
                }
            });
        }

        if (scope.effectiveStrings) {
            $.each(scope.effectiveStrings, function(key, value) {
                var $input = $form.find('[name="strings[' + key + ']"]');
                if ($input.length) {
                    $input.val(value);
                }
            });
        }

        setTextLanguage(scope.resolvedLanguage);

        if (scope.snapshots) {
            updateSnapshotSelect(scope.snapshots);
        }

        if (scope.health) {
            renderHealth(scope.health);
        }

        if (scope.quality) {
            renderQuality(scope.quality);
        }

        if (scope.updater) {
            renderUpdater(scope.updater);
        }

        refreshAllUiState();
    }

    function renderUpdater(updater) {
        if (!updater) {
            return;
        }

        $('#cybocoma-update-channel-enabled').prop('checked', !!updater.enabled);
        $('#cybocoma-updater-current-version').text(updater.currentVersion || '');
        $('#cybocoma-updater-latest-version').text(updater.latestVersion || text('unknown', 'Unknown'));
        $('#cybocoma-updater-last-check').text(formatIsoDate(updater.lastCheckedAt));
        renderUpdaterStatus(updater);
        $('#cybocoma-updater-last-install').text(formatIsoDate(updater.lastInstallAt));
        $('#cybocoma-updater-last-error').text(updater.lastError || text('none', 'None'));
    }

    function renderUpdaterStatus(updater) {
        var kind = updaterKinds[updater.status] || ['is-idle', ''];
        $('#cybocoma-updater-status')
            .attr('class', kind[0])
            .html(kind[1] ? icon(kind[1], 18) : '')
            .append(document.createTextNode(formatUpdaterStatus(updater.status, !!updater.updateAvailable, updater.statusLabel)));
    }

    function formatUpdaterStatus(status, updateAvailable, statusLabel) {
        if (statusLabel) {
            return statusLabel;
        }

        var map = {
            idle: 'Idle',
            unknown: 'Unknown',
            up_to_date: 'Up to date',
            update_available: 'Update available',
            error: 'Error',
            installing: 'Installing',
            updated: 'Updated',
            update_failed: 'Update failed'
        };

        var normalized = status && map[status] ? status : 'idle';
        if (updateAvailable && normalized !== 'updated') {
            return map.update_available;
        }

        return map[normalized];
    }

    function formatIsoDate(value, options) {
        if (!value) {
            return text('never', 'Never');
        }

        var date = new Date(value);
        if (isNaN(date.getTime())) {
            return value;
        }

        return options ? date.toLocaleString(undefined, options) : date.toLocaleString();
    }

    function formatSnapshot(title, createdAt) {
        return title + ' - ' + (createdAt ? formatIsoDate(createdAt, { year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: '2-digit' }) : '');
    }

    /**
     * Show the dates printed by PHP the way dates from AJAX responses are shown.
     */
    function formatServerDates() {
        $('#cybocoma-updater-last-check, #cybocoma-updater-last-install').each(function() {
            $(this).text(formatIsoDate($(this).attr('data-date')));
        });
        $('#cybocoma-snapshot-select option[data-date]').each(function() {
            $(this).text(formatSnapshot($(this).attr('data-title'), $(this).attr('data-date')));
        });
    }

    function updateSnapshotSelect(snapshots) {
        var $select = $('#cybocoma-snapshot-select');
        $select.empty();
        $select.append($('<option>', {
            value: '',
            text: cybocomaAdmin.strings.selectSnapshot
        }));

        if (!Array.isArray(snapshots)) {
            return;
        }

        snapshots.forEach(function(snapshot) {
            if (!snapshot || !snapshot.id) {
                return;
            }

            $select.append($('<option>', {
                value: snapshot.id,
                text: formatSnapshot(snapshot.title || snapshot.label || 'snapshot', snapshot.created_at)
            }));
        });
    }

    function restoreSnapshot() {
        var snapshotId = $('#cybocoma-snapshot-select').val();
        if (!snapshotId) {
            showMessage(cybocomaAdmin.strings.selectSnapshotFirst, 'error');
            return;
        }

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_restore_snapshot',
                nonce: cybocomaAdmin.nonce,
                settings_locale: getScopeLocale(),
                snapshot_id: snapshotId
            },
            success: function(response) {
                if (response.success && response.data && response.data.scope) {
                    applyScopePayload(response.data.scope, false);
                    showMessage(response.data.message || cybocomaAdmin.strings.restored, 'success');
                    captureInitialState();
                } else {
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                showMessage(requestErrorMessage(xhr), 'error');
            }
        });
    }

    function checkUpdateNow() {
        var restoreButton = setBusy($checkUpdateBtn, text('checkUpdateRunning', 'Checking WordPress.org update metadata...'));

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_check_update_now',
                nonce: cybocomaAdmin.nonce,
                settings_locale: getScopeLocale()
            },
            success: function(response) {
                if (response.success && response.data && response.data.updater) {
                    var type = 'success';
                    var updater = response.data.updater;
                    renderUpdater(updater);

                    if (updater.status === 'error' || updater.status === 'update_failed') {
                        type = 'error';
                    }

                    showMessage(response.data.message || cybocomaAdmin.strings.checkUpdateNoChange, type);
                } else {
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                showMessage(requestErrorMessage(xhr), 'error');
            },
            complete: restoreButton
        });
    }

    function runQualityCheck() {
        var restoreButton = setBusy($qualityBtn, text('qualityCheckRunning', 'Running quality checks...'));

        var formData = new FormData($form[0]);
        formData.append('action', 'cybocoma_quality_check');
        formData.append('nonce', cybocomaAdmin.nonce);
        formData.set('settings_locale', getScopeLocale());

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.data && response.data.quality) {
                    renderQuality(response.data.quality);
                    if (response.data.quality.status === 'ok') {
                        showMessage(cybocomaAdmin.strings.qualityCheckOk, 'success');
                    } else {
                        showMessage(cybocomaAdmin.strings.qualityCheckFailed, 'error');
                    }
                } else {
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                showMessage(requestErrorMessage(xhr), 'error');
            },
            complete: restoreButton
        });
    }

    function renderQuality(quality) {
        if (!quality) {
            $qualityReport.removeClass('show').empty();
            return;
        }

        var html = resultList(text('issues', 'Issues'), quality.issues, 'issue') +
            resultList(text('warnings', 'Warnings'), quality.warnings, 'warning');
        if (!html) {
            html = '<p class="ccm-okp">' + icon('yes-alt', 20) + escapeHtml(text('noQualityIssues', 'No quality issues found.')) + '</p>';
        }

        $qualityReport
            .removeClass('cybocoma-quality-ok cybocoma-quality-warning cybocoma-quality-error')
            .addClass('show cybocoma-quality-' + (quality.status || 'ok'))
            .html(html);
    }

    /**
     * Build the items of a health or quality list.
     */
    function resultItems(messages, kind) {
        var icons = { ok: 'yes-alt', warning: 'warning', issue: 'dismiss' };
        return (Array.isArray(messages) ? messages : []).map(function(message) {
            return '<li class="cybocoma-health-' + kind + '">' + icon(icons[kind], 20) + '<span>' + markTokens(message, /%%|%1\$s|%s/g) + '</span></li>';
        }).join('');
    }

    function resultList(title, messages, kind) {
        var items = resultItems(messages, kind);
        return items && '<h3>' + escapeHtml(title) + '</h3><ul class="cybocoma-health-list">' + items + '</ul>';
    }

    function runHealthCheck() {
        var restoreButton = setBusy($healthBtn, text('healthCheckRunning', 'Running compatibility health check...'));

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_health_check',
                nonce: cybocomaAdmin.nonce,
                settings_locale: getScopeLocale()
            },
            success: function(response) {
                if (response.success && response.data && response.data.health) {
                    renderHealth(response.data.health);
                    showMessage(cybocomaAdmin.strings.healthCheckOk, 'success');
                } else {
                    showMessage((response.data && response.data.message) || cybocomaAdmin.strings.error, 'error');
                }
            },
            error: function(xhr) {
                showMessage(requestErrorMessage(xhr), 'error');
            },
            complete: restoreButton
        });
    }

    function renderHealth(health) {
        var $panel = $('#cybocoma-health-panel');
        var $list = $('#cybocoma-health-list');
        if (!$panel.length || !$list.length || !health) {
            return;
        }

        $panel
            .removeClass('cybocoma-health-healthy cybocoma-health-notice cybocoma-health-warning')
            .addClass('cybocoma-health-' + (health.status || 'healthy'));

        $list.html(
            resultItems(health.issues, 'issue') + resultItems(health.warnings, 'warning') ||
            resultItems([text('noHealthIssues', 'No compatibility issues reported.')], 'ok')
        );
    }

    function filterStrings(query) {
        query = (query || '').toLowerCase().trim();

        if (!query) {
            state.isSearching = false;
            $searchClear.prop('hidden', true);
            $noResults.prop('hidden', true);
            $tabContents.find('.cybocoma-string-group').show();
            var activeTab = $tabs.filter('.active').data('tab') || 'banner';
            switchTab(activeTab);
            return;
        }

        state.isSearching = true;
        $searchClear.prop('hidden', false);

        var visibleCount = 0;
        $tabContents.find('.cybocoma-string-group').each(function() {
            var $group = $(this);
            var label = ($group.find('.cybocoma-string-label').text() || '').toLowerCase();
            var original = ($group.find('.cybocoma-original').text() || '').toLowerCase();
            var value = ($group.find('.cybocoma-input').val() || '').toLowerCase();

            if (label.indexOf(query) !== -1 || original.indexOf(query) !== -1 || value.indexOf(query) !== -1) {
                $group.show();
                visibleCount++;
            } else {
                $group.hide();
            }
        });

        // Sections without a match would only show their heading.
        $tabContents.each(function() {
            var hasMatch = $(this).find('.cybocoma-string-group').filter(function() {
                return this.style.display !== 'none';
            }).length > 0;
            $(this).toggleClass('active', hasMatch)
                .prop('hidden', !hasMatch)
                .attr('aria-hidden', hasMatch ? 'false' : 'true');
        });

        $noResults.prop('hidden', visibleCount > 0);
    }

    function showCopyLocaleModal() {
        openModal($copyLocaleModal);
    }

    function hideCopyLocaleModal() {
        closeModal($copyLocaleModal);
        $('#cybocoma-copy-source-locale').val('');
        showModalError($copyLocaleModal, '');
    }

    function failCopyLocale(message) {
        showModalError($copyLocaleModal, message);
        showMessage(message, 'error');
    }

    function confirmCopyLocale() {
        var sourceLocale = $('#cybocoma-copy-source-locale').val();
        if (!sourceLocale) {
            failCopyLocale(text('selectSourceLocale', 'Select a source locale first.'));
            return;
        }

        confirmAction({
            title: text('actionCopy', 'Copy Settings'),
            message: text('confirmCopyLocale', 'Copy all settings from the selected locale? This will overwrite current settings for this scope.'),
            action: text('actionCopy', 'Copy Settings'),
            onConfirm: function() {
                copyLocale(sourceLocale);
            }
        });
    }

    function copyLocale(sourceLocale) {
        var restoreButton = setBusy($('#cybocoma-copy-locale-submit'), text('copyLocaleRunning', 'Copying...'));
        showModalError($copyLocaleModal, '');

        $.ajax({
            url: cybocomaAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cybocoma_copy_locale',
                nonce: cybocomaAdmin.nonce,
                settings_locale: getScopeLocale(),
                source_locale: sourceLocale
            },
            success: function(response) {
                if (response.success && response.data && response.data.scope) {
                    hideCopyLocaleModal();
                    applyScopePayload(response.data.scope, false);
                    showMessage(response.data.message, 'success');
                    captureInitialState();
                } else {
                    failCopyLocale((response.data && response.data.message) || cybocomaAdmin.strings.error);
                }
            },
            error: function(xhr) {
                failCopyLocale(requestErrorMessage(xhr));
            },
            complete: restoreButton
        });
    }

    function countCustomized($container) {
        var total = 0;
        var customized = 0;

        ($container || $form).find('input[name^="strings["], textarea[name^="strings["]').each(function() {
            total++;
            var value = $(this).val() || '';
            var preset = $(this).attr('data-preset') || '';
            if (value !== '' && value !== preset) {
                customized++;
            }
        });

        return { total: total, customized: customized };
    }

    function updateStatisticsBar() {
        var counts = countCustomized();
        var total = counts.total;
        var customized = counts.customized;
        var percent = total > 0 ? Math.round((customized / total) * 100) : 0;
        var summaryTemplate = (cybocomaAdmin.strings && cybocomaAdmin.strings.statsSummary) ? cybocomaAdmin.strings.statsSummary : '{customized}/{total} customized ({percent}%)';
        var summaryText = summaryTemplate
            .replace('{customized}', String(customized))
            .replace('{total}', String(total))
            .replace('{percent}', String(percent));

        $('#cybocoma-stats-bar-fill').css('width', percent + '%');
        $('#cybocoma-stats-bar').attr({ 'aria-valuemax': total, 'aria-valuenow': customized });
        $('#cybocoma-stats-text').text(summaryText);

        $tabs.each(function() {
            var count = countCustomized($('#cybocoma-tab-' + $(this).data('tab'))).customized;
            $(this).find('.ccm-n').prop('hidden', count === 0).find('.ccm-n-value').text(count);
        });
    }

    function escapeHtml(text) {
        return $('<div>').text(text || '').html();
    }

    function showMessage(text, type) {
        $message
            .removeClass('cybocoma-message-success cybocoma-message-error')
            .addClass('show cybocoma-message-' + type)
            .html(icon(type === 'error' ? 'warning' : 'yes-alt', 20))
            .append($('<p>').text(text));

        clearTimeout(messageTimer);
        messageTimer = setTimeout(function() {
            $message.removeClass('show').empty();
        }, 5000);

        // Dialogs show the message themselves; do not move the page behind them.
        if (openModals.length) {
            return;
        }

        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        $('html, body').animate({
            scrollTop: $message.offset().top - 50
        }, reduceMotion ? 0 : 300);
    }

    $(document).ready(init);

})(jQuery);

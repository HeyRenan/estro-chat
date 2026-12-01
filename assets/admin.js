(() => {
  function initEstroChatAdmin() {
  function contrastColor(hex, light = '#ffffff', dark = '#0f172a') {
    const clean = (hex || '').replace('#', '').trim();
    const full = clean.length === 3
      ? clean.split('').map((c) => c + c).join('')
      : clean;

    if (!/^[0-9a-fA-F]{6}$/.test(full)) {
      return dark;
    }

    const channels = [
      parseInt(full.slice(0, 2), 16) / 255,
      parseInt(full.slice(2, 4), 16) / 255,
      parseInt(full.slice(4, 6), 16) / 255,
    ];

    const linear = channels.map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
    const lum = 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];

    return lum < 0.198 ? light : dark;
  }

  function expandHex(value) {
    const clean = (value || '').replace('#', '').trim();
    if (/^[0-9a-fA-F]{3}$/.test(clean)) {
      return '#' + clean.split('').map((c) => c + c).join('').toLowerCase();
    }
    if (/^[0-9a-fA-F]{6}$/.test(clean)) {
      return '#' + clean.toLowerCase();
    }
    return '';
  }

  function shapeRadius(shape) {
    if (shape === 'rounded') {
      return '14px';
    }
    if (shape === 'square') {
      return '4px';
    }
    return '999px';
  }

  const form = document.getElementById('estro-chat-form');
  const preview = document.getElementById('estro-chat-preview');
  const viewport = document.getElementById('ec_preview_viewport');
  const widget = document.getElementById('ec_preview_widget');

  if (!form || !preview || !widget) {
    return;
  }

  let styleLabels = { icon: 'Icon only', pill: 'Pill with text' };
  try {
    if (preview.dataset.styleLabels) {
      styleLabels = JSON.parse(preview.dataset.styleLabels);
    }
  } catch (_) {
    // Keep fallback labels if attribute JSON is malformed.
  }

  const styleBadge = document.getElementById('ec_preview_style_badge');
  const previewNotice = document.getElementById('ec_preview_notice');
  const previewTooltip = document.getElementById('ec_preview_tooltip');
  const previewLabel = document.getElementById('ec_preview_label');
  const testLink = document.getElementById('ec_test_link');
  const phoneWarn = document.getElementById('ec_phone_warn');

  const enabledInput = document.getElementById('ec_enabled');
  const phoneInput = document.getElementById('ec_phone');
  const messageInput = document.getElementById('ec_message');
  const buttonLabelInput = document.getElementById('ec_button_label');
  const tooltipInput = document.getElementById('ec_tooltip_text');
  const tooltipAlwaysInput = document.getElementById('ec_tooltip_always');
  const bgColorInput = document.getElementById('ec_bg_color');
  const sizeInput = document.getElementById('ec_size');
  const sizeVal = document.getElementById('ec_size_val');
  const offsetXInput = document.getElementById('ec_offset_x');
  const offsetXVal = document.getElementById('ec_offset_x_val');
  const offsetYInput = document.getElementById('ec_offset_y');
  const offsetYVal = document.getElementById('ec_offset_y_val');
  const delayInput = document.getElementById('ec_delay_seconds');
  const delayVal = document.getElementById('ec_delay_val');
  const showDesktopInput = document.getElementById('ec_show_desktop');
  const showMobileInput = document.getElementById('ec_show_mobile');
  const trackEventsInput = document.getElementById('ec_track_events');

  const pillField = form.querySelector('[data-pill-field]');
  const tooltipToggleField = form.querySelector('[data-tooltip-toggle-field]');
  const visibilityIdsField = form.querySelector('[data-visibility-ids-field]');
  const eventNameField = form.querySelector('[data-event-name-field]');

  const presetsWrap = form.querySelector('[data-presets]');
  let presets = {};
  if (presetsWrap) {
    try {
      presets = JSON.parse(presetsWrap.getAttribute('data-presets') || '{}');
    } catch (_) {
      presets = {};
    }
  }

  function setColorField(id, value) {
    const hexInput = document.getElementById(id);
    if (!hexInput) {
      return;
    }
    hexInput.value = value;
    const swatch = hexInput.closest('[data-color-control]')?.querySelector('[data-color-swatch]');
    const expanded = expandHex(value);
    if (swatch && expanded) {
      swatch.value = expanded;
    }
  }

  function syncActivePreset(current) {
    if (!presetsWrap) {
      return;
    }

    presetsWrap.querySelectorAll('[data-preset]').forEach((button) => {
      const key = button.getAttribute('data-preset');
      const preset = key ? presets[key] : null;
      const matches = Boolean(
        preset
        && preset.style === current.style
        && preset.shape === current.shape
        && preset.animation === current.animation
        && (preset.bg_color || '').toLowerCase() === current.bgColor.toLowerCase()
      );
      button.classList.toggle('is-active', matches);
      button.setAttribute('aria-pressed', matches ? 'true' : 'false');
    });
  }

  function updateTestLink(phoneDigits) {
    if (!testLink) {
      return;
    }

    if (!phoneDigits) {
      testLink.removeAttribute('href');
      testLink.classList.add('is-disabled');
      testLink.setAttribute('aria-disabled', 'true');
      testLink.setAttribute('tabindex', '-1');
      return;
    }

    let url = `https://wa.me/${phoneDigits}`;
    const rawMsg = (messageInput?.value || '').trim();
    if (rawMsg !== '') {
      const siteName = testLink.dataset.siteName || 'Site';
      const siteUrl = testLink.dataset.siteUrl || window.location.origin;
      const resolved = rawMsg
        .replace(/[\r\n]+/g, ' ')
        .replace(/\{page_title\}/g, () => siteName)
        .replace(/\{page_url\}/g, () => siteUrl);
      url += `?text=${encodeURIComponent(resolved)}`;
    }

    testLink.href = url;
    testLink.classList.remove('is-disabled');
    testLink.removeAttribute('aria-disabled');
    testLink.removeAttribute('tabindex');
  }

  function updatePreview() {
    const style = form.querySelector('input[name$="[style]"]:checked')?.value || 'icon';
    const position = form.querySelector('input[name$="[position]"]:checked')?.value || 'right';
    const shape = form.querySelector('input[name$="[shape]"]:checked')?.value || 'round';
    const animation = form.querySelector('input[name$="[animation]"]:checked')?.value || 'none';
    const visibilityMode = form.querySelector('input[name$="[visibility_mode]"]:checked')?.value || 'all';

    const bgColor = expandHex(bgColorInput?.value || '') || '#15803d';
    const fgColor = contrastColor(bgColor);
    const border = fgColor === '#ffffff' ? 'rgb(255 255 255 / 0.16)' : 'rgb(15 23 42 / 0.12)';
    const size = Number(sizeInput?.value || '56');
    const offsetX = Number(offsetXInput?.value || '20');
    const offsetY = Number(offsetYInput?.value || '20');
    const delay = Number(delayInput?.value || '0');

    if (sizeVal) {
      sizeVal.textContent = `${size}px`;
    }
    if (offsetXVal) {
      offsetXVal.textContent = `${offsetX}px`;
    }
    if (offsetYVal) {
      offsetYVal.textContent = `${offsetY}px`;
    }
    if (delayVal) {
      delayVal.textContent = `${delay}s`;
    }
    if (styleBadge) {
      styleBadge.textContent = styleLabels[style] || style;
    }

    pillField?.classList.toggle('is-muted', style !== 'pill');
    const tooltipText = (tooltipInput?.value || '').trim();
    tooltipToggleField?.classList.toggle('is-muted', tooltipText === '');
    visibilityIdsField?.classList.toggle('is-muted', visibilityMode === 'all');
    eventNameField?.classList.toggle('is-muted', !trackEventsInput?.checked);

    widget.className = 'ec-widget';
    widget.classList.add(`ec-widget--${position}`, `ec-widget--${style}`);
    if (animation !== 'none') {
      widget.classList.add(`ec-widget--anim-${animation}`);
    }

    widget.style.setProperty('--ec-bg', bgColor);
    widget.style.setProperty('--ec-fg', fgColor);
    widget.style.setProperty('--ec-border', border);
    widget.style.setProperty('--ec-size', `${size}px`);
    widget.style.setProperty('--ec-radius', shapeRadius(shape));
    widget.style.setProperty('--ec-offset-x', `${Math.min(offsetX, 40)}px`);
    widget.style.setProperty('--ec-offset-y', `${Math.min(offsetY, 64)}px`);

    if (previewLabel) {
      const labelText = (buttonLabelInput?.value || '').trim() || preview.dataset.defaultLabel || 'Chat with us';
      previewLabel.textContent = labelText;
      previewLabel.hidden = style !== 'pill';
    }

    const isMobilePreview = viewport?.classList.contains('ec-preview-viewport--mobile') || false;
    if (previewTooltip) {
      previewTooltip.textContent = tooltipText;
      const showHoverOnly = tooltipText !== '' && !tooltipAlwaysInput?.checked;
      previewTooltip.hidden = tooltipText === '' || (isMobilePreview && showHoverOnly);
      previewTooltip.classList.toggle('is-hover-only', showHoverOnly);
    }

    const phoneDigits = (phoneInput?.value || '').replace(/\D+/g, '').replace(/^0+/, '').slice(0, 15);
    if (phoneWarn) {
      phoneWarn.hidden = !(phoneDigits.length > 0 && phoneDigits.length < 10);
    }
    const enabled = Boolean(enabledInput?.checked);
    const hiddenOnViewport = isMobilePreview ? !showMobileInput?.checked : !showDesktopInput?.checked;

    let noticeText = '';
    if (!enabled) {
      noticeText = preview.dataset.msgDisabled || 'Button is currently disabled.';
    } else if (!phoneDigits) {
      noticeText = preview.dataset.msgNoPhone || 'Enter a WhatsApp number to show on site.';
    } else if (hiddenOnViewport) {
      noticeText = preview.dataset.msgHiddenDevice || 'Hidden on this viewport.';
    }

    if (previewNotice) {
      previewNotice.textContent = noticeText;
      previewNotice.hidden = noticeText === '';
    }
    widget.classList.toggle('is-dimmed', noticeText !== '');

    updateTestLink(phoneDigits);
    syncActivePreset({ style, shape, animation, bgColor });
  }

  presetsWrap?.querySelectorAll('[data-preset]').forEach((button) => {
    button.addEventListener('click', () => {
      const key = button.getAttribute('data-preset');
      const preset = key ? presets[key] : null;
      if (!preset) {
        return;
      }

      const styleRadio = form.querySelector(`input[name$="[style]"][value="${CSS.escape(preset.style)}"]`);
      if (styleRadio) {
        styleRadio.checked = true;
      }

      const shapeRadio = form.querySelector(`input[name$="[shape]"][value="${CSS.escape(preset.shape)}"]`);
      if (shapeRadio) {
        shapeRadio.checked = true;
      }

      const animRadio = form.querySelector(`input[name$="[animation]"][value="${CSS.escape(preset.animation)}"]`);
      if (animRadio) {
        animRadio.checked = true;
      }

      setColorField('ec_bg_color', preset.bg_color || '#15803d');

      if (preset.button_label && buttonLabelInput) {
        buttonLabelInput.value = preset.button_label;
      }

      updatePreview();
    });
  });

  document.querySelectorAll('[data-preview-mode]').forEach((modeBtn) => {
    modeBtn.addEventListener('click', () => {
      const mode = modeBtn.getAttribute('data-preview-mode');
      document.querySelectorAll('[data-preview-mode]').forEach((btn) => {
        btn.setAttribute('aria-pressed', btn === modeBtn ? 'true' : 'false');
      });
      viewport?.classList.toggle('ec-preview-viewport--mobile', mode === 'mobile');
      updatePreview();
    });
  });

  form.querySelectorAll('[data-insert-token]').forEach((chip) => {
    chip.addEventListener('click', () => {
      if (!messageInput) {
        return;
      }
      const token = chip.getAttribute('data-insert-token') || '';
      const start = messageInput.selectionStart ?? messageInput.value.length;
      const end = messageInput.selectionEnd ?? messageInput.value.length;
      const next = messageInput.value.slice(0, start) + token + messageInput.value.slice(end);
      messageInput.value = next.slice(0, 500);
      messageInput.focus();
      const cursor = Math.min(start + token.length, messageInput.value.length);
      messageInput.setSelectionRange(cursor, cursor);
      updatePreview();
    });
  });

  form.querySelectorAll('[data-color-control]').forEach((group) => {
    const swatch = group.querySelector('[data-color-swatch]');
    const hexInput = group.querySelector('[data-color-hex]');

    swatch?.addEventListener('input', () => {
      if (hexInput) {
        hexInput.value = swatch.value;
      }
      updatePreview();
    });

    hexInput?.addEventListener('input', () => {
      const raw = hexInput.value.trim();
      const expanded = expandHex(raw);
      if (expanded && swatch) {
        swatch.value = expanded;
      }
      hexInput.setAttribute('aria-invalid', raw !== '' && !expanded ? 'true' : 'false');
      updatePreview();
    });
  });

  const transferWrap = form.querySelector('[data-transfer]');
  if (transferWrap) {
    const portableKeys = [
      'enabled',
      'phone',
      'message',
      'style',
      'button_label',
      'tooltip_text',
      'tooltip_always',
      'aria_label',
      'position',
      'shape',
      'bg_color',
      'size',
      'offset_x',
      'offset_y',
      'z_index',
      'animation',
      'show_desktop',
      'show_mobile',
      'delay_seconds',
      'open_new_tab',
      'hide_for_logged',
      'excluded_types',
      'track_events',
      'event_name',
      'custom_css',
    ];
    const exportBtn = transferWrap.querySelector('[data-transfer-export]');
    const importBtn = transferWrap.querySelector('[data-transfer-import]');
    const fileInput = transferWrap.querySelector('[data-transfer-file]');
    const statusEl = transferWrap.querySelector('[data-transfer-status]');

    function showTransferStatus(message, isError = false) {
      if (!statusEl) {
        return;
      }
      statusEl.textContent = message;
      statusEl.classList.toggle('is-error', isError);
      statusEl.hidden = !message;
    }

    function collectPortableSettings() {
      const toggle = (name) => Boolean(form.querySelector(`input[name$="[${name}]"]`)?.checked);
      const radio = (name, fallback) => form.querySelector(`input[name$="[${name}]"]:checked`)?.value || fallback;

      return {
        enabled: toggle('enabled'),
        phone: (phoneInput?.value || '').replace(/\D+/g, '').slice(0, 15),
        message: messageInput?.value || '',
        style: radio('style', 'icon'),
        button_label: buttonLabelInput?.value || '',
        tooltip_text: tooltipInput?.value || '',
        tooltip_always: toggle('tooltip_always'),
        aria_label: document.getElementById('ec_aria_label')?.value || '',
        position: radio('position', 'right'),
        shape: radio('shape', 'round'),
        bg_color: bgColorInput?.value.trim() || '#15803d',
        size: Number(sizeInput?.value || 56),
        offset_x: Number(offsetXInput?.value || 20),
        offset_y: Number(offsetYInput?.value || 20),
        z_index: Number(document.getElementById('ec_z_index')?.value || 9990),
        animation: radio('animation', 'none'),
        show_desktop: toggle('show_desktop'),
        show_mobile: toggle('show_mobile'),
        delay_seconds: Number(delayInput?.value || 0),
        open_new_tab: toggle('open_new_tab'),
        hide_for_logged: toggle('hide_for_logged'),
        excluded_types: Array.from(form.querySelectorAll('input[name$="[excluded_types][]"]:checked')).map((el) => el.value),
        track_events: toggle('track_events'),
        event_name: document.getElementById('ec_event_name')?.value || 'whatsapp_click',
        custom_css: document.getElementById('ec_custom_css')?.value || '',
      };
    }

    function applyImportedSettings(data) {
      ['style', 'position', 'shape', 'animation'].forEach((key) => {
        if (typeof data[key] === 'string') {
          const radio = form.querySelector(`input[name$="[${key}]"][value="${CSS.escape(data[key])}"]`);
          if (radio) {
            radio.checked = true;
          }
        }
      });

      const numberClamps = [
        ['size', sizeInput, 44, 76],
        ['offset_x', offsetXInput, 8, 80],
        ['offset_y', offsetYInput, 8, 160],
        ['delay_seconds', delayInput, 0, 30],
        ['z_index', document.getElementById('ec_z_index'), 10, 999999],
      ];
      numberClamps.forEach(([key, input, min, max]) => {
        const raw = data[key];
        const isNum = typeof raw === 'number' && Number.isFinite(raw);
        const isNumStr = typeof raw === 'string' && /^-?\d+(\.\d+)?$/.test(raw.trim());
        if ((isNum || isNumStr) && input) {
          const val = Math.max(min, Math.min(max, Math.round(Number(raw))));
          input.value = String(val);
        }
      });

      if (typeof data.bg_color === 'string' && expandHex(data.bg_color)) {
        setColorField('ec_bg_color', expandHex(data.bg_color));
      }

      if (typeof data.phone === 'string' && phoneInput) {
        const cleanedPhone = data.phone.replace(/\D+/g, '').replace(/^0+/, '').slice(0, 15);
        if (cleanedPhone !== '') {
          phoneInput.value = cleanedPhone;
        }
      }
      if (typeof data.message === 'string' && messageInput) {
        messageInput.value = data.message.slice(0, 500);
      }
      if (typeof data.button_label === 'string' && buttonLabelInput) {
        buttonLabelInput.value = data.button_label.slice(0, 40);
      }
      if (typeof data.tooltip_text === 'string' && tooltipInput) {
        tooltipInput.value = data.tooltip_text.slice(0, 80);
      }

      const ariaInput = document.getElementById('ec_aria_label');
      if (typeof data.aria_label === 'string' && ariaInput) {
        ariaInput.value = data.aria_label.slice(0, 80);
      }

      const eventInput = document.getElementById('ec_event_name');
      if (typeof data.event_name === 'string' && eventInput) {
        eventInput.value = data.event_name.slice(0, 40);
      }

      const customCssInput = document.getElementById('ec_custom_css');
      if (typeof data.custom_css === 'string' && customCssInput) {
        customCssInput.value = data.custom_css;
      }

      ['enabled', 'tooltip_always', 'show_desktop', 'show_mobile', 'open_new_tab', 'hide_for_logged', 'track_events'].forEach((key) => {
        if (typeof data[key] === 'boolean') {
          const checkbox = form.querySelector(`input[type="checkbox"][name$="[${key}]"]`);
          if (checkbox) {
            checkbox.checked = data[key];
          }
        }
      });

      if (Array.isArray(data.excluded_types)) {
        const excludedSet = new Set(data.excluded_types.map((item) => String(item)));
        form.querySelectorAll('input[name$="[excluded_types][]"]').forEach((checkbox) => {
          checkbox.checked = excludedSet.has(checkbox.value);
        });
      }

      updatePreview();
    }

    exportBtn?.addEventListener('click', () => {
      const payload = {
        plugin: 'estro-chat',
        version: transferWrap.getAttribute('data-version') || '1.0.0',
        settings: collectPortableSettings(),
      };
      const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'estro-chat-settings.json';
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.setTimeout(() => URL.revokeObjectURL(url), 1000);
      showTransferStatus(transferWrap.getAttribute('data-msg-exported') || 'Settings exported to JSON.');
    });

    importBtn?.addEventListener('click', () => {
      fileInput?.click();
    });

    fileInput?.addEventListener('change', async () => {
      const file = fileInput.files?.[0];
      if (!file) {
        return;
      }

      const invalidMsg = transferWrap.getAttribute('data-msg-invalid') || 'Invalid Estro Chat JSON file.';
      try {
        const parsed = JSON.parse(await file.text());
        if (parsed && typeof parsed === 'object' && !Array.isArray(parsed) && typeof parsed.plugin === 'string' && parsed.plugin !== 'estro-chat') {
          showTransferStatus(invalidMsg, true);
          return;
        }
        const candidate = (parsed && typeof parsed === 'object' && !Array.isArray(parsed) && parsed.settings && typeof parsed.settings === 'object' && !Array.isArray(parsed.settings))
          ? parsed.settings
          : parsed;

        if (!candidate || typeof candidate !== 'object' || Array.isArray(candidate)) {
          showTransferStatus(invalidMsg, true);
          return;
        }

        const hasKnownKey = portableKeys.some((key) => Object.prototype.hasOwnProperty.call(candidate, key));
        if (!hasKnownKey) {
          showTransferStatus(invalidMsg, true);
          return;
        }

        applyImportedSettings(candidate);
        showTransferStatus(transferWrap.getAttribute('data-msg-imported') || 'Settings loaded into preview. Click "Save changes" to apply.');
      } catch (_) {
        showTransferStatus(invalidMsg, true);
      } finally {
        fileInput.value = '';
      }
    });
  }

  form.addEventListener('input', updatePreview);
  form.addEventListener('change', updatePreview);

  const resetBtn = document.querySelector('[data-confirm-reset]');
  resetBtn?.addEventListener('click', (event) => {
    const message = resetBtn.getAttribute('data-confirm-reset') || 'Restore defaults?';
    if (!window.confirm(message)) {
      event.preventDefault();
    }
  });

  updatePreview();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEstroChatAdmin, { once: true });
  } else {
    initEstroChatAdmin();
  }
})();

(() => {
  function initSutilChat() {
    document.querySelectorAll('[data-sutil-chat]').forEach((root) => {
      const delay = Number(root.getAttribute('data-delay') || '0');
      if (delay > 0) {
        window.setTimeout(() => {
          root.classList.add('is-visible');
        }, delay * 1000);
      }

      const button = root.querySelector('.sutil-chat__btn');
      if (!button) {
        return;
      }

      root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
          root.classList.add('sutil-chat--tooltip-dismissed');
        }
      });
      root.addEventListener('mouseleave', () => {
        root.classList.remove('sutil-chat--tooltip-dismissed');
      });
      root.addEventListener('focusout', () => {
        root.classList.remove('sutil-chat--tooltip-dismissed');
      });

      if (root.getAttribute('data-track') !== '1') {
        return;
      }

      button.addEventListener('click', () => {
        const eventName = root.getAttribute('data-event') || 'whatsapp_click';
        const phone = root.getAttribute('data-phone') || '';
        const detail = {
          event: eventName,
          phone,
          page_url: window.location.href,
          page_title: document.title,
        };

        const hasGtag = typeof window.gtag === 'function';
        const hasGtm = Boolean(window.google_tag_manager);

        if (hasGtag) {
          window.gtag('event', eventName, {
            event_category: 'engagement',
            event_label: phone,
            page_location: detail.page_url,
            transport_type: 'beacon',
          });
        }

        if (Array.isArray(window.dataLayer) && (hasGtm || !hasGtag)) {
          window.dataLayer.push({
            event: eventName,
            sutil_chat_phone: phone,
            page_url: detail.page_url,
            page_title: detail.page_title,
          });
        }

        window.dispatchEvent(new CustomEvent('sutil-chat:click', { detail }));
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSutilChat, { once: true });
  } else {
    initSutilChat();
  }
})();

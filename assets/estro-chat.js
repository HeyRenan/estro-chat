document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-estro-chat]').forEach((root) => {
    const delay = Number(root.getAttribute('data-delay') || '0');
    if (delay > 0) {
      window.setTimeout(() => {
        root.classList.add('is-visible');
        root.removeAttribute('aria-hidden');
      }, delay * 1000);
    }

    if (root.getAttribute('data-track') !== '1') {
      return;
    }

    const button = root.querySelector('.estro-chat__btn');
    if (!button) {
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

      if (Array.isArray(window.dataLayer)) {
        window.dataLayer.push({
          event: eventName,
          estro_chat_phone: phone,
          page_url: detail.page_url,
          page_title: detail.page_title,
        });
      }

      if (typeof window.gtag === 'function') {
        window.gtag('event', eventName, {
          event_category: 'engagement',
          event_label: phone,
          page_location: detail.page_url,
        });
      }

      window.dispatchEvent(new CustomEvent('estro-chat:click', { detail }));
    });
  });
});

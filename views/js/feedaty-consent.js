/**
 * Copyright 2026 Tecnoacquisti.com
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
(() => {
  'use strict';

  if (window.feedatyConsentController) return;
  window.feedatyConsentController = true;

  const selector = 'template[data-feedaty-pending]';
  const mounted = new Map();
  let sdk = null;
  let queued = false;
  let leaving = false;
  let subscribed = false;

  function allowed() {
    try {
      return !!window.artCookieMedia && window.artCookieMedia.blocked() === false;
    } catch (error) {
      return false;
    }
  }

  function refreshWidgets() {
    const widget = window.FeedatyWidget;
    if (!leaving && allowed() && widget && typeof widget.init === 'function') {
      widget.firstLoad = true;
      widget.init();
    }
  }

  function revoke() {
    if (!sdk || leaving) return;
    leaving = true;
    mounted.forEach((widget) => widget.remove());
    mounted.clear();
    sdk.remove();
    // Removing a script does not unload its timers or listeners. Reopen as GET.
    window.location.replace(window.location.href.split('#')[0]);
  }

  function sync(force = false) {
    if (leaving) return;
    if (!allowed()) {
      revoke();
      return;
    }

    mounted.forEach((widget, template) => {
      if (!template.isConnected) {
        widget.remove();
        mounted.delete(template);
      }
    });
    let added = false;
    let merchant = '';
    document.querySelectorAll(selector).forEach((template) => {
      if (mounted.has(template)) return;
      const code = template.dataset.feedatyPending;
      if (!/^[a-zA-Z0-9_-]{1,80}$/.test(code)) return;
      const root = template.content.firstElementChild;
      if (!root || !root.matches('div.feedaty_widget')) return;
      merchant = code;
      const widget = root.cloneNode(false);
      template.after(widget);
      mounted.set(template, widget);
      added = true;
    });
    if (sdk) {
      if (added || force) refreshWidgets();
      return;
    }
    if (!merchant || !allowed()) return;

    sdk = document.createElement('script');
    sdk.async = true;
    sdk.src = 'https://widget.feedaty.com/v3.0.0/js/2021/' + merchant + '/feedaty.min.js';
    document.head.appendChild(sdk);
  }

  function schedule() {
    if (queued || leaving) return;
    queued = true;
    window.setTimeout(() => {
      queued = false;
      sync();
    }, 0);
  }

  function start() {
    if (!subscribed && window.prestashop && typeof window.prestashop.on === 'function') {
      subscribed = true;
      window.prestashop.on('updatedProduct', () => sync(true));
    }
    sync();
  }

  // The banner exposes a state getter but no external media subscription.
  document.addEventListener('click', schedule, true);
  document.addEventListener('change', schedule, true);
  document.addEventListener('visibilitychange', schedule);
  window.addEventListener('pageshow', schedule);
  let granted = false;
  window.setInterval(() => {
    const current = allowed();
    if (current !== granted || (!current && sdk)) {
      granted = current;
      schedule();
    }
  }, 500);

  const observer = new MutationObserver((records) => {
    if (records.some((record) => Array.from(record.addedNodes).some(
      (node) => node.nodeType === 1 && (node.matches(selector) || node.querySelector(selector)),
    ))) schedule();
  });
  observer.observe(document.documentElement, { childList: true, subtree: true });
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();

/**
 * Apex Auto - shared frontend behavior (no external dependencies)
 * Handles: theme toggle, mobile drawer, snackbar, dialogs, saved vehicles (localStorage),
 * CSRF-aware fetch helper, and small utilities.
 */
(() => {
  'use strict';

  const APP_BASE = document.querySelector('meta[name="app-base"]')?.content || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const SAVED_KEY = 'apex_saved_vehicles';

  function u(path) {
    if (!path) return APP_BASE || '/';
    if (/^https?:\/\//i.test(path)) return path;
    const clean = path.startsWith('/') ? path : '/' + path;
    return (APP_BASE || '') + clean;
  }

  function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || CSRF;
  }

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatLkr(amount) {
    const n = Number(amount || 0);
    return 'LKR ' + n.toLocaleString('en-US');
  }

  function formatKm(km) {
    const n = Number(km || 0);
    return n.toLocaleString('en-US') + ' km';
  }

  /* Theme */
  function getTheme() {
    return document.documentElement.getAttribute('data-theme') || 'light';
  }
  function setTheme(theme) {
    const next = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem('apex_theme', next); } catch (e) {}
    const btn = document.getElementById('themeToggle');
    if (btn) {
      const isDark = next === 'dark';
      btn.setAttribute('aria-pressed', String(isDark));
      btn.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
      btn.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
    }
  }
  function initTheme() {
    let theme = 'light';
    try {
      theme = localStorage.getItem('apex_theme') || ((window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light');
    } catch (e) {}
    setTheme(theme);
    document.getElementById('themeToggle')?.addEventListener('click', () => {
      setTheme(getTheme() === 'dark' ? 'light' : 'dark');
    });
  }

  /* Mobile drawer */
  function initDrawer() {
    const drawer = document.getElementById('mobileDrawer');
    const toggle = document.getElementById('mobileNavToggle');
    if (!drawer || !toggle) return;
    const scrim = document.getElementById('mobileDrawerScrim');
    const closeBtns = drawer.querySelectorAll('[data-drawer-close]');
    const panel = drawer.querySelector('.mobile-drawer-panel');

    function open() {
      drawer.classList.add('open');
      drawer.setAttribute('aria-hidden', 'false');
      toggle.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      // focus first focusable
      const first = panel?.querySelector('button, a, input');
      first && first.focus();
    }
    function close() {
      drawer.classList.remove('open');
      drawer.setAttribute('aria-hidden', 'true');
      toggle.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      toggle.focus();
    }
    toggle.addEventListener('click', open);
    scrim?.addEventListener('click', close);
    closeBtns.forEach(btn => btn.addEventListener('click', close));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && drawer.classList.contains('open')) close();
    });
    // Close when clicking a nav link (for same-page anchors)
    drawer.querySelectorAll('a.drawer-link').forEach(a => a.addEventListener('click', close));
  }

  /* Sticky header shadow */
  function initHeaderScroll() {
    const bar = document.getElementById('topAppBar');
    if (!bar) return;
    const onScroll = () => bar.classList.toggle('scrolled', window.scrollY > 6);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* Snackbar */
  let snackbarTimer = null;
  function showSnackbar(message, type = 'info', duration = 3200) {
    const el = document.getElementById('snackbar');
    if (!el) return;
    el.textContent = message;
    el.className = 'snackbar show ' + (type === 'error' ? 'error' : type === 'success' ? 'success' : '');
    clearTimeout(snackbarTimer);
    snackbarTimer = setTimeout(() => { el.classList.remove('show'); }, duration);
  }

  /* Dialog helpers */
  function openDialog(dialogOrId) {
    const dialog = typeof dialogOrId === 'string' ? document.getElementById(dialogOrId) : dialogOrId;
    if (!dialog) return;
    dialog.classList.add('open');
    dialog.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    const first = dialog.querySelector('button:not([data-dialog-close]), [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
    first && first.focus();
  }
  function closeDialog(dialogOrId) {
    const dialog = typeof dialogOrId === 'string' ? document.getElementById(dialogOrId) : dialogOrId;
    if (!dialog) return;
    dialog.classList.remove('open');
    dialog.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.dialog-backdrop.open, .mobile-drawer.open, .lightbox.open')) {
      document.body.style.overflow = '';
    }
  }
  function initDialogs() {
    document.querySelectorAll('.dialog-backdrop').forEach(backdrop => {
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) closeDialog(backdrop);
      });
      backdrop.querySelectorAll('[data-dialog-close]').forEach(btn => {
        btn.addEventListener('click', () => closeDialog(backdrop));
      });
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.dialog-backdrop.open').forEach(d => closeDialog(d));
      }
    });
  }

  /* Saved vehicles (localStorage) */
  function getSavedIds() {
    try {
      const raw = localStorage.getItem(SAVED_KEY);
      const arr = raw ? JSON.parse(raw) : [];
      return Array.isArray(arr) ? arr.map(String) : [];
    } catch (e) { return []; }
  }
  function setSavedIds(ids) {
    try { localStorage.setItem(SAVED_KEY, JSON.stringify([...new Set(ids.map(String))])); } catch (e) {}
    updateSavedBadge();
    syncSaveButtons();
  }
  function isSaved(id) {
    return getSavedIds().includes(String(id));
  }
  function toggleSaved(id) {
    const sid = String(id);
    const ids = getSavedIds();
    const idx = ids.indexOf(sid);
    if (idx >= 0) ids.splice(idx, 1); else ids.push(sid);
    setSavedIds(ids);
    return ids.includes(sid);
  }
  function updateSavedBadge() {
    const badge = document.getElementById('savedCountBadge');
    if (badge) badge.textContent = String(getSavedIds().length);
  }
  function syncSaveButtons() {
    document.querySelectorAll('[data-save-vehicle]').forEach(btn => {
      const id = btn.getAttribute('data-save-vehicle');
      const saved = isSaved(id);
      btn.classList.toggle('saved', saved);
      btn.setAttribute('aria-pressed', String(saved));
      btn.setAttribute('aria-label', saved ? 'Remove from saved vehicles' : 'Save vehicle');
      const label = btn.querySelector('[data-save-label]');
      if (label) label.textContent = saved ? 'Saved' : 'Save';
      // update heart icon fill
      const path = btn.querySelector('svg path');
      if (path) {
        path.setAttribute('fill', saved ? 'currentColor' : 'none');
        path.setAttribute('stroke', 'currentColor');
        path.setAttribute('stroke-width', '1.8');
      }
    });
  }
  function initSaveButtons() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-save-vehicle]');
      if (!btn) return;
      e.preventDefault();
      const id = btn.getAttribute('data-save-vehicle');
      const saved = toggleSaved(id);
      showSnackbar(saved ? 'Vehicle saved to your list.' : 'Vehicle removed from saved list.', 'success', 2200);
    });
    updateSavedBadge();
    syncSaveButtons();
  }

  /* Fetch helper */
  async function apiFetch(url, options = {}) {
    const opts = { ...options };
    opts.headers = new Headers(opts.headers || {});
    const method = (opts.method || 'GET').toUpperCase();
    if (method !== 'GET' && method !== 'HEAD') {
      if (!opts.headers.has('X-CSRF-Token')) opts.headers.set('X-CSRF-Token', getCsrf());
    }
    if (!opts.headers.has('Accept')) opts.headers.set('Accept', 'application/json');
    // Don't set Content-Type for FormData (browser sets boundary)
    if (opts.body && !(opts.body instanceof FormData) && !opts.headers.has('Content-Type') && typeof opts.body === 'object') {
      opts.headers.set('Content-Type', 'application/json');
      opts.body = JSON.stringify(opts.body);
    }
    const res = await fetch(u(url), opts);
    const contentType = res.headers.get('content-type') || '';
    let data = null;
    if (contentType.includes('application/json')) {
      data = await res.json();
    } else {
      const text = await res.text();
      data = { ok: res.ok, message: text };
    }
    if (!res.ok) {
      const err = new Error((data && (data.error || data.message)) || 'Request failed.');
      err.status = res.status;
      err.data = data;
      throw err;
    }
    return data;
  }

  /* Form helper */
  function serializeForm(form) {
    return new FormData(form);
  }
  function setButtonLoading(btn, loading, loadingText = 'Please wait...') {
    if (!btn) return;
    if (loading) {
      btn.dataset.originalText = btn.textContent;
      btn.textContent = loadingText;
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
    } else {
      btn.textContent = btn.dataset.originalText || btn.textContent;
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
    }
  }
  function clearFieldErrors(form) {
    form.querySelectorAll('.field-error').forEach(el => { el.textContent = ''; });
    form.querySelectorAll('.has-error').forEach(el => el.classList.remove('has-error'));
  }
  function showFieldError(form, name, message) {
    const err = form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);
    if (err) err.textContent = message;
    const field = form.querySelector(`[name="${CSS.escape(name)}"]`)?.closest('.field');
    if (field) field.classList.add('has-error');
  }

  function initPageFlashAutoHide() {
    const flash = document.querySelector('.page-flash');
    if (flash) setTimeout(() => { flash.style.opacity = '0'; }, 5000);
  }

  // Expose global helpers for page scripts
  window.ApexAuto = {
    APP_BASE, u, getCsrf, escapeHtml, formatLkr, formatKm,
    showSnackbar, openDialog, closeDialog, apiFetch,
    getSavedIds, setSavedIds, isSaved, toggleSaved, syncSaveButtons, updateSavedBadge,
    serializeForm, setButtonLoading, clearFieldErrors, showFieldError
  };

  document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initDrawer();
    initHeaderScroll();
    initDialogs();
    initSaveButtons();
    initPageFlashAutoHide();
  });
})();

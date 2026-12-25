/**
 * Vehicle detail page: gallery/lightbox, share, finance calculator, inquiry/test-drive AJAX.
 */
(() => {
  'use strict';
  const A = window.ApexAuto;
  if (!A) return;

  function initGallery() {
    const gallery = document.getElementById('vehicleGallery');
    const mainImg = document.getElementById('galleryMainImage');
    if (!gallery || !mainImg) return;

    const thumbs = Array.from(gallery.querySelectorAll('.gallery-thumb'));
    const images = thumbs.length
      ? thumbs.map(t => ({ src: t.dataset.image, alt: t.querySelector('img')?.alt || 'Vehicle image' }))
      : [{ src: mainImg.getAttribute('src'), alt: mainImg.getAttribute('alt') || 'Vehicle image' }];

    let index = 0;
    const counter = document.getElementById('galleryCounter');
    const prev = document.getElementById('galleryPrev');
    const next = document.getElementById('galleryNext');
    const openBtn = document.getElementById('galleryOpenLightbox');

    function render() {
      const item = images[index];
      if (!item) return;
      mainImg.src = item.src;
      mainImg.alt = item.alt;
      thumbs.forEach((t, i) => t.classList.toggle('active', i === index));
      if (counter) counter.textContent = (index + 1) + ' / ' + images.length;
    }
    function go(delta) {
      index = (index + delta + images.length) % images.length;
      render();
      syncLightbox();
    }
    function setIndex(i) {
      index = Math.max(0, Math.min(images.length - 1, i));
      render();
      syncLightbox();
    }

    prev?.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); go(-1); });
    next?.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); go(1); });
    thumbs.forEach((t, i) => t.addEventListener('click', () => setIndex(i)));

    // Lightbox
    const lightbox = document.getElementById('galleryLightbox');
    const lbImg = document.getElementById('lightboxImage');
    const lbCaption = document.getElementById('lightboxCaption');
    const lbClose = document.getElementById('lightboxClose');
    const lbPrev = document.getElementById('lightboxPrev');
    const lbNext = document.getElementById('lightboxNext');

    function syncLightbox() {
      if (!lightbox || !lightbox.classList.contains('open')) return;
      const item = images[index];
      lbImg.src = item.src;
      lbImg.alt = item.alt;
      lbCaption.textContent = (gallery.dataset.vehicleTitle || 'Vehicle') + ' — Image ' + (index + 1) + ' of ' + images.length;
    }
    function openLightbox() {
      if (!lightbox) return;
      lightbox.classList.add('open');
      lightbox.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      syncLightbox();
      lbClose?.focus();
    }
    function closeLightbox() {
      if (!lightbox) return;
      lightbox.classList.remove('open');
      lightbox.setAttribute('aria-hidden', 'true');
      if (!document.querySelector('.dialog-backdrop.open, .mobile-drawer.open')) document.body.style.overflow = '';
      openBtn?.focus();
    }

    openBtn?.addEventListener('click', (e) => { e.preventDefault(); openLightbox(); });
    mainImg.addEventListener('click', (e) => { if (e.target === mainImg) openLightbox(); });
    lbClose?.addEventListener('click', closeLightbox);
    lbPrev?.addEventListener('click', () => go(-1));
    lbNext?.addEventListener('click', () => go(1));
    lightbox?.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });

    document.addEventListener('keydown', (e) => {
      const lbOpen = lightbox && lightbox.classList.contains('open');
      if (lbOpen) {
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') go(-1);
        if (e.key === 'ArrowRight') go(1);
      }
    });

    // touch swipe on main image
    let touchStartX = null;
    const main = document.getElementById('galleryMain');
    main?.addEventListener('touchstart', (e) => { touchStartX = e.changedTouches[0].clientX; }, { passive: true });
    main?.addEventListener('touchend', (e) => {
      if (touchStartX == null) return;
      const dx = e.changedTouches[0].clientX - touchStartX;
      if (Math.abs(dx) > 40) go(dx < 0 ? 1 : -1);
      touchStartX = null;
    }, { passive: true });
  }

  function initShare() {
    const btn = document.getElementById('shareVehicleBtn');
    if (!btn) return;
    btn.addEventListener('click', async () => {
      const title = btn.dataset.title || document.title;
      const url = new URL(btn.dataset.url || window.location.href, window.location.origin).href;
      try {
        if (navigator.share) {
          await navigator.share({ title, text: 'Check out this vehicle on Apex Auto', url });
          A.showSnackbar('Share dialog opened.', 'success', 1800);
          return;
        }
      } catch (e) {
        // user cancelled or share failed; fall back to clipboard
        if (e && e.name === 'AbortError') return;
      }
      try {
        await navigator.clipboard.writeText(url);
        A.showSnackbar('Link copied to clipboard.', 'success');
      } catch (e) {
        // fallback
        const ta = document.createElement('textarea');
        ta.value = url;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); A.showSnackbar('Link copied to clipboard.', 'success'); }
        catch (err) { A.showSnackbar('Could not copy link.', 'error'); }
        document.body.removeChild(ta);
      }
    });
  }

  function initCalculator() {
    const priceInput = document.getElementById('calcPrice');
    const downInput = document.getElementById('calcDownPayment');
    const termRange = document.getElementById('calcTerm');
    const termNumber = document.getElementById('calcTermNumber');
    const rateInput = document.getElementById('calcRate');
    if (!priceInput || !downInput || !termRange || !rateInput) return;

    const outMonthly = document.getElementById('calcMonthly');
    const outMonths = document.getElementById('calcMonthsLabel');
    const outPrice = document.getElementById('calcOutPrice');
    const outDown = document.getElementById('calcOutDown');
    const outFinance = document.getElementById('calcOutFinance');
    const outInterest = document.getElementById('calcOutInterest');
    const outTotal = document.getElementById('calcOutTotal');
    const termValue = document.getElementById('calcTermValue');
    const hint = document.getElementById('calcDownPaymentHint');
    const modeBtns = Array.from(document.querySelectorAll('[data-dp-mode]'));

    let downMode = 'lkr'; // 'lkr' | 'percent'
    let lastPrice = Number(priceInput.value || 0);

    function clamp(n, min, max) { return Math.min(max, Math.max(min, n)); }
    function fmt(n) { return A.formatLkr(Math.round(n)); }

    function getDownPaymentLkr(price) {
      const raw = Number(downInput.value || 0);
      if (downMode === 'percent') {
        const pct = clamp(raw, 0, 100);
        return { lkr: price * (pct / 100), pct: pct };
      }
      const lkr = clamp(raw, 0, price);
      const pct = price > 0 ? (lkr / price) * 100 : 0;
      return { lkr, pct };
    }

    function updateModeButtons() {
      modeBtns.forEach(btn => {
        const active = btn.dataset.dpMode === downMode;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-pressed', String(active));
      });
      downInput.step = downMode === 'percent' ? '1' : '10000';
      downInput.min = '0';
      downInput.max = downMode === 'percent' ? '100' : String(Math.max(0, Number(priceInput.value || 0)));
      downInput.placeholder = downMode === 'percent' ? 'e.g. 30' : 'e.g. 3,000,000';
    }

    function syncTerm(fromRange) {
      const v = clamp(parseInt((fromRange ? termRange.value : termNumber.value) || '60', 10), 12, 84);
      termRange.value = String(v);
      termNumber.value = String(v);
      termValue.textContent = v + ' months';
      outMonths.textContent = String(v);
      const pct = ((v - 12) / (84 - 12)) * 100;
      termRange.style.setProperty('--range-pct', pct + '%');
    }

    function calculate() {
      const price = Math.max(0, Number(priceInput.value || 0));
      const dp = getDownPaymentLkr(price);
      const downLkr = clamp(dp.lkr, 0, price);
      const principal = Math.max(0, price - downLkr);
      const months = clamp(parseInt(termRange.value || '60', 10), 12, 84);
      const annualRate = Math.max(0, Number(rateInput.value || 0));
      const monthlyRate = (annualRate / 100) / 12;

      let monthly = 0;
      if (principal <= 0) {
        monthly = 0;
      } else if (monthlyRate === 0) {
        monthly = principal / months;
      } else {
        const pow = Math.pow(1 + monthlyRate, months);
        monthly = principal * (monthlyRate * pow) / (pow - 1);
      }

      const totalPayable = monthly * months;
      const totalInterest = Math.max(0, totalPayable - principal);

      outMonthly.textContent = fmt(monthly);
      outPrice.textContent = fmt(price);
      outDown.textContent = fmt(downLkr) + (price > 0 ? ` (${dp.pct.toFixed(1)}%)` : '');
      outFinance.textContent = fmt(principal);
      outInterest.textContent = fmt(totalInterest);
      outTotal.textContent = fmt(totalPayable + downLkr);
      hint.textContent = downMode === 'percent'
        ? `Equivalent to ${fmt(downLkr)}.`
        : `Equivalent to ${dp.pct.toFixed(1)}% of vehicle price.`;

      lastPrice = price;
    }

    function onPriceChange() {
      const newPrice = Math.max(0, Number(priceInput.value || 0));
      if (downMode === 'lkr') {
        // keep percent roughly stable if price changes? Better keep LKR but clamp.
        downInput.max = String(newPrice);
        if (Number(downInput.value) > newPrice) downInput.value = String(Math.round(newPrice * 0.3));
      } else {
        // percent stays same, hint updates
      }
      calculate();
    }

    modeBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const newMode = btn.dataset.dpMode;
        if (newMode === downMode) return;
        const price = Math.max(0, Number(priceInput.value || 0));
        const dp = getDownPaymentLkr(price);
        downMode = newMode;
        if (downMode === 'percent') {
          downInput.value = String(Number(dp.pct.toFixed(1)));
        } else {
          downInput.value = String(Math.round(dp.lkr));
        }
        updateModeButtons();
        calculate();
      });
    });

    [priceInput, downInput, rateInput].forEach(el => el.addEventListener('input', () => {
      if (el === priceInput) onPriceChange(); else calculate();
    }));
    termRange.addEventListener('input', () => { syncTerm(true); calculate(); });
    termNumber.addEventListener('input', () => { syncTerm(false); calculate(); });

    // Keep slider fill in sync for rate-less slider (term)
    syncTerm(true);
    updateModeButtons();
    calculate();
  }

  function initLeadForms() {
    const inquiryForm = document.getElementById('inquiryForm');
    const testDriveForm = document.getElementById('testDriveForm');

    async function handleSubmit(form, e) {
      e.preventDefault();
      A.clearFieldErrors(form);
      const submitBtn = form.querySelector('button[type="submit"]');
      A.setButtonLoading(submitBtn, true, 'Sending...');

      try {
        const fd = new FormData(form);
        const data = await A.apiFetch('/api/leads.php', { method: 'POST', body: fd });
        A.showSnackbar(data.message || 'Request submitted successfully.', 'success', 4000);
        form.reset();
        // restore hidden defaults
        form.querySelectorAll('input[type="hidden"]').forEach(input => {
          if (input.name === 'type' || input.name === 'vehicle_id' || input.name === 'csrf_token') {
            // keep original values (reset clears them in some browsers? no, reset restores defaults)
          }
        });
        // Refill hidden values after reset because reset restores defaultValue
        // (defaultValue is preserved, so no action needed)

        // Close dialog if inside one
        const dialog = form.closest('.dialog-backdrop');
        if (dialog) A.closeDialog(dialog);

        // Refill inquiry message default if it's the inquiry form
        if (form.id === 'inquiryForm') {
          const title = document.querySelector('[data-vehicle-title]')?.dataset.vehicleTitle || '';
          const msg = form.querySelector('[name="message"]');
          if (msg && !msg.value && title) msg.value = "I'm interested in this " + title + ". Please share more details.";
        }
      } catch (err) {
        const data = err.data;
        if (data && data.errors) {
          Object.entries(data.errors).forEach(([name, msg]) => A.showFieldError(form, name, msg));
        }
        A.showSnackbar((data && data.error) || err.message || 'Could not submit. Please try again.', 'error', 4500);
      } finally {
        A.setButtonLoading(submitBtn, false);
      }
    }

    inquiryForm?.addEventListener('submit', (e) => handleSubmit(inquiryForm, e));
    testDriveForm?.addEventListener('submit', (e) => handleSubmit(testDriveForm, e));
  }

  function initDialogTriggers() {
    document.querySelectorAll('[data-dialog-target]').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-dialog-target');
        if (id) A.openDialog(id);
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initGallery();
    initShare();
    initCalculator();
    initLeadForms();
    initDialogTriggers();
  });
})();

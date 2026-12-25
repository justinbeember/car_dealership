/**
 * Trade-in and service forms: async submission to /api/leads.php
 */
(() => {
  'use strict';
  const A = window.ApexAuto;
  if (!A) return;

  function bindAsyncLeadForm(formId, options = {}) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      A.clearFieldErrors(form);

      // Basic client-side checks (server validates too)
      let ok = true;
      form.querySelectorAll('[required]').forEach(input => {
        if (!String(input.value || '').trim()) {
          ok = false;
          A.showFieldError(form, input.name, 'This field is required.');
        }
      });
      if (!ok) {
        A.showSnackbar('Please fill in the required fields.', 'error');
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"]');
      A.setButtonLoading(submitBtn, true, options.loadingText || 'Submitting...');

      try {
        const fd = new FormData(form);
        const data = await A.apiFetch('/api/leads.php', { method: 'POST', body: fd });
        A.showSnackbar(data.message || 'Submitted successfully.', 'success', 4500);
        form.reset();
        // reset file preview if any
        const preview = form.querySelector('.upload-preview');
        if (preview) preview.innerHTML = '';
      } catch (err) {
        const data = err.data;
        if (data && data.errors) {
          Object.entries(data.errors).forEach(([name, msg]) => A.showFieldError(form, name, msg));
        }
        A.showSnackbar((data && data.error) || err.message || 'Submission failed. Please try again.', 'error', 4500);
      } finally {
        A.setButtonLoading(submitBtn, false);
      }
    });
  }

  function initTradeInPreview() {
    const input = document.getElementById('tradePhoto');
    const preview = document.getElementById('tradePhotoPreview');
    if (!input || !preview) return;
    input.addEventListener('change', () => {
      preview.innerHTML = '';
      const file = input.files && input.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) return;
      const img = document.createElement('img');
      img.alt = 'Selected vehicle photo preview';
      img.src = URL.createObjectURL(file);
      img.onload = () => URL.revokeObjectURL(img.src);
      preview.appendChild(img);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindAsyncLeadForm('tradeInForm', { loadingText: 'Submitting...' });
    bindAsyncLeadForm('serviceForm', { loadingText: 'Booking...' });
    initTradeInPreview();
  });
})();

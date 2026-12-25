/**
 * Admin interactions: vehicle status toggle (AJAX), lead status/notes (AJAX), image upload preview.
 */
(() => {
  'use strict';
  const A = window.ApexAuto;
  if (!A) return;

  function initVehicleStatusToggles() {
    document.querySelectorAll('.js-vehicle-status').forEach(select => {
      let previous = select.value;
      select.addEventListener('focus', () => { previous = select.value; });
      select.addEventListener('change', async () => {
        const vehicleId = select.dataset.vehicleId;
        const status = select.value;
        select.disabled = true;
        try {
          const fd = new FormData();
          fd.append('csrf_token', A.getCsrf());
          fd.append('vehicle_id', vehicleId);
          fd.append('status', status);
          const data = await A.apiFetch('/admin/api/vehicle_status.php', { method: 'POST', body: fd });
          previous = status;
          A.showSnackbar(data.message || 'Status updated.', 'success', 2200);
        } catch (err) {
          console.error(err);
          select.value = previous;
          A.showSnackbar((err.data && err.data.error) || err.message || 'Could not update status.', 'error');
        } finally {
          select.disabled = false;
        }
      });
    });
  }

  function initLeadStatusUpdates() {
    document.querySelectorAll('.js-lead-status').forEach(select => {
      let previous = select.value;
      select.addEventListener('focus', () => { previous = select.value; });
      select.addEventListener('change', async () => {
        const leadId = select.dataset.leadId;
        const status = select.value;
        select.disabled = true;
        try {
          const fd = new FormData();
          fd.append('csrf_token', A.getCsrf());
          fd.append('lead_id', leadId);
          fd.append('status', status);
          const data = await A.apiFetch('/admin/api/lead_update.php', { method: 'POST', body: fd });
          previous = status;
          A.showSnackbar(data.message || 'Lead status updated.', 'success', 2200);
        } catch (err) {
          console.error(err);
          select.value = previous;
          A.showSnackbar((err.data && err.data.error) || err.message || 'Could not update lead status.', 'error');
        } finally {
          select.disabled = false;
        }
      });
    });
  }

  function initLeadNotes() {
    document.querySelectorAll('.js-save-lead-notes').forEach(btn => {
      btn.addEventListener('click', async () => {
        const leadId = btn.dataset.leadId;
        const textarea = document.querySelector(`.js-lead-notes[data-lead-id="${CSS.escape(leadId)}"]`);
        const statusEl = document.querySelector(`[data-note-status="${CSS.escape(leadId)}"]`);
        if (!textarea) return;
        btn.disabled = true;
        if (statusEl) statusEl.textContent = 'Saving...';
        try {
          const fd = new FormData();
          fd.append('csrf_token', A.getCsrf());
          fd.append('lead_id', leadId);
          fd.append('notes', textarea.value);
          const data = await A.apiFetch('/admin/api/lead_update.php', { method: 'POST', body: fd });
          if (statusEl) statusEl.textContent = 'Saved';
          A.showSnackbar(data.message || 'Notes saved.', 'success', 1800);
          setTimeout(() => { if (statusEl && statusEl.textContent === 'Saved') statusEl.textContent = ''; }, 2000);
        } catch (err) {
          console.error(err);
          if (statusEl) statusEl.textContent = 'Save failed';
          A.showSnackbar((err.data && err.data.error) || err.message || 'Could not save notes.', 'error');
        } finally {
          btn.disabled = false;
        }
      });
    });
  }

  function initImagePreviews() {
    const input = document.getElementById('vImages');
    const preview = document.getElementById('newImagesPreview');
    if (!input || !preview) return;
    input.addEventListener('change', () => {
      preview.innerHTML = '';
      const files = Array.from(input.files || []).filter(f => f.type.startsWith('image/'));
      files.slice(0, 12).forEach(file => {
        const img = document.createElement('img');
        img.alt = 'New image preview';
        img.src = URL.createObjectURL(file);
        img.onload = () => URL.revokeObjectURL(img.src);
        preview.appendChild(img);
      });
      if (files.length > 12) {
        const more = document.createElement('span');
        more.className = 'small muted';
        more.textContent = `+${files.length - 12} more`;
        preview.appendChild(more);
      }
    });

    const dropZone = document.getElementById('imageDropZone');
    if (dropZone) {
      ['dragenter', 'dragover'].forEach(evt => dropZone.addEventListener(evt, (e) => { e.preventDefault(); dropZone.style.borderColor = 'var(--md-sys-color-primary)'; dropZone.style.background = 'var(--md-sys-state-hover)'; }));
      ['dragleave', 'drop'].forEach(evt => dropZone.addEventListener(evt, (e) => { e.preventDefault(); dropZone.style.borderColor = ''; dropZone.style.background = ''; }));
      dropZone.addEventListener('drop', (e) => {
        if (!e.dataTransfer || !e.dataTransfer.files || !e.dataTransfer.files.length) return;
        // Assign dropped files to input when possible
        try {
          const dt = new DataTransfer();
          Array.from(e.dataTransfer.files).forEach(f => dt.items.add(f));
          input.files = dt.files;
          input.dispatchEvent(new Event('change'));
        } catch (err) {
          // Browser may not support DataTransfer constructor; ignore
        }
      });
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    initVehicleStatusToggles();
    initLeadStatusUpdates();
    initLeadNotes();
    initImagePreviews();
  });
})();

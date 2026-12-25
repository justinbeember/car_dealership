/**
 * Inventory page: AJAX filtering, sorting, pagination, URL sync.
 */
(() => {
  'use strict';
  const A = window.ApexAuto;
  const app = document.getElementById('inventoryApp');
  if (!app || !A) return;

  const grid = document.getElementById('inventoryGrid');
  const loading = document.getElementById('inventoryLoading');
  const empty = document.getElementById('inventoryEmpty');
  const countEl = document.getElementById('resultsCount');
  const metaEl = document.getElementById('resultsMeta');
  const activeFiltersEl = document.getElementById('activeFilters');
  const paginationWrap = document.getElementById('paginationWrap');
  const sortSelect = document.getElementById('sortSelect');
  const clearBtn = document.getElementById('clearFiltersBtn');
  const emptyClearBtn = document.getElementById('emptyClearBtn');
  const mobileFilterToggle = document.getElementById('mobileFilterToggle');
  const filtersPanel = document.getElementById('filtersPanel');
  const maxPriceInput = document.getElementById('filterMaxPrice');
  const maxPriceValue = document.getElementById('maxPriceValue');
  const savedMode = app.dataset.savedMode === '1';
  const maxPriceUi = Number(app.dataset.maxPrice || 30000000);

  const filterIds = ['filterQ','filterMake','filterModel','filterBodyType','filterCondition','filterFuel','filterTransmission','filterMinYear','filterMaxYear','filterMaxPrice','filterStatus'];
  const state = {
    q: '', make: '', model: '', body_type: '', condition: '', fuel_type: '', transmission: '',
    min_year: '', max_year: '', max_price: '', status: '', sort: 'newest', page: 1, per_page: 12
  };

  let debounceTimer = null;
  let currentController = null;

  function readControlsToState() {
    state.q = document.getElementById('filterQ').value.trim();
    state.make = document.getElementById('filterMake').value;
    state.model = document.getElementById('filterModel').value;
    state.body_type = document.getElementById('filterBodyType').value;
    state.condition = document.getElementById('filterCondition').value;
    state.fuel_type = document.getElementById('filterFuel').value;
    state.transmission = document.getElementById('filterTransmission').value;
    state.min_year = document.getElementById('filterMinYear').value;
    state.max_year = document.getElementById('filterMaxYear').value;
    state.status = document.getElementById('filterStatus').value;
    state.sort = sortSelect.value || 'newest';
    // max price: treat slider at max as "no limit"
    const mp = Number(maxPriceInput.value || 0);
    state.max_price = (mp > 0 && mp < maxPriceUi) ? String(mp) : '';
  }

  function setControlsFromState() {
    document.getElementById('filterQ').value = state.q || '';
    document.getElementById('filterMake').value = state.make || '';
    document.getElementById('filterModel').value = state.model || '';
    document.getElementById('filterBodyType').value = state.body_type || '';
    document.getElementById('filterCondition').value = state.condition || '';
    document.getElementById('filterFuel').value = state.fuel_type || '';
    document.getElementById('filterTransmission').value = state.transmission || '';
    document.getElementById('filterMinYear').value = state.min_year || '';
    document.getElementById('filterMaxYear').value = state.max_year || '';
    document.getElementById('filterStatus').value = state.status || '';
    sortSelect.value = state.sort || 'newest';
    maxPriceInput.value = state.max_price ? String(state.max_price) : String(maxPriceUi);
    syncPriceLabel();
  }

  function syncPriceLabel() {
    const val = Number(maxPriceInput.value || 0);
    if (!val || val >= maxPriceUi) {
      maxPriceValue.textContent = 'No limit';
      maxPriceInput.style.setProperty('--range-pct', '100%');
    } else {
      maxPriceValue.textContent = A.formatLkr(val);
      const pct = Math.max(0, Math.min(100, (val / Number(maxPriceInput.max)) * 100));
      maxPriceInput.style.setProperty('--range-pct', pct + '%');
    }
  }

  function stateFromUrl() {
    const p = new URLSearchParams(window.location.search);
    state.q = p.get('q') || '';
    state.make = p.get('make') || '';
    state.model = p.get('model') || '';
    state.body_type = p.get('body_type') || '';
    state.condition = p.get('condition') || '';
    state.fuel_type = p.get('fuel_type') || '';
    state.transmission = p.get('transmission') || '';
    state.min_year = p.get('min_year') || '';
    state.max_year = p.get('max_year') || '';
    state.max_price = p.get('max_price') || '';
    state.status = p.get('status') || '';
    state.sort = p.get('sort') || 'newest';
    state.page = Math.max(1, parseInt(p.get('page') || '1', 10) || 1);
  }

  function pushStateToUrl() {
    const p = new URLSearchParams();
    Object.entries(state).forEach(([k, v]) => {
      if (v && !(k === 'sort' && v === 'newest') && !(k === 'page' && String(v) === '1') && k !== 'per_page') {
        p.set(k, String(v));
      }
    });
    if (savedMode) p.set('saved', '1');
    const qs = p.toString();
    const url = window.location.pathname + (qs ? '?' + qs : '');
    window.history.replaceState({}, '', url);
  }

  function buildApiParams() {
    const p = new URLSearchParams();
    ['q','make','model','body_type','condition','fuel_type','transmission','min_year','max_year','max_price','status','sort','page','per_page'].forEach(k => {
      if (state[k]) p.set(k, String(state[k]));
    });
    if (savedMode) {
      const ids = A.getSavedIds();
      if (ids.length === 0) return { emptySaved: true, params: p };
      p.set('ids', ids.join(','));
    }
    return { emptySaved: false, params: p };
  }

  function renderActiveFilters() {
    const labels = {
      q: 'Search', make: 'Make', model: 'Model', body_type: 'Body', condition: 'Condition',
      fuel_type: 'Fuel', transmission: 'Transmission', min_year: 'Min year', max_year: 'Max year',
      max_price: 'Max price', status: 'Status'
    };
    const pills = [];
    Object.keys(labels).forEach(k => {
      const v = state[k];
      if (!v) return;
      let display = v;
      if (k === 'max_price') display = A.formatLkr(Number(v));
      pills.push(`<span class="active-filter-pill"><span>${A.escapeHtml(labels[k])}: ${A.escapeHtml(String(display))}</span></span>`);
    });
    if (savedMode) {
      pills.unshift('<span class="active-filter-pill"><span>Saved vehicles</span></span>');
    }
    activeFiltersEl.innerHTML = pills.join('');
  }

  function cardHtml(v) {
    const img = v.image_url ? `<img src="${A.escapeHtml(v.image_url)}" alt="${A.escapeHtml(v.title)}" loading="lazy">`
      : `<div style="width:100%;height:100%;display:grid;place-items:center;color:var(--md-sys-color-on-surface-variant);background:var(--md-sys-color-surface-container-high);">No image</div>`;
    const badgeClass = v.status === 'Available' ? 'badge-available' : v.status === 'Reserved' ? 'badge-reserved' : v.status === 'Sold' ? 'badge-sold' : 'badge-neutral';
    return `
      <article class="card vehicle-card" data-vehicle-id="${v.id}">
        <div class="vehicle-card-media">
          <a href="${A.escapeHtml(v.detail_url)}" aria-label="View ${A.escapeHtml(v.title)}">${img}</a>
          <div class="card-badges">
            <span class="status-badge ${badgeClass}">${A.escapeHtml(v.status)}</span>
            <span class="condition-badge">${A.escapeHtml(v.condition)}</span>
          </div>
          <button class="card-save-btn" data-save-vehicle="${v.id}" aria-label="Save vehicle" aria-pressed="false" title="Save vehicle">
            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
          </button>
        </div>
        <div class="vehicle-card-body">
          <div class="card-topline">
            <div>
              <p class="card-make">${A.escapeHtml(v.make)}</p>
              <h3 class="card-title"><a href="${A.escapeHtml(v.detail_url)}">${A.escapeHtml(v.title)}</a></h3>
            </div>
            <p class="card-price">${A.escapeHtml(v.price_label)}</p>
          </div>
          <div class="card-specs">
            <span class="card-spec"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 00-2 2v13a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2zm0 15H5V9h14v10z"/></svg>${v.manufacture_year}</span>
            <span class="card-spec"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 100 20 10 10 0 000-20zm1 10.59 3.29 3.3-1.42 1.41L11 13.41V7h2v5.59z"/></svg>${A.escapeHtml(v.mileage_label)}</span>
            <span class="card-spec"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03L21 4H5.21l-.94-2H1v2h2l3.6 7.59-1.35 2.45A2 2 0 005 17h14v-2H7.42a.25.25 0 01-.25-.25z"/></svg>${A.escapeHtml(v.fuel_type)}</span>
            <span class="card-spec"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19.14 12.94a7.43 7.43 0 000-1.88l2.03-1.58a.5.5 0 00.12-.64l-1.92-3.32a.5.5 0 00-.61-.22l-2.39.96a7.23 7.23 0 00-1.62-.94l-.36-2.54A.5.5 0 0013.9 2h-3.8a.5.5 0 00-.49.42l-.36 2.54c-.58.23-1.12.54-1.62.94l-2.39-.96a.5.5 0 00-.61.22L2.71 8.48a.5.5 0 00.12.64l2.03 1.58a7.43 7.43 0 000 1.88l-2.03 1.58a.5.5 0 00-.12.64l1.92 3.32c.13.22.39.3.61.22l2.39-.96c.5.4 1.04.72 1.62.94l.36 2.54c.04.24.25.42.49.42h3.8c.24 0 .45-.18.49-.42l.36-2.54c.58-.23 1.12-.54 1.62-.94l2.39.96c.22.08.48 0 .61-.22l1.92-3.32a.5.5 0 00-.12-.64l-2.03-1.58zM12 15.5A3.5 3.5 0 1112 8a3.5 3.5 0 010 7.5z"/></svg>${A.escapeHtml(v.transmission)}</span>
          </div>
          <div class="card-divider"></div>
          <div class="card-footer">
            <span class="card-location">${A.escapeHtml(v.body_type)}${v.cr_status ? ' • ' + A.escapeHtml(v.cr_status) : ''}</span>
            <a class="card-link" href="${A.escapeHtml(v.detail_url)}">View details <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg></a>
          </div>
        </div>
      </article>`;
  }

  function renderPagination(totalPages) {
    if (totalPages <= 1) { paginationWrap.innerHTML = ''; return; }
    const page = state.page;
    let html = '<div class="chip-row" style="justify-content:center;">';
    if (page > 1) html += `<button type="button" class="btn-outlined btn-small" data-page="${page - 1}">Previous</button>`;
    html += `<span class="meta-pill" style="align-self:center;">Page ${page} of ${totalPages}</span>`;
    if (page < totalPages) html += `<button type="button" class="btn-tonal btn-small" data-page="${page + 1}">Next</button>`;
    html += '</div>';
    paginationWrap.innerHTML = html;
    paginationWrap.querySelectorAll('[data-page]').forEach(btn => {
      btn.addEventListener('click', () => {
        state.page = parseInt(btn.getAttribute('data-page'), 10) || 1;
        loadVehicles();
        window.scrollTo({ top: app.offsetTop - 100, behavior: 'smooth' });
      });
    });
  }

  async function loadVehicles() {
    readControlsToState();
    syncPriceLabel();
    renderActiveFilters();
    pushStateToUrl();

    const { emptySaved, params } = buildApiParams();
    if (emptySaved) {
      grid.innerHTML = '';
      loading.style.display = 'none';
      empty.style.display = 'block';
      countEl.innerHTML = '<span>0</span> vehicles found';
      metaEl.textContent = 'You have no saved vehicles yet. Browse the inventory and tap the heart icon to save one.';
      paginationWrap.innerHTML = '';
      return;
    }

    loading.style.display = 'block';
    empty.style.display = 'none';
    grid.style.opacity = '0.55';

    if (currentController) currentController.abort();
    currentController = new AbortController();

    try {
      const res = await fetch(A.u('/api/vehicles.php?' + params.toString()), {
        headers: { 'Accept': 'application/json' },
        signal: currentController.signal
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.error || 'Failed to load vehicles');

      const items = data.data || [];
      grid.innerHTML = items.map(cardHtml).join('');
      countEl.innerHTML = `<span>${Number(data.total || 0).toLocaleString('en-US')}</span> vehicle${Number(data.total) === 1 ? '' : 's'} found`;
      const from = items.length ? ((data.page - 1) * data.per_page + 1) : 0;
      const to = items.length ? ((data.page - 1) * data.per_page + items.length) : 0;
      metaEl.textContent = items.length ? `Showing ${from}–${to} of ${data.total}.` : 'No results for the current filters.';

      empty.style.display = items.length ? 'none' : 'block';
      renderPagination(data.total_pages || 1);
      A.syncSaveButtons();
    } catch (err) {
      if (err.name === 'AbortError') return;
      console.error(err);
      grid.innerHTML = '';
      empty.style.display = 'block';
      empty.querySelector('h3').textContent = 'Could not load vehicles';
      empty.querySelector('p').textContent = 'Please check your connection and try again.';
      countEl.innerHTML = '<span>0</span> vehicles found';
      metaEl.textContent = 'An error occurred while loading inventory.';
      paginationWrap.innerHTML = '';
    } finally {
      loading.style.display = 'none';
      grid.style.opacity = '';
    }
  }

  function resetFilters() {
    state.q = ''; state.make = ''; state.model = ''; state.body_type = ''; state.condition = '';
    state.fuel_type = ''; state.transmission = ''; state.min_year = ''; state.max_year = '';
    state.max_price = ''; state.status = ''; state.sort = 'newest'; state.page = 1;
    setControlsFromState();
    // If saved mode, keep saved=1 in URL but clear filters
    loadVehicles();
  }

  function bind() {
    stateFromUrl();
    // If URL had no max_price, keep default (no limit)
    setControlsFromState();

    // Input/change listeners
    filterIds.forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      const eventName = (el.type === 'text' || el.type === 'search' || el.type === 'number') ? 'input' : 'change';
      el.addEventListener(eventName, () => {
        state.page = 1;
        if (id === 'filterQ') {
          clearTimeout(debounceTimer);
          debounceTimer = setTimeout(loadVehicles, 350);
        } else {
          loadVehicles();
        }
      });
      // Also commit on change for text inputs (e.g. Enter)
      if (eventName === 'input') {
        el.addEventListener('change', () => { state.page = 1; clearTimeout(debounceTimer); loadVehicles(); });
      }
    });

    sortSelect.addEventListener('change', () => { state.page = 1; loadVehicles(); });
    maxPriceInput.addEventListener('input', syncPriceLabel);

    clearBtn?.addEventListener('click', resetFilters);
    emptyClearBtn?.addEventListener('click', resetFilters);

    mobileFilterToggle?.addEventListener('click', () => {
      const isOpen = filtersPanel.classList.toggle('open');
      mobileFilterToggle.setAttribute('aria-expanded', String(isOpen));
      mobileFilterToggle.innerHTML = (isOpen
        ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg> Hide filters'
        : '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M3 5h18v2H3V5zm4 6h10v2H7v-2zm3 6h4v2h-4v-2z"/></svg> Show filters');
    });

    // Re-render saved mode when save toggles (so saved list reflects changes)
    document.addEventListener('click', (e) => {
      if (savedMode && e.target.closest('[data-save-vehicle]')) {
        // wait for localStorage update from app.js
        setTimeout(() => loadVehicles(), 50);
      }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => { bind(); loadVehicles(); });
  else { bind(); loadVehicles(); }
})();

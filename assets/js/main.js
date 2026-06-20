/**
 * main.js — Library Management System
 * Vanilla JS: UI interactions, live search, modal, sidebar
 */

'use strict';

// ----------------------------------------------------------------
// Sidebar Toggle (mobile)
// ----------------------------------------------------------------
(function initSidebar() {
  const toggle   = document.getElementById('sidebarToggle');
  const sidebar  = document.getElementById('sidebar');
  const overlay  = document.getElementById('sidebarOverlay');
  if (!toggle || !sidebar) return;

  function open()  { sidebar.classList.add('open');   overlay && overlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
  function close() { sidebar.classList.remove('open'); overlay && overlay.classList.remove('active'); document.body.style.overflow = ''; }

  toggle.addEventListener('click', () => sidebar.classList.contains('open') ? close() : open());
  overlay && overlay.addEventListener('click', close);

  // Close on esc
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
})();

// ----------------------------------------------------------------
// Modals
// ----------------------------------------------------------------
(function initModals() {
  // Open: data-modal-open="modalId"
  document.addEventListener('click', e => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) {
      const id = opener.dataset.modalOpen;
      openModal(id);
    }

    const closer = e.target.closest('[data-modal-close]');
    if (closer) {
      const id = closer.dataset.modalClose || closer.closest('.modal-backdrop')?.id;
      id && closeModal(id);
    }

    // Click backdrop to close
    if (e.target.classList.contains('modal-backdrop')) {
      closeModal(e.target.id);
    }
  });

  // Pre-fill edit modals
  document.addEventListener('click', e => {
    const editBtn = e.target.closest('[data-edit-book]');
    if (editBtn) {
      const data = JSON.parse(editBtn.dataset.editBook);
      fillEditModal(data);
    }
  });
})();

function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.remove('open');
    document.body.style.overflow = '';
  }
}

function fillEditModal(data) {
  const modal = document.getElementById('editBookModal');
  if (!modal) return;
  openModal('editBookModal');

  // Fill fields
  Object.keys(data).forEach(key => {
    const el = modal.querySelector(`[name="${key}"]`);
    if (el) el.value = data[key] ?? '';
  });
}

// ----------------------------------------------------------------
// Live Table Search
// ----------------------------------------------------------------
(function initSearch() {
  const searchInputs = document.querySelectorAll('[data-search-table]');
  searchInputs.forEach(input => {
    input.addEventListener('input', function() {
      const tableId = this.dataset.searchTable;
      const table   = document.getElementById(tableId);
      if (!table) return;

      const term  = this.value.toLowerCase().trim();
      const rows  = table.querySelectorAll('tbody tr');
      let   shown = 0;

      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const match = term === '' || text.includes(term);
        row.style.display = match ? '' : 'none';
        if (match) {
          shown++;
          // Highlight matching cells
          if (term) highlightRow(row, term);
          else clearHighlight(row);
        } else {
          clearHighlight(row);
        }
      });

      // Update count badge if exists
      const countEl = document.getElementById(tableId + 'Count');
      if (countEl) countEl.textContent = shown;

      // Show/hide empty state
      const empty = document.getElementById(tableId + 'Empty');
      if (empty) empty.style.display = shown === 0 ? 'block' : 'none';
    });
  });
})();

function highlightRow(row, term) {
  clearHighlight(row);
  const cells = row.querySelectorAll('td');
  cells.forEach(cell => {
    // Only highlight text nodes, not nested interactive elements
    const walker = document.createTreeWalker(cell, NodeFilter.SHOW_TEXT);
    const textNodes = [];
    let node;
    while ((node = walker.nextNode())) textNodes.push(node);

    textNodes.forEach(textNode => {
      const parent = textNode.parentNode;
      if (parent.tagName === 'SCRIPT' || parent.tagName === 'STYLE') return;
      const val  = textNode.nodeValue;
      const idx  = val.toLowerCase().indexOf(term);
      if (idx === -1) return;

      const frag = document.createDocumentFragment();
      frag.appendChild(document.createTextNode(val.slice(0, idx)));
      const mark = document.createElement('mark');
      mark.className = 'highlight';
      mark.textContent = val.slice(idx, idx + term.length);
      frag.appendChild(mark);
      frag.appendChild(document.createTextNode(val.slice(idx + term.length)));
      parent.replaceChild(frag, textNode);
    });
  });
}

function clearHighlight(row) {
  row.querySelectorAll('mark.highlight').forEach(mark => {
    mark.replaceWith(mark.textContent);
  });
  // Normalize text nodes
  row.normalize();
}

// ----------------------------------------------------------------
// Filter buttons (available / borrowed / all)
// ----------------------------------------------------------------
(function initFilters() {
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-filter-table]');
    if (!btn) return;

    const tableId = btn.dataset.filterTable;
    const filter  = btn.dataset.filter;
    const table   = document.getElementById(tableId);
    if (!table) return;

    // Update active button
    const group = btn.closest('[data-filter-group]');
    if (group) {
      group.querySelectorAll('[data-filter-table]').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    }

    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
      if (!filter || filter === 'all') {
        row.style.display = '';
        return;
      }
      const status = (row.dataset.status || '').toLowerCase();
      row.style.display = status === filter ? '' : 'none';
    });
  });
})();

// ----------------------------------------------------------------
// Confirm Delete
// ----------------------------------------------------------------
(function initDelete() {
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-confirm]');
    if (!btn) return;

    const msg = btn.dataset.confirm || 'Are you sure?';
    if (!confirm(msg)) e.preventDefault();
  });
})();

// ----------------------------------------------------------------
// Flash message auto-dismiss
// ----------------------------------------------------------------
(function initFlash() {
  const alerts = document.querySelectorAll('.alert[data-auto-dismiss]');
  alerts.forEach(alert => {
    const delay = parseInt(alert.dataset.autoDismiss) || 4000;
    setTimeout(() => {
      alert.style.transition = 'opacity 0.4s, transform 0.4s';
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-8px)';
      setTimeout(() => alert.remove(), 400);
    }, delay);
  });
})();

// ----------------------------------------------------------------
// Due date calculator (borrow form)
// ----------------------------------------------------------------
(function initBorrowForm() {
  const loanDays = document.getElementById('loan_days');
  const duePreview = document.getElementById('due_date_preview');
  if (!loanDays || !duePreview) return;

  function updateDue() {
    const days = parseInt(loanDays.value) || 14;
    const due  = new Date();
    due.setDate(due.getDate() + days);
    duePreview.textContent = due.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
  }

  loanDays.addEventListener('change', updateDue);
  updateDue();
})();

// ----------------------------------------------------------------
// Password strength indicator (registration)
// ----------------------------------------------------------------
(function initPasswordStrength() {
  const pwInput = document.getElementById('password');
  const bar     = document.getElementById('pwStrengthBar');
  const label   = document.getElementById('pwStrengthLabel');
  if (!pwInput || !bar) return;

  pwInput.addEventListener('input', function() {
    const val = this.value;
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const pct = (score / 4) * 100;
    bar.style.width = pct + '%';

    const colors = ['#ef4444','#f59e0b','#3b82f6','#22c55e'];
    const labels = ['Weak','Fair','Good','Strong'];
    bar.style.background = colors[score - 1] || '#566a85';
    if (label) label.textContent = val ? (labels[score - 1] || 'Very Weak') : '';
  });
})();

// ----------------------------------------------------------------
// Confirm password match
// ----------------------------------------------------------------
(function initConfirmPassword() {
  const pw1 = document.getElementById('password');
  const pw2 = document.getElementById('confirm_password');
  const msg = document.getElementById('pwMatchMsg');
  if (!pw1 || !pw2) return;

  function check() {
    if (!pw2.value) { msg && (msg.textContent = ''); return; }
    const ok = pw1.value === pw2.value;
    if (msg) {
      msg.textContent = ok ? '✓ Passwords match' : '✗ Passwords do not match';
      msg.style.color = ok ? 'var(--green)' : 'var(--red)';
    }
    pw2.style.borderColor = ok ? '' : 'var(--red)';
  }

  pw1.addEventListener('input', check);
  pw2.addEventListener('input', check);
})();

// ----------------------------------------------------------------
// Availability badge in books table
// ----------------------------------------------------------------
function updateAvailability(bookId, available, total) {
  const cell = document.getElementById('avail_' + bookId);
  if (!cell) return;
  const pct = total > 0 ? (available / total) * 100 : 0;
  cell.innerHTML = `
    <span style="font-size:0.85rem;color:var(--text-primary);">${available}/${total}</span>
    <div class="avail-bar">
      <div class="avail-fill" style="width:${pct}%"></div>
    </div>`;
}

// ----------------------------------------------------------------
// Toast notifications
// ----------------------------------------------------------------
function showToast(message, type = 'info') {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:0.75rem;';
    document.body.appendChild(container);
  }

  const icons = { success: 'fa-circle-check', error: 'fa-circle-xmark', info: 'fa-circle-info', warning: 'fa-triangle-exclamation' };
  const colors = { success: 'var(--green)', error: 'var(--red)', info: 'var(--teal-500)', warning: 'var(--amber)' };

  const toast = document.createElement('div');
  toast.style.cssText = `
    display:flex;align-items:center;gap:0.75rem;
    background:var(--bg-700);border:1px solid var(--border);
    border-left:3px solid ${colors[type]};
    border-radius:10px;padding:0.85rem 1.1rem;
    min-width:260px;max-width:360px;
    box-shadow:var(--shadow);
    animation:fadeSlideUp 0.3s ease both;
    font-size:0.875rem;color:var(--text-primary);
  `;
  toast.innerHTML = `<i class="fas ${icons[type]}" style="color:${colors[type]};flex-shrink:0;"></i>${message}`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0'; toast.style.transform = 'translateX(30px)';
    toast.style.transition = '0.4s ease';
    setTimeout(() => toast.remove(), 400);
  }, 3500);
}

// ----------------------------------------------------------------
// Print / export table rows as CSV
// ----------------------------------------------------------------
function exportTableCSV(tableId, filename) {
  const table = document.getElementById(tableId);
  if (!table) return;
  const rows   = [...table.querySelectorAll('tr')];
  const csv    = rows
    .filter(r => r.style.display !== 'none')
    .map(r => [...r.querySelectorAll('th,td')].map(c => `"${c.textContent.trim().replace(/"/g,'""')}"`).join(','))
    .join('\n');
  const blob = new Blob([csv], { type: 'text/csv' });
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a');
  a.href = url; a.download = filename || 'export.csv';
  a.click(); URL.revokeObjectURL(url);
}

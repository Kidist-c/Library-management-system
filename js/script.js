/* ============================================================
   LIBRARIUM — Main JavaScript (Backend-Connected Edition)
   All DB.* dummy data replaced with live PHP API calls.
   API base: /library-management-system/  (XAMPP htdocs)
   ============================================================ */

'use strict';

/* ============================================================
   1. API CONFIG
   ============================================================ */
const API = {
  // ── Change this to match your XAMPP folder name ──
  BASE: '/library-management-system',

  url(path) { return this.BASE + path; },

  /**
   * Wrapper around fetch() that:
   * - Always sends credentials (session cookie)
   * - Accepts JSON or FormData
   * - Returns parsed { success, data, message } or throws
   */
  async request(path, options = {}) {
    const url = this.url(path);
    const defaults = {
      credentials: 'include',
      headers: {},
    };

    // Auto-set JSON header when body is a plain object
    if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
      defaults.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(options.body);
    }

    const res = await fetch(url, { ...defaults, ...options, headers: { ...defaults.headers, ...(options.headers || {}) } });
    const json = await res.json().catch(() => ({ success: false, message: 'Invalid server response.' }));

    if (!res.ok && !json.success) {
      throw new APIError(json.message || `HTTP ${res.status}`, res.status);
    }
    return json;
  },

  get(path)         { return this.request(path, { method: 'GET' }); },
  post(path, body)  { return this.request(path, { method: 'POST', body }); },
};

class APIError extends Error {
  constructor(message, status) {
    super(message);
    this.status = status;
  }
}

/* ============================================================
   2. SESSION / CURRENT USER
   ============================================================ */
let CurrentUser = { id: 0, name: '', role: '', email: '', initials: '', color: '#4f6ef7' };

async function loadSession() {
  try {
    const res = await API.get('/auth/session.php');
    if (res.success && res.data) {
      CurrentUser = res.data;
      // Update sidebar avatar / name
      document.querySelectorAll('.sidebar-user-name').forEach(el => el.textContent = CurrentUser.name);
      document.querySelectorAll('.sidebar-user-role').forEach(el => el.textContent = CurrentUser.role === 'admin' ? 'Administrator' : 'Student');
      document.querySelectorAll('.sidebar-user-avatar, .topbar-avatar').forEach(el => el.textContent = CurrentUser.initials);
    } else {
      // Not logged in — redirect to login
      if (!window.location.pathname.endsWith('index.html') && !window.location.pathname.endsWith('/')) {
        window.location.href = '../index.html';
      }
    }
  } catch {
    // Session check failed — stay on login page gracefully
  }
}

/* ============================================================
   3. THEME MANAGER  (unchanged — localStorage only)
   ============================================================ */
const ThemeManager = {
  init() {
    const saved = localStorage.getItem('lms-theme') || 'dark';
    this.apply(saved);
  },
  apply(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('lms-theme', theme);
    document.querySelectorAll('.theme-icon-moon').forEach(el => el.style.display = theme === 'dark' ? 'none' : 'block');
    document.querySelectorAll('.theme-icon-sun').forEach(el  => el.style.display = theme === 'dark' ? 'block' : 'none');
  },
  toggle() {
    const current = document.documentElement.getAttribute('data-theme');
    this.apply(current === 'dark' ? 'light' : 'dark');
  },
};

/* ============================================================
   4. SIDEBAR MANAGER  (unchanged)
   ============================================================ */
const SidebarManager = {
  collapsed: false,
  init() {
    this.collapsed = localStorage.getItem('lms-sidebar') === 'collapsed';
    this.apply();
    this.bindEvents();
    this.setActiveLink();
  },
  apply() {
    const sidebar = document.querySelector('.sidebar');
    const main    = document.querySelector('.main-content');
    if (!sidebar) return;
    sidebar.classList.toggle('collapsed', this.collapsed);
    main && main.classList.toggle('expanded', this.collapsed);
  },
  toggle() {
    if (window.innerWidth <= 768) {
      document.querySelector('.sidebar')?.classList.toggle('mobile-open');
      document.querySelector('.sidebar-overlay')?.classList.toggle('active');
      return;
    }
    this.collapsed = !this.collapsed;
    localStorage.setItem('lms-sidebar', this.collapsed ? 'collapsed' : 'expanded');
    this.apply();
  },
  closeMobile() {
    document.querySelector('.sidebar')?.classList.remove('mobile-open');
    document.querySelector('.sidebar-overlay')?.classList.remove('active');
  },
  setActiveLink() {
    const page = window.location.pathname.split('/').pop() || 'index.html';
    document.querySelectorAll('.sidebar-link').forEach(link => {
      const href = link.getAttribute('href') || '';
      link.classList.toggle('active', href === page);
    });
  },
  bindEvents() {
    document.querySelector('.sidebar-toggle')?.addEventListener('click', () => this.toggle());
    document.querySelector('.mobile-menu-btn')?.addEventListener('click', () => this.toggle());
    document.querySelector('.sidebar-overlay')?.addEventListener('click', () => this.closeMobile());
  },
};

/* ============================================================
   5. TOAST  (unchanged)
   ============================================================ */
const Toast = {
  container: null,
  init() {
    this.container = document.querySelector('.toast-container');
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.className = 'toast-container';
      document.body.appendChild(this.container);
    }
  },
  show(title, message = '', type = 'info') {
    const icons = {
      success: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>`,
      error:   `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`,
      warning: `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`,
      info:    `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`,
    };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
      <div class="toast-icon">${icons[type] || icons.info}</div>
      <div class="toast-body">
        <div class="toast-title">${title}</div>
        ${message ? `<div class="toast-message">${message}</div>` : ''}
      </div>
      <div class="toast-progress"></div>`;
    this.container.appendChild(toast);
    requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('show')));
    setTimeout(() => { toast.classList.add('hide'); setTimeout(() => toast.remove(), 400); }, 4200);
  },
  success(t, m) { this.show(t, m, 'success'); },
  error(t, m)   { this.show(t, m, 'error');   },
  warning(t, m) { this.show(t, m, 'warning'); },
  info(t, m)    { this.show(t, m, 'info');    },
};

/* ============================================================
   6. MODAL  (unchanged)
   ============================================================ */
const Modal = {
  open(id)  { const o = document.getElementById(id); o?.classList.add('active'); document.body.style.overflow = 'hidden'; },
  close(id) { const o = document.getElementById(id); o?.classList.remove('active'); document.body.style.overflow = ''; },
  closeAll() { document.querySelectorAll('.modal-overlay.active').forEach(m => m.classList.remove('active')); document.body.style.overflow = ''; },
  init() {
    document.querySelectorAll('.modal-overlay').forEach(o => o.addEventListener('click', e => { if (e.target === o) this.closeAll(); }));
    document.querySelectorAll('.modal-close, [data-modal-close]').forEach(b => b.addEventListener('click', () => this.closeAll()));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') this.closeAll(); });
  },
};

/* ============================================================
   7. FORM VALIDATOR  (unchanged)
   ============================================================ */
const Validator = {
  rules: {
    required:  (val) => val.trim() !== '' || 'This field is required',
    email:     (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val) || 'Enter a valid email',
    minLength: (n)   => (val) => val.length >= n || `Must be at least ${n} characters`,
    isbn:      (val) => /^[\d\-]{10,20}$/.test(val) || 'Enter a valid ISBN',
    year:      (val) => (/^\d{4}$/.test(val) && +val >= 1000 && +val <= new Date().getFullYear()) || 'Enter a valid year',
    positive:  (val) => (+val > 0) || 'Must be a positive number',
  },
  validate(form) {
    let valid = true;
    form.querySelectorAll('[data-validate]').forEach(field => {
      const ruleNames = field.dataset.validate.split(',');
      let error = null;
      for (const rule of ruleNames) {
        const trimmed = rule.trim();
        if (trimmed.includes(':')) {
          const [name, param] = trimmed.split(':');
          const result = this.rules[name]?.(+param)(field.value);
          if (result !== true) { error = result; break; }
        } else {
          const result = this.rules[trimmed]?.(field.value);
          if (result !== true) { error = result; break; }
        }
      }
      this.setError(field, error);
      if (error) valid = false;
    });
    return valid;
  },
  setError(field, message) {
    const wrapper = field.closest('.form-group');
    if (!wrapper) return;
    let errEl = wrapper.querySelector('.form-error');
    if (message) {
      field.style.borderColor = 'var(--red)';
      if (!errEl) { errEl = document.createElement('span'); errEl.className = 'form-error text-xs'; errEl.style.color = 'var(--red)'; wrapper.appendChild(errEl); }
      errEl.textContent = message;
    } else {
      field.style.borderColor = '';
      errEl?.remove();
    }
  },
  clearErrors(form) {
    form.querySelectorAll('[data-validate]').forEach(f => {
      f.style.borderColor = '';
      f.closest('.form-group')?.querySelector('.form-error')?.remove();
    });
  },
};

/* ============================================================
   8. TABLE RENDERER  (unchanged)
   ============================================================ */
const Table = {
  render(tbodyId, rows, columns) {
    const tbody = document.getElementById(tbodyId);
    if (!tbody) return;
    if (!rows || rows.length === 0) {
      tbody.innerHTML = `<tr><td colspan="${columns.length}" style="text-align:center;padding:40px;color:var(--txt-muted)">No records found</td></tr>`;
      return;
    }
    tbody.innerHTML = rows.map(row =>
      `<tr>${columns.map(col => `<td>${col.render ? col.render(row) : (row[col.key] ?? '—')}</td>`).join('')}</tr>`
    ).join('');
  },
};

/* ============================================================
   9. HELPERS
   ============================================================ */
const Utils = {
  formatDate(dateStr) {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  },
  daysUntil(dateStr) {
    if (!dateStr) return null;
    const now = new Date(); now.setHours(0,0,0,0);
    const due = new Date(dateStr);
    return Math.round((due - now) / 86400000);
  },
  dueBadge(dueDate, returnDate) {
    if (returnDate) return `<span class="badge badge-green">Returned</span>`;
    const days = this.daysUntil(dueDate);
    if (days === null) return '';
    if (days < 0)  return `<span class="badge badge-red">Overdue (${Math.abs(days)}d)</span>`;
    if (days <= 3) return `<span class="badge badge-orange">Due Soon (${days}d)</span>`;
    return `<span class="badge badge-blue">Active (${days}d left)</span>`;
  },
  avatarHtml(user, size = 32) {
    const bg = user.color || '#4f6ef7';
    return `<div class="avatar" style="width:${size}px;height:${size}px;font-size:${Math.round(size*0.35)}px;background:linear-gradient(135deg,${bg},${bg}aa)">${user.initials || (user.name||'?')[0]}</div>`;
  },
  bookCoverHtml(book) {
    return `<div class="book-cover" style="font-size:22px">${book.cover || book.bookCover || '📖'}</div>`;
  },
  setLoading(btnEl, loading = true, originalText = '') {
    if (!btnEl) return;
    if (loading) {
      btnEl._original = btnEl.innerHTML;
      btnEl.innerHTML = `<div class="spinner"></div> Please wait…`;
      btnEl.disabled = true;
    } else {
      btnEl.innerHTML = btnEl._original || originalText;
      btnEl.disabled = false;
    }
  },
};

/* ============================================================
   10. PAGE ROUTER
   ============================================================ */

// Pages that are exclusively for admin/librarian use. A student who
// navigates here directly (e.g. by typing the URL) is bounced back to
// the dashboard. Note: this is a UX convenience only — the actual
// security boundary is enforced by requireAuth('admin') in every
// corresponding PHP endpoint, so no data is ever exposed even if this
// client-side check were bypassed.
const ADMIN_ONLY_PAGES = ['users.html', 'analytics.html'];

// Hides any element marked data-role="admin" when the logged-in user
// is not an admin (sidebar links, "Add Book" button, "Choose Student"
// field, etc.). Called once per page after the session is restored.
function applyRoleVisibility() {
  const isAdmin = CurrentUser.role === 'admin';
  document.querySelectorAll('[data-role="admin"]').forEach(el => {
    el.style.display = isAdmin ? '' : 'none';
  });
}

document.addEventListener('DOMContentLoaded', async () => {
  ThemeManager.init();
  Toast.init();

  const page = window.location.pathname.split('/').pop() || 'index.html';

  document.querySelectorAll('[data-action="toggle-theme"]').forEach(btn =>
    btn.addEventListener('click', () => ThemeManager.toggle())
  );

  if (page === 'index.html' || page === '') {
    LoginPage.init();
    return;
  }

  // Inner pages: restore session then init
  await loadSession();

  if (ADMIN_ONLY_PAGES.includes(page) && CurrentUser.role !== 'admin') {
    window.location.href = 'dashboard.html';
    return;
  }

  SidebarManager.init();
  Modal.init();
  applyRoleVisibility();

  // Logout buttons (sidebar user click)
  document.querySelectorAll('[data-action="logout"]').forEach(btn => {
    btn.addEventListener('click', async () => {
      await API.post('/auth/logout.php', {}).catch(() => {});
      window.location.href = '../index.html';
    });
  });

  switch (page) {
    case 'dashboard.html': await DashboardPage.init(); break;
    case 'books.html':     await BooksPage.init();     break;
    case 'borrow.html':    await BorrowPage.init();     break;
    case 'users.html':     await UsersPage.init();      break;
  }
});

/* ============================================================
   11. LOGIN PAGE
   ============================================================ */
const LoginPage = {
  init() {
    this.bindTabs();
    this.bindPasswordToggle();
    this.bindForm();
    this.loadRemembered();
  },
  bindTabs() {
    document.querySelectorAll('.login-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('.login-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        const roleInput = document.getElementById('loginRole');
        if (roleInput) roleInput.value = tab.dataset.role;
      });
    });
  },
  bindPasswordToggle() {
    document.querySelectorAll('[data-action="toggle-password"]').forEach(btn => {
      btn.addEventListener('click', () => {
        const input = btn.closest('.input-wrapper').querySelector('input');
        const isText = input.type === 'text';
        input.type = isText ? 'password' : 'text';
        btn.innerHTML = isText
          ? `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`
          : `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;
      });
    });
  },
  bindForm() {
    const form = document.getElementById('loginForm');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!Validator.validate(form)) return;

      const email    = document.getElementById('loginEmail').value;
      const password = document.getElementById('loginPassword').value;
      const remember = document.getElementById('rememberMe').checked;
      const role     = document.getElementById('loginRole').value;
      const submitBtn = form.querySelector('[type="submit"]');

      Utils.setLoading(submitBtn, true);

      try {
        const res = await API.post('/auth/login.php', { email, password, role });
        if (res.success) {
          if (remember) localStorage.setItem('lms-email', email);
          else          localStorage.removeItem('lms-email');
          // Store user info for sidebar display
          localStorage.setItem('lms-user', JSON.stringify(res.data));
          window.location.href = 'pages/dashboard.html';
        } else {
          Toast.error('Login Failed', res.message);
          Utils.setLoading(submitBtn, false);
        }
      } catch (err) {
        Toast.error('Login Failed', err.message || 'Could not connect to server.');
        Utils.setLoading(submitBtn, false);
      }
    });
  },
  loadRemembered() {
    const email = localStorage.getItem('lms-email');
    if (email) {
      const el = document.getElementById('loginEmail');
      const cb = document.getElementById('rememberMe');
      if (el) el.value = email;
      if (cb) cb.checked = true;
    }
  },
};

/* ============================================================
   12. DASHBOARD PAGE
   ============================================================ */
const DashboardPage = {
  async init() {
    this.updateWelcome();
    try {
      const res = await API.get('/dashboard/stats.php');
      if (!res.success) throw new Error(res.message);
      const d = res.data;
      this.renderStats(d);
      this.renderActivities(d.activities);
      this.renderRecentBorrows(d.recentBorrows);
      this.renderTopBooks(d.topBooks);
      this.renderProgress(d);
    } catch (err) {
      Toast.error('Dashboard Error', err.message);
    }
  },

  updateWelcome() {
    const user = JSON.parse(localStorage.getItem('lms-user') || '{}');
    const nameEl = document.getElementById('welcomeName');
    if (nameEl) nameEl.textContent = user.name || CurrentUser.name || 'Admin';
  },

  renderStats(d) {
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('statTotalBooks',  d.totalBooks);
    set('statTotalBooks2', d.totalBooks);
    set('statAvailable',   d.availableBooks);
    set('statBorrowed',    d.borrowedBooks);
    set('statBorrowed2',   d.borrowedBooks);
    set('statOverdue',     d.overdueBooks);
    set('statOverdue2',    d.overdueBooks);
    set('statMembers',     d.totalMembers);
    set('statMembers2',    d.totalMembers);
  },

  renderActivities(activities = []) {
    const list = document.getElementById('activityList');
    if (!list) return;
    list.innerHTML = activities.map(a => `
      <div class="activity-item animate-fade">
        <div class="activity-dot" style="background:${a.color}"></div>
        <div class="activity-content">
          <div class="activity-text">${a.text}</div>
          <div class="activity-time">${a.time}</div>
        </div>
      </div>`).join('');
  },

  renderRecentBorrows(borrows = []) {
    const list = document.getElementById('recentBorrowsList');
    if (!list) return;
    list.innerHTML = borrows.map(b => `
      <div class="activity-item">
        <div class="book-cover" style="font-size:22px">${b.bookCover || '📖'}</div>
        <div class="activity-content">
          <div class="activity-text"><strong>${b.bookTitle}</strong></div>
          <div class="activity-time">${b.userName} · Due ${Utils.formatDate(b.dueDate)}</div>
        </div>
        ${Utils.dueBadge(b.dueDate, b.returnDate)}
      </div>`).join('');
  },

  renderTopBooks(books = []) {
    const list = document.getElementById('topBooksList');
    if (!list) return;
    const max = books[0]?.copies || 1;
    list.innerHTML = books.map((b, i) => {
      const borrowed = b.copies - b.available;
      const pct = Math.round((borrowed / b.copies) * 100);
      return `
        <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
          <span style="font-size:11px;font-family:var(--font-mono);color:var(--txt-muted);width:16px">${i+1}</span>
          <div class="book-cover" style="font-size:22px">${b.cover || '📖'}</div>
          <div style="flex:1;min-width:0">
            <div style="font-size:13px;font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${b.title}</div>
            <div style="font-size:11px;color:var(--txt-muted)">${b.author}</div>
            <div class="progress-bar" style="margin-top:6px"><div class="progress-fill" style="width:${pct}%"></div></div>
          </div>
          <span style="font-size:12px;color:var(--txt-secondary);white-space:nowrap">${borrowed}/${b.copies}</span>
        </div>`;
    }).join('');
  },

  renderProgress(d) {
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val + '%'; };
    // Update progress bar fills
    const bars = document.querySelectorAll('.progress-fill');
    if (bars[0]) bars[0].style.width = d.collectionUsagePct + '%';
    if (bars[1]) bars[1].style.width = d.activeMemberPct    + '%';
    if (bars[2]) bars[2].style.width = d.returnRatePct      + '%';
    // Update percentage labels if present
    const pcts = document.querySelectorAll('.progress-pct');
    if (pcts[0]) pcts[0].textContent = d.collectionUsagePct + '%';
    if (pcts[1]) pcts[1].textContent = d.activeMemberPct    + '%';
    if (pcts[2]) pcts[2].textContent = d.returnRatePct      + '%';
  },
};

/* ============================================================
   13. BOOKS PAGE
   ============================================================ */
const BooksPage = {
  books: [],
  editingId: null,
  deleteId: null,

  async init() {
    await this.fetchBooks();
    this.bindSearch();
    this.bindAddForm();
    this.bindEditForm();
    this.bindFilters();
  },

  async fetchBooks() {
    try {
      const res = await API.get('/books/fetch_books.php');
      if (!res.success) throw new Error(res.message);
      this.books = res.data;
      this.render();
    } catch (err) {
      Toast.error('Books Error', err.message);
    }
  },

  render(data = this.books) {
    const countEl = document.getElementById('bookCount');
    if (countEl) countEl.textContent = `${data.length} books`;

    Table.render('booksTableBody', data, [
      { key: 'cover',  render: b => `<div class="book-cover" style="font-size:22px">${b.cover || '📖'}</div>` },
      { key: 'title',  render: b => `<div style="font-weight:500">${b.title}</div><div style="font-size:11px;color:var(--txt-muted);font-family:var(--font-mono)">${b.isbn}</div>` },
      { key: 'author' },
      { key: 'genre',  render: b => `<span class="badge badge-blue" style="font-size:10px">${b.genre}</span>` },
      { key: 'year' },
      { key: 'copies', render: b => `<span style="font-weight:600">${b.available}</span><span style="color:var(--txt-muted)">/${b.copies}</span>` },
      { key: 'status', render: b => b.available > 0 ? `<span class="badge badge-green">Available</span>` : `<span class="badge badge-red">Unavailable</span>` },
      { key: 'actions', render: b => CurrentUser.role !== 'admin' ? '—' : `
        <div class="table-actions">
          <button class="btn btn-secondary btn-sm btn-icon" onclick="BooksPage.openEdit(${b.id})">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
          </button>
          <button class="btn btn-danger btn-sm btn-icon" onclick="BooksPage.confirmDelete(${b.id})">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
          </button>
        </div>` },
    ]);
  },

  bindSearch() {
    const searchInput  = document.getElementById('bookSearch');
    const genreFilter  = document.getElementById('genreFilter');
    const statusFilter = document.getElementById('statusFilter');

    const applyFilters = () => {
      let data = this.books;
      const q = (searchInput?.value || '').toLowerCase().trim();
      if (q) data = data.filter(b => b.title.toLowerCase().includes(q) || b.author.toLowerCase().includes(q) || b.isbn.toLowerCase().includes(q));
      if (genreFilter?.value && genreFilter.value !== 'all') data = data.filter(b => b.genre === genreFilter.value);
      if (statusFilter?.value === 'available')   data = data.filter(b => b.available > 0);
      if (statusFilter?.value === 'unavailable') data = data.filter(b => b.available === 0);
      this.render(data);
    };

    searchInput?.addEventListener('input', applyFilters);
    genreFilter?.addEventListener('change', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);
  },

  bindFilters() {
    const genreFilter = document.getElementById('genreFilter');
    if (!genreFilter) return;
    const genres = [...new Set(this.books.map(b => b.genre))].sort();
    genres.forEach(g => {
      const opt = document.createElement('option');
      opt.value = g; opt.textContent = g;
      genreFilter.appendChild(opt);
    });
  },

  bindAddForm() {
    const form = document.getElementById('addBookForm');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!Validator.validate(form)) return;
      const btn = form.querySelector('[type="submit"]');
      Utils.setLoading(btn, true);
      try {
        const res = await API.post('/books/add_book.php', {
          title:  document.getElementById('bookTitle').value.trim(),
          author: document.getElementById('bookAuthor').value.trim(),
          isbn:   document.getElementById('bookIsbn').value.trim(),
          genre:  document.getElementById('bookGenre').value,
          year:   document.getElementById('bookYear').value,
          copies: document.getElementById('bookCopies').value,
          cover:  ['📗','📘','📙','📕','📒'][Math.floor(Math.random()*5)],
        });
        if (!res.success) throw new Error(res.message);
        this.books.push(res.data);
        this.render();
        form.reset(); Validator.clearErrors(form); Modal.close('addBookModal');
        Toast.success('Book Added', `"${res.data.title}" added to the library.`);
      } catch (err) {
        Toast.error('Add Failed', err.message);
      } finally {
        Utils.setLoading(btn, false);
      }
    });
  },

  bindEditForm() {
    const form = document.getElementById('editBookForm');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!Validator.validate(form)) return;
      const btn = form.querySelector('[type="submit"]');
      Utils.setLoading(btn, true);
      try {
        const res = await API.post('/books/edit_book.php', {
          id:     this.editingId,
          title:  document.getElementById('editBookTitle').value.trim(),
          author: document.getElementById('editBookAuthor').value.trim(),
          isbn:   document.getElementById('editBookIsbn').value.trim(),
          genre:  document.getElementById('editBookGenre').value,
          year:   document.getElementById('editBookYear').value,
          copies: document.getElementById('editBookCopies').value,
        });
        if (!res.success) throw new Error(res.message);
        const idx = this.books.findIndex(b => b.id === this.editingId);
        if (idx !== -1) this.books[idx] = res.data;
        this.render(); Modal.close('editBookModal');
        Toast.success('Book Updated', 'Changes saved.');
      } catch (err) {
        Toast.error('Update Failed', err.message);
      } finally {
        Utils.setLoading(btn, false);
      }
    });
  },

  openEdit(id) {
    const book = this.books.find(b => b.id === id);
    if (!book) return;
    this.editingId = id;
    document.getElementById('editBookTitle').value  = book.title;
    document.getElementById('editBookAuthor').value = book.author;
    document.getElementById('editBookIsbn').value   = book.isbn;
    document.getElementById('editBookGenre').value  = book.genre;
    document.getElementById('editBookYear').value   = book.year;
    document.getElementById('editBookCopies').value = book.copies;
    Modal.open('editBookModal');
  },

  confirmDelete(id) {
    this.deleteId = id;
    const book = this.books.find(b => b.id === id);
    const nameEl = document.getElementById('deleteBookName');
    if (nameEl && book) nameEl.textContent = book.title;
    Modal.open('deleteBookModal');
  },

  async deleteBook() {
    if (!this.deleteId) return;
    const btn = document.querySelector('#deleteBookModal .btn-danger');
    Utils.setLoading(btn, true);
    try {
      const res = await API.post('/books/delete_book.php', { id: this.deleteId });
      if (!res.success) throw new Error(res.message);
      this.books = this.books.filter(b => b.id !== this.deleteId);
      this.render(); Modal.close('deleteBookModal');
      Toast.success('Book Removed', res.message);
    } catch (err) {
      Toast.error('Delete Failed', err.message);
      Modal.close('deleteBookModal');
    } finally {
      Utils.setLoading(btn, false);
      this.deleteId = null;
    }
  },
};

/* ============================================================
   14. BORROW PAGE
   ============================================================ */
const BorrowPage = {
  borrows: [],
  returnId: null,

  async init() {
    await this.fetchBorrows();
    this.bindSearch();
    await this.populateBorrowForm();
    this.bindBorrowForm();
    this.bindReturnConfirm();
  },

  async fetchBorrows() {
    try {
      const res = await API.get('/borrow/borrowed_books.php');
      if (!res.success) throw new Error(res.message);
      this.borrows = res.data;
      this.render();
      this.renderStats();
    } catch (err) {
      Toast.error('Borrow Records Error', err.message);
    }
  },

  render(data = this.borrows) {
    Table.render('borrowTableBody', data, [
      { key: 'book', render: b => `
        <div style="display:flex;align-items:center;gap:10px">
          <div class="book-cover" style="font-size:22px">${b.bookCover || '📖'}</div>
          <div><div style="font-weight:500;font-size:13px">${b.bookTitle}</div><div style="font-size:11px;color:var(--txt-muted)">${b.bookAuthor}</div></div>
        </div>` },
      { key: 'student', render: b => `
        <div style="display:flex;align-items:center;gap:8px">
          <div class="avatar" style="width:28px;height:28px;font-size:10px;background:linear-gradient(135deg,${b.userColor||'#4f6ef7'},${b.userColor||'#4f6ef7'}99)">${b.userInitials}</div>
          <span style="font-size:13px">${b.userName}</span>
        </div>` },
      { key: 'borrowDate', render: b => `<span style="font-family:var(--font-mono);font-size:12px">${Utils.formatDate(b.borrowDate)}</span>` },
      { key: 'dueDate', render: b => {
          const days = Utils.daysUntil(b.dueDate);
          const cls  = b.returnDate ? '' : days < 0 ? 'due-overdue' : days <= 3 ? 'due-soon' : 'due-ok';
          return `<span class="${cls}" style="font-family:var(--font-mono);font-size:12px">${Utils.formatDate(b.dueDate)}</span>`;
      }},
      { key: 'status', render: b => Utils.dueBadge(b.dueDate, b.returnDate) },
      { key: 'actions', render: b => b.returnDate ? '—' : `
        <button class="btn btn-success btn-sm" onclick="BorrowPage.confirmReturn(${b.id})">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
          Return
        </button>` },
    ]);
  },

  renderStats() {
    const active   = this.borrows.filter(b => !b.returnDate).length;
    const overdue  = this.borrows.filter(b => b.status === 'overdue').length;
    const returned = this.borrows.filter(b => !!b.returnDate).length;
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('borrowStatActive',   active);
    set('borrowStatOverdue',  overdue);
    set('borrowStatReturned', returned);
    set('borrowStatTotal',    this.borrows.length);
  },

  bindSearch() {
    const searchInput  = document.getElementById('borrowSearch');
    const statusFilter = document.getElementById('borrowStatusFilter');
    const applyFilters = () => {
      let data = this.borrows;
      const q  = (searchInput?.value || '').toLowerCase();
      if (q) data = data.filter(b => b.bookTitle?.toLowerCase().includes(q) || b.userName?.toLowerCase().includes(q));
      const s = statusFilter?.value;
      if (s && s !== 'all') {
        if (s === 'active') data = data.filter(b => !b.returnDate);
        else if (s === 'returned') data = data.filter(b => !!b.returnDate);
        else data = data.filter(b => b.status === s);
      }
      this.render(data);
    };
    searchInput?.addEventListener('input', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);
  },

  async populateBorrowForm() {
    // Books select
    const bookSelect = document.getElementById('borrowBookId');
    if (bookSelect) {
      try {
        const res = await API.get('/books/fetch_books.php?status=available');
        (res.data || []).forEach(b => {
          const opt = document.createElement('option');
          opt.value = b.id; opt.textContent = `${b.title} (${b.available} available)`;
          bookSelect.appendChild(opt);
        });
      } catch { /* ignore */ }
    }

    // Students select — ADMIN/LIBRARIAN ONLY.
    // A student issuing a book is never allowed to choose who it's
    // issued to (that was the original bug), so for a student we
    // hide the field entirely and skip calling /users/fetch_users.php
    // (that endpoint is admin-only and would just 403 for a student).
    const userGroup  = document.getElementById('borrowUserGroup');
    const userSelect = document.getElementById('borrowUserId');
    if (CurrentUser.role === 'student') {
      if (userGroup)  userGroup.style.display = 'none';
      if (userSelect) userSelect.removeAttribute('data-validate'); // not part of the form for students
    } else if (userSelect) {
      try {
        const res = await API.get('/users/fetch_users.php?role=student&status=active');
        (res.data || []).forEach(u => {
          const opt = document.createElement('option');
          opt.value = u.id; opt.textContent = u.name;
          userSelect.appendChild(opt);
        });
      } catch { /* ignore */ }
    }

    // Default due date
    const dueDateInput = document.getElementById('borrowDueDate');
    if (dueDateInput) {
      const d = new Date(); d.setDate(d.getDate() + 14);
      dueDateInput.value = d.toISOString().split('T')[0];
      dueDateInput.min   = new Date().toISOString().split('T')[0];
    }
  },

  bindBorrowForm() {
    const form = document.getElementById('borrowForm');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!Validator.validate(form)) return;
      const btn = form.querySelector('[type="submit"]');
      Utils.setLoading(btn, true);
      try {
        // The logged-in student is always the borrower for themselves;
        // only an admin/librarian may pass a different user_id, taken
        // from the (admin-only) student picker. The server independently
        // re-enforces this — it never trusts user_id from a student.
        const payload = {
          book_id:  document.getElementById('borrowBookId').value,
          due_date: document.getElementById('borrowDueDate').value,
        };
        if (CurrentUser.role !== 'student') {
          payload.user_id = document.getElementById('borrowUserId').value;
        }
        const res = await API.post('/borrow/borrow_book.php', payload);
        if (!res.success) throw new Error(res.message);
        this.borrows.push(res.data);
        this.render(); this.renderStats();
        form.reset(); Validator.clearErrors(form); Modal.close('borrowModal');
        Toast.success('Book Issued', res.message);
      } catch (err) {
        Toast.error('Borrow Failed', err.message);
      } finally {
        Utils.setLoading(btn, false);
      }
    });
  },

  confirmReturn(id) {
    this.returnId = id;
    const b    = this.borrows.find(b => b.id === id);
    const nameEl = document.getElementById('returnBookName');
    if (nameEl && b) nameEl.textContent = b.bookTitle;
    Modal.open('returnModal');
  },

  async processReturn() {
    if (!this.returnId) return;
    const btn = document.getElementById('confirmReturnBtn');
    Utils.setLoading(btn, true);
    try {
      const res = await API.post('/borrow/return_book.php', { id: this.returnId });
      if (!res.success) throw new Error(res.message);
      const idx = this.borrows.findIndex(b => b.id === this.returnId);
      if (idx !== -1) {
        this.borrows[idx].returnDate = res.data.returnDate;
        this.borrows[idx].status     = 'returned';
      }
      this.render(); this.renderStats(); Modal.close('returnModal');
      Toast.success('Returned', res.message);
    } catch (err) {
      Toast.error('Return Failed', err.message);
      Modal.close('returnModal');
    } finally {
      Utils.setLoading(btn, false);
      this.returnId = null;
    }
  },

  bindReturnConfirm() {
    document.getElementById('confirmReturnBtn')?.addEventListener('click', () => this.processReturn());
  },
};

/* ============================================================
   15. USERS PAGE
   ============================================================ */
const UsersPage = {
  users: [],
  deleteId: null,

  async init() {
    await this.fetchUsers();
    this.bindSearch();
    this.bindAddForm();
  },

  async fetchUsers() {
    try {
      const res = await API.get('/users/fetch_users.php');
      if (!res.success) throw new Error(res.message);
      this.users = res.data;
      this.render();
      this.renderStats();
    } catch (err) {
      Toast.error('Users Error', err.message);
    }
  },

  render(data = this.users) {
    const countEl = document.getElementById('userCount');
    if (countEl) countEl.textContent = `${data.length} users`;
    Table.render('usersTableBody', data, [
      { key: 'name', render: u => `
        <div style="display:flex;align-items:center;gap:10px">
          ${Utils.avatarHtml(u, 34)}
          <div><div style="font-weight:500;font-size:13px">${u.name}</div><div style="font-size:11px;color:var(--txt-muted)">${u.email}</div></div>
        </div>` },
      { key: 'role',     render: u => u.role === 'admin' ? `<span class="badge badge-purple">Admin</span>` : `<span class="badge badge-blue">Student</span>` },
      { key: 'joinDate', render: u => `<span style="font-family:var(--font-mono);font-size:12px">${Utils.formatDate(u.joinDate)}</span>` },
      { key: 'borrowed', render: u => `<span style="font-family:var(--font-mono);font-weight:600">${u.borrowedCount ?? 0}</span>` },
      { key: 'status',   render: u => {
          const map = { active:'badge-green', inactive:'badge-gray', suspended:'badge-red' };
          return `<span class="badge ${map[u.status]||'badge-gray'}">${u.status}</span>`;
      }},
      { key: 'actions',  render: u => `
        <div class="table-actions">
          <button class="btn btn-secondary btn-sm" onclick="UsersPage.toggleStatus(${u.id})">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
          </button>
          ${u.id !== 1 ? `<button class="btn btn-danger btn-sm btn-icon" onclick="UsersPage.confirmDelete(${u.id})">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
          </button>` : ''}
        </div>` },
    ]);
  },

  renderStats() {
    const admins   = this.users.filter(u => u.role === 'admin').length;
    const students = this.users.filter(u => u.role === 'student').length;
    const active   = this.users.filter(u => u.status === 'active').length;
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('userStatAdmins',   admins);
    set('userStatStudents', students);
    set('userStatActive',   active);
    set('userStatTotal',    this.users.length);
  },

  bindSearch() {
    const searchInput  = document.getElementById('userSearch');
    const roleFilter   = document.getElementById('userRoleFilter');
    const statusFilter = document.getElementById('userStatusFilter');
    const applyFilters = () => {
      let data = this.users;
      const q  = (searchInput?.value || '').toLowerCase();
      if (q) data = data.filter(u => u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q));
      if (roleFilter?.value   && roleFilter.value   !== 'all') data = data.filter(u => u.role   === roleFilter.value);
      if (statusFilter?.value && statusFilter.value !== 'all') data = data.filter(u => u.status === statusFilter.value);
      this.render(data);
    };
    searchInput?.addEventListener('input', applyFilters);
    roleFilter?.addEventListener('change', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);
  },

  bindAddForm() {
    const form = document.getElementById('addUserForm');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!Validator.validate(form)) return;
      const btn = form.querySelector('[type="submit"]');
      Utils.setLoading(btn, true);
      try {
        const res = await API.post('/users/add_user.php', {
          full_name: document.getElementById('userName').value.trim(),
          email:     document.getElementById('userEmail').value.trim(),
          password:  document.getElementById('userPassword').value,
          role:      document.getElementById('userRole').value,
        });
        if (!res.success) throw new Error(res.message);
        this.users.push(res.data);
        this.render(); this.renderStats();
        form.reset(); Validator.clearErrors(form); Modal.close('addUserModal');
        Toast.success('User Added', res.message);
      } catch (err) {
        Toast.error('Add Failed', err.message);
      } finally {
        Utils.setLoading(btn, false);
      }
    });
  },

  async toggleStatus(id) {
    try {
      const res = await API.post('/users/update_user.php', { id, action: 'toggle_status' });
      if (!res.success) throw new Error(res.message);
      const user = this.users.find(u => u.id === id);
      if (user) user.status = res.data.status;
      this.render(); this.renderStats();
      Toast.info('Status Updated', res.message);
    } catch (err) {
      Toast.error('Update Failed', err.message);
    }
  },

  confirmDelete(id) {
    this.deleteId = id;
    const user   = this.users.find(u => u.id === id);
    const nameEl = document.getElementById('deleteUserName');
    if (nameEl && user) nameEl.textContent = user.name;
    Modal.open('deleteUserModal');
  },

  async deleteUser() {
    if (!this.deleteId) return;
    const btn = document.querySelector('#deleteUserModal .btn-danger');
    Utils.setLoading(btn, true);
    try {
      const res = await API.post('/users/delete_user.php', { id: this.deleteId });
      if (!res.success) throw new Error(res.message);
      this.users = this.users.filter(u => u.id !== this.deleteId);
      this.render(); this.renderStats(); Modal.close('deleteUserModal');
      Toast.success('User Deleted', res.message);
    } catch (err) {
      Toast.error('Delete Failed', err.message);
      Modal.close('deleteUserModal');
    } finally {
      Utils.setLoading(btn, false);
      this.deleteId = null;
    }
  },
};


// GyanGrid front-end: form checks, Fetch (Ajax) actions with loading indicators, toasts, theme toggle.
const csrf = () => document.querySelector('meta[name="csrf"]').content;
const base = () => document.querySelector('meta[name="base"]').content;

function toast(message, type = 'success') {
  const el = document.createElement('div');
  el.className = `toast align-items-center text-bg-${type} border-0`;
  el.innerHTML = `<div class="d-flex"><div class="toast-body"></div><button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
  el.querySelector('.toast-body').textContent = message;
  document.getElementById('toasts').appendChild(el);
  const t = new bootstrap.Toast(el, { delay: 3500 });
  t.show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

/** POST to a JSON endpoint. Never throws: network/server problems become a friendly message. */
async function postJSON(path, data) {
  try {
    const res = await fetch(base() + '/' + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': csrf() },
      body: new URLSearchParams(data),
    });
    return await res.json();
  } catch (err) {
    return { success: false, message: 'Something went wrong, try again.' };
  }
}

/** Show a spinner inside a button while an async job runs. */
async function withSpinner(btn, job) {
  const html = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
  try { return await job(); }
  finally { btn.innerHTML = html; btn.disabled = false; }
}

// ---------- client-side form validation ----------
function fieldLabel(el) { return el.dataset.label || el.name || 'This field'; }
function setInvalid(el, msg) {
  el.classList.add('is-invalid');
  let fb = el.parentElement.querySelector('.invalid-feedback');
  if (!fb) { fb = document.createElement('div'); fb.className = 'invalid-feedback'; el.after(fb); }
  fb.textContent = msg;
}
function clearInvalid(el) { el.classList.remove('is-invalid'); }

document.querySelectorAll('form[data-validate]').forEach(form => {
  form.addEventListener('submit', ev => {
    let ok = true;
    form.querySelectorAll('input, select, textarea').forEach(el => {
      clearInvalid(el);
      const v = el.type === 'file' ? (el.files.length ? 'x' : '') : el.value.trim();
      if (el.required && v === '') { setInvalid(el, `${fieldLabel(el)} can't be empty.`); ok = false; return; }
      if (v === '') return;
      if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { setInvalid(el, 'Enter a valid email address.'); ok = false; return; }
      if (el.minLength > 0 && v.length < el.minLength) { setInvalid(el, `${fieldLabel(el)} must be at least ${el.minLength} characters.`); ok = false; return; }
      if (el.dataset.match && v !== document.querySelector(el.dataset.match).value) { setInvalid(el, 'Passwords do not match.'); ok = false; return; }
      if (el.type === 'file' && el.files[0] && el.files[0].size > 10 * 1024 * 1024) { setInvalid(el, 'File is too large (max 10 MB).'); ok = false; }
    });
    if (!ok) ev.preventDefault();
  });
});

// ---------- bookmark toggle (event delegation so it works on every page) ----------
document.addEventListener('click', async ev => {
  const btn = ev.target.closest('[data-bookmark]');
  if (!btn) return;
  ev.preventDefault();
  const res = await withSpinner(btn, () => postJSON('api/bookmark.php', { id: btn.dataset.bookmark }));
  if (!res.success) { toast(res.message, 'danger'); return; }
  const icon = btn.querySelector('i');
  icon.className = 'bi ' + (res.bookmarked ? 'bi-bookmark-fill' : 'bi-bookmark');
  toast(res.message);
  if (!res.bookmarked && btn.closest('[data-remove-on-unbookmark]')) {
    const col = btn.closest('.resource-col');
    col.classList.add('fade-out');
    setTimeout(() => col.remove(), 350);
  }
});

// ---------- rating ----------
const ratingForm = document.getElementById('ratingForm');
if (ratingForm) {
  ratingForm.addEventListener('submit', async ev => {
    ev.preventDefault();
    const btn = ratingForm.querySelector('button[type=submit]');
    const data = Object.fromEntries(new FormData(ratingForm));
    if (!data.rating) { toast('Please choose a rating.', 'warning'); return; }
    const res = await withSpinner(btn, () => postJSON('api/rating.php', { id: ratingForm.dataset.id, ...data }));
    toast(res.message, res.success ? 'success' : 'danger');
    if (res.success) {
      document.getElementById('avgRating').firstChild.textContent = res.avg + ' ';
      document.getElementById('ratingCount').textContent = res.count;
      btn.textContent = 'Update';
    }
  });
}

// ---------- report ----------
const reportForm = document.getElementById('reportForm');
if (reportForm) {
  reportForm.addEventListener('submit', async ev => {
    ev.preventDefault();
    const btn = reportForm.querySelector('button[type=submit]');
    const data = Object.fromEntries(new FormData(reportForm));
    const res = await withSpinner(btn, () => postJSON('api/report.php', { id: reportForm.dataset.id, ...data }));
    toast(res.message, res.success ? 'success' : 'danger');
    if (res.success) { reportForm.reset(); bootstrap.Collapse.getOrCreateInstance('#reportBox').hide(); }
  });
}

// ---------- admin actions (approve, reject, dismiss, remove, suspend, delete) ----------
document.addEventListener('click', async ev => {
  const btn = ev.target.closest('[data-admin]');
  if (!btn) return;
  const data = JSON.parse(btn.dataset.admin);
  if (btn.dataset.confirm && !confirm(btn.dataset.confirm)) return;
  if (btn.dataset.askReason) {
    const reason = prompt('Reason for rejecting (the student will see this):');
    if (reason === null) return;
    data.reason = reason;
  }
  const redirectTo = data.redirect; delete data.redirect;
  const res = await withSpinner(btn, () => postJSON('api/admin.php', data));
  toast(res.message, res.success ? 'success' : 'danger');
  if (!res.success) return;
  if (redirectTo) { setTimeout(() => location.href = redirectTo, 600); return; }
  if (btn.dataset.reload) { setTimeout(() => location.reload(), 500); return; }
  const row = btn.closest('.admin-row');
  if (row) { row.classList.add('fade-out'); setTimeout(() => row.remove(), 350); }
});

// ---------- dark mode saved per user ----------
const themeBtn = document.getElementById('themeToggle');
if (themeBtn) {
  themeBtn.addEventListener('click', async () => {
    const next = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.bsTheme = next;
    const res = await postJSON('api/theme.php', { theme: next });
    if (!res.success) toast(res.message, 'danger');
  });
}

async function onGoogleCredential(resp) {
    const res = await postJSON('api/google-login.php', {
        credential: resp.credential
    });

    if (res.success) {
        location.href = base() + '/' + res.redirect;
    } else {
        toast(res.message, 'danger');
    }
}


// ---------- clear click / active feedback and custom department/course inputs ----------
document.addEventListener('click', ev => {
  const target = ev.target.closest('button, .btn, .nav-link, .dropdown-item, [data-clickable]');
  if (!target) return;
  target.classList.add('is-clicked');
  window.setTimeout(() => target.classList.remove('is-clicked'), 220);
});

document.querySelectorAll('[data-custom-select]').forEach(select => {
  const sync = () => {
    const key = select.dataset.customSelect;
    const form = select.closest('form');
    const custom = form?.querySelector(`[data-custom-field="${key}"]`);
    if (custom) {
      custom.classList.toggle('d-none', select.value !== '__custom');
      custom.required = select.value === '__custom';
    }
    if (key === 'course') {
      const departmentSelect = form?.querySelector('[name="department_id"]');
      if (departmentSelect) departmentSelect.required = select.value === '__custom';
      const wrap = form?.querySelector('[data-custom-course]');
      if (wrap) {
        const show = select.value === '__custom';
        wrap.classList.toggle('d-none', !show);
        wrap.querySelectorAll('input').forEach(input => input.required = show);
      }
    }
  };
  select.addEventListener('change', sync);
  sync();
});

// If a user selects a custom department, do not submit the placeholder value as an ID.
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', () => {
    form.querySelectorAll('select[data-custom-select], select[name="department"]').forEach(select => {
      if (select.value === '__custom') select.dataset.customChoice = 'yes';
    });
  });
});

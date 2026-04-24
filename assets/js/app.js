/**
 * WISEWORDS Dashboard — Frontend Logic
 */

'use strict';

// ── State ──────────────────────────────────────────────────────────────────────
const App = {
  config: {},
  history: [],
  generating: false,
};

// ── DOM helpers ────────────────────────────────────────────────────────────────
const $  = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

async function parseApiJson(resp) {
  const raw = await resp.text();
  try {
    return JSON.parse(raw);
  } catch (_) {
    const snippet = raw.replace(/\s+/g, ' ').trim().slice(0, 140);
    throw new Error(`Server returned non-JSON response (${resp.status}): ${snippet}`);
  }
}

// ── Toast notifications ────────────────────────────────────────────────────────
function toast(message, type = 'info', duration = 4500) {
  const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
  const container = $('#toast-container');
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.innerHTML = `<span>${icons[type] || '💬'}</span><span>${message}</span>`;
  container.appendChild(el);
  setTimeout(() => el.remove(), duration);
}

// ── Navigation ─────────────────────────────────────────────────────────────────
function navigate(panelId) {
  $$('.panel').forEach(p => p.classList.remove('active'));
  $$('.sidebar-item').forEach(b => b.classList.remove('active'));

  const panel = $(`#panel-${panelId}`);
  if (panel) panel.classList.add('active');

  const btn = $(`[data-panel="${panelId}"]`);
  if (btn) btn.classList.add('active');

  if (panelId === 'history') loadHistory();
  if (panelId === 'settings') loadSettingsForm();
}

// ── Theme toggle ───────────────────────────────────────────────────────────────
function initTheme() {
  const stored = localStorage.getItem('ww_theme');
  const preferred = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
  setTheme(stored || preferred);
}

function setTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem('ww_theme', theme);
  const btn = $('#theme-toggle');
  if (btn) btn.textContent = theme === 'dark' ? '☀️' : '🌙';
}

function toggleTheme() {
  const current = document.documentElement.getAttribute('data-theme') || 'dark';
  setTheme(current === 'dark' ? 'light' : 'dark');
}

// ── Generate post ──────────────────────────────────────────────────────────────
async function generatePost() {
  if (App.generating) return;
  App.generating = true;

  const btn = $('#btn-generate');
  btn.classList.add('loading');
  btn.disabled = true;
  const label = btn.querySelector('.btn-label');
  if (label) label.textContent = 'Generating…';

  try {
    const resp = await fetch('api/generate.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
    });

    const data = await parseApiJson(resp);

    if (data.success) {
      toast('Post generated and published successfully! 🎉', 'success', 6000);
      showLatestPost(data.data);
      loadStats();
    } else {
      toast(`Generation failed: ${data.error}`, 'error', 8000);
    }
  } catch (err) {
    toast(`Network error: ${err.message}`, 'error');
  } finally {
    App.generating = false;
    btn.classList.remove('loading');
    btn.disabled = false;
    if (label) label.textContent = 'Generate & Publish Now';
  }
}

async function generatePreview() {
  if (App.generating) return;
  App.generating = true;

  const btn = $('#btn-preview');
  const quoteInput = $('#preview-quote');
  const captionInput = $('#preview-caption');
  const payload = {
    quote: quoteInput ? quoteInput.value.trim() : '',
    caption: captionInput ? captionInput.value.trim() : '',
  };

  btn.classList.add('loading');
  btn.disabled = true;
  const label = btn.querySelector('.btn-label');
  if (label) label.textContent = 'Rendering Preview…';

  try {
    const resp = await fetch('api/preview.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });

    const data = await parseApiJson(resp);

    if (data.success) {
      toast('Preview generated successfully. No post was published.', 'success', 6000);
      showLatestPost(data.data);
    } else {
      toast(`Preview failed: ${data.error}`, 'error', 8000);
    }
  } catch (err) {
    toast(`Network error: ${err.message}`, 'error');
  } finally {
    App.generating = false;
    btn.classList.remove('loading');
    btn.disabled = false;
    if (label) label.textContent = 'Preview Only (No API)';
  }
}

// ── Show the latest generated post ────────────────────────────────────────────
function showLatestPost(entry) {
  if (!entry) return;

  const container = $('#latest-post');
  if (!container) return;

  const imageUrl = entry.image
    ? `output/posts/${encodeURIComponent(entry.image)}`
    : null;

  const fbStatus  = entry.platforms?.facebook?.success;
  const igStatus  = entry.platforms?.instagram?.success;

  container.innerHTML = `
    <div class="preview-section">
      <div class="card">
        <div class="card-header">📸 Post Image</div>
        <div class="card-body">
          ${imageUrl
            ? `<img src="${imageUrl}" alt="Generated post" style="width:100%;border-radius:8px;">`
            : `<div class="post-image-preview empty">🖼️ Image not available</div>`}
          ${imageUrl
            ? `<a href="${imageUrl}" download class="btn btn-secondary mt-4" style="width:100%;justify-content:center;">⬇ Download Image</a>`
            : ''}
        </div>
      </div>
      <div class="card">
        <div class="card-header">✍️ Generated Content</div>
        <div class="card-body">
          <div class="quote-block">${escHtml(entry.quote || '—')}</div>
          <p class="caption-text">${escHtml(entry.caption || '')}</p>
          <p class="hashtag-text">${escHtml(entry.hashtags || '')}</p>
          <div class="section-divider"></div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <span class="badge ${fbStatus === true ? 'badge-success' : fbStatus === false ? 'badge-danger' : 'badge-muted'}">
              ${fbStatus === true ? '✓' : fbStatus === false ? '✗' : '−'} Facebook
            </span>
            <span class="badge ${igStatus === true ? 'badge-success' : igStatus === false ? 'badge-danger' : 'badge-muted'}">
              ${igStatus === true ? '✓' : igStatus === false ? '✗' : '−'} Instagram
            </span>
          </div>
        </div>
      </div>
    </div>`;
}

// ── Stats ──────────────────────────────────────────────────────────────────────
async function loadStats() {
  try {
    const resp = await fetch('api/history.php?limit=100');
    const data = await parseApiJson(resp);
    if (!data.success) return;

    App.history = data.history || [];
    const total  = data.total || 0;
    const todayStr = new Date().toISOString().slice(0, 10);
    const todayCount = App.history.filter(h => h.date && h.date.startsWith(todayStr)).length;
    const fbOk = App.history.filter(h => h.platforms?.facebook?.success).length;
    const igOk = App.history.filter(h => h.platforms?.instagram?.success).length;

    setStatValue('stat-total',   total);
    setStatValue('stat-today',   todayCount);
    setStatValue('stat-facebook', fbOk);
    setStatValue('stat-instagram', igOk);

    // Show latest post on dashboard
    if (App.history.length > 0) {
      showLatestPost(App.history[0]);
    }
  } catch (_) { /* silently ignore */ }
}

function setStatValue(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

// ── History panel ──────────────────────────────────────────────────────────────
async function loadHistory() {
  const grid = $('#history-grid');
  if (!grid) return;

  grid.innerHTML = '<p class="text-muted text-sm pulse" style="padding:20px;">Loading history…</p>';

  try {
    const resp = await fetch('api/history.php?limit=50');
    const data = await parseApiJson(resp);

    if (!data.success || !data.history.length) {
      grid.innerHTML = `<div class="empty-state"><div class="empty-icon">📭</div><p>No posts generated yet.</p></div>`;
      return;
    }

    grid.innerHTML = data.history.map(entry => buildHistoryCard(entry)).join('');
  } catch (err) {
    grid.innerHTML = `<p class="text-muted text-sm">Error loading history: ${escHtml(err.message)}</p>`;
  }
}

function buildHistoryCard(entry) {
  const date = entry.date ? new Date(entry.date).toLocaleDateString(undefined, {
    month: 'short', day: 'numeric', year: 'numeric'
  }) : 'Unknown date';

  const imgHtml = entry.image_url
    ? `<img class="thumb" src="${entry.image_url}" alt="Post" loading="lazy">`
    : `<div class="thumb no-image">🖼️</div>`;

  const fbBadge = entry.platforms?.facebook?.success === true
    ? '<span class="badge badge-success">FB ✓</span>'
    : entry.platforms?.facebook?.success === false
    ? '<span class="badge badge-danger">FB ✗</span>'
    : '';

  const igBadge = entry.platforms?.instagram?.success === true
    ? '<span class="badge badge-success">IG ✓</span>'
    : entry.platforms?.instagram?.success === false
    ? '<span class="badge badge-danger">IG ✗</span>'
    : '';

  const statusBadge = entry.status === 'error'
    ? '<span class="badge badge-danger">Error</span>'
    : '';

  return `
    <div class="history-item" onclick="openHistoryModal(${escAttr(JSON.stringify(entry))})">
      ${imgHtml}
      <div class="item-meta">
        <div class="item-date">${escHtml(date)}</div>
        <div class="item-quote">${escHtml(entry.quote || entry.error || '—')}</div>
        <div class="item-badges">${fbBadge}${igBadge}${statusBadge}</div>
      </div>
    </div>`;
}

function openHistoryModal(entry) {
  const modal = $('#history-modal');
  const body  = $('#history-modal-body');
  if (!modal || !body) return;

  const date = entry.date ? new Date(entry.date).toLocaleString() : '—';
  const imgUrl = entry.image_url || null;

  const fbResult = entry.platforms?.facebook;
  const igResult = entry.platforms?.instagram;

  body.innerHTML = `
    <p class="text-muted text-sm mb-4">${escHtml(date)}</p>
    ${imgUrl ? `<img src="${imgUrl}" alt="Post" style="width:100%;border-radius:8px;margin-bottom:16px;">` : ''}
    ${entry.quote ? `<div class="quote-block">${escHtml(entry.quote)}</div>` : ''}
    ${entry.caption ? `<p class="caption-text mt-4">${escHtml(entry.caption)}</p>` : ''}
    ${entry.hashtags ? `<p class="hashtag-text">${escHtml(entry.hashtags)}</p>` : ''}
    ${entry.error ? `<p class="text-sm" style="color:var(--danger);margin-top:12px;">Error: ${escHtml(entry.error)}</p>` : ''}
    <div class="section-divider"></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      ${fbResult ? `<span class="badge ${fbResult.success ? 'badge-success' : 'badge-danger'}">Facebook: ${fbResult.success ? 'Published ✓' : 'Failed ✗'}</span>` : ''}
      ${igResult ? `<span class="badge ${igResult.success ? 'badge-success' : 'badge-danger'}">Instagram: ${igResult.success ? 'Published ✓' : 'Failed ✗'}</span>` : ''}
    </div>
    ${imgUrl ? `<a href="${imgUrl}" download class="btn btn-secondary mt-4">⬇ Download Image</a>` : ''}`;

  modal.classList.add('open');
}

// ── Settings form ──────────────────────────────────────────────────────────────
async function loadSettingsForm() {
  try {
    const resp = await fetch('api/history.php?limit=1');
    // We just need the config — load it via a hidden meta tag set by PHP
    const meta = document.querySelector('meta[name="app-config"]');
    if (!meta) return;
    const cfg = JSON.parse(meta.content);
    populateSettings(cfg);
  } catch (_) { /* ignore */ }
}

function populateSettings(cfg) {
  const set = (id, val) => {
    const el = document.getElementById(id);
    if (!el) return;
    if (el.type === 'checkbox') el.checked = !!val;
    else el.value = val ?? '';
  };

  set('cfg-openai-key',    cfg?.openai?.api_key   || '');
  set('cfg-openai-model',  cfg?.openai?.model      || 'gpt-4o-mini');
  set('cfg-fb-page-id',    cfg?.facebook?.page_id  || '');
  set('cfg-fb-token',      cfg?.facebook?.access_token || '');
  set('cfg-ig-user-id',    cfg?.instagram?.user_id || '');
  set('cfg-ig-token',      cfg?.instagram?.access_token || '');
  set('cfg-schedule-time', cfg?.schedule?.time      || '09:00');
  set('cfg-schedule-on',   cfg?.schedule?.enabled   ?? false);
  set('cfg-hashtags',      cfg?.post?.hashtags       || '');
  set('cfg-theme',         cfg?.post?.image_theme    || 'random');
  set('cfg-public-url',    cfg?.paths?.public_url    || '');

  const platforms = cfg?.post?.platforms || [];
  const cbFb = document.getElementById('cfg-plat-fb');
  const cbIg = document.getElementById('cfg-plat-ig');
  if (cbFb) cbFb.checked = platforms.includes('facebook');
  if (cbIg) cbIg.checked = platforms.includes('instagram');
}

async function saveSettings() {
  const get = id => {
    const el = document.getElementById(id);
    if (!el) return undefined;
    return el.type === 'checkbox' ? el.checked : el.value;
  };

  const payload = {
    openai:    { api_key: get('cfg-openai-key'), model: get('cfg-openai-model') },
    facebook:  { page_id: get('cfg-fb-page-id'), access_token: get('cfg-fb-token') },
    instagram: { user_id: get('cfg-ig-user-id'), access_token: get('cfg-ig-token') },
    schedule:  { time: get('cfg-schedule-time'), enabled: get('cfg-schedule-on') },
    post: {
      platforms:   [
        ...(get('cfg-plat-fb') ? ['facebook']  : []),
        ...(get('cfg-plat-ig') ? ['instagram'] : []),
      ],
      image_theme: get('cfg-theme'),
      hashtags:    get('cfg-hashtags'),
    },
    paths: { public_url: get('cfg-public-url') },
  };

  const btn = $('#btn-save-settings');
  if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

  try {
    const resp = await fetch('api/settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await parseApiJson(resp);
    if (data.success) {
      toast('Settings saved successfully!', 'success');
      // Refresh page to update PHP-rendered config meta
      setTimeout(() => location.reload(), 1200);
    } else {
      toast(`Failed to save: ${data.error}`, 'error');
    }
  } catch (err) {
    toast(`Error: ${err.message}`, 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Save Settings'; }
  }
}

// ── Utility ────────────────────────────────────────────────────────────────────
function escHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function escAttr(str) {
  return String(str).replace(/'/g, '&#39;').replace(/"/g, '&quot;');
}

// ── Bootstrap ──────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  navigate('dashboard');
  loadStats();

  // Theme toggle
  const themeBtn = $('#theme-toggle');
  if (themeBtn) themeBtn.addEventListener('click', toggleTheme);

  // Sidebar navigation
  $$('.sidebar-item[data-panel]').forEach(btn => {
    btn.addEventListener('click', () => navigate(btn.dataset.panel));
  });

  // Generate button
  const genBtn = $('#btn-generate');
  if (genBtn) genBtn.addEventListener('click', generatePost);

  // Preview button
  const previewBtn = $('#btn-preview');
  if (previewBtn) previewBtn.addEventListener('click', generatePreview);

  // Save settings
  const saveBtn = $('#btn-save-settings');
  if (saveBtn) saveBtn.addEventListener('click', saveSettings);

  // Close modal
  $$('.modal-close, .modal-overlay').forEach(el => {
    el.addEventListener('click', e => {
      if (e.target === el) $$('.modal-overlay').forEach(m => m.classList.remove('open'));
    });
  });

  // ESC key closes modals
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') $$('.modal-overlay').forEach(m => m.classList.remove('open'));
  });
});

<?php
require_once __DIR__ . '/config.php';

$cfg     = load_config();
$history = load_history();

// Mask API keys for meta tag (never expose full keys in HTML)
$safe_cfg = $cfg;
$safe_cfg['openai']['api_key']           = strlen($cfg['openai']['api_key'] ?? '') > 4
    ? str_repeat('•', strlen($cfg['openai']['api_key']) - 4) . substr($cfg['openai']['api_key'], -4)
    : $cfg['openai']['api_key'];
$safe_cfg['facebook']['access_token']    = strlen($cfg['facebook']['access_token'] ?? '') > 4
    ? '••••' . substr($cfg['facebook']['access_token'], -4)
    : $cfg['facebook']['access_token'];
$safe_cfg['instagram']['access_token']   = strlen($cfg['instagram']['access_token'] ?? '') > 4
    ? '••••' . substr($cfg['instagram']['access_token'], -4)
    : $cfg['instagram']['access_token'];

// Check API connection status
$openai_ok   = !empty($cfg['openai']['api_key'])           && $cfg['openai']['api_key']           !== 'YOUR_OPENAI_API_KEY_HERE';
$facebook_ok = !empty($cfg['facebook']['page_id'])         && $cfg['facebook']['page_id']         !== 'YOUR_FACEBOOK_PAGE_ID'
            && !empty($cfg['facebook']['access_token'])    && $cfg['facebook']['access_token']    !== 'YOUR_FACEBOOK_PAGE_ACCESS_TOKEN';
$instagram_ok= !empty($cfg['instagram']['user_id'])        && $cfg['instagram']['user_id']        !== 'YOUR_INSTAGRAM_BUSINESS_USER_ID'
            && !empty($cfg['instagram']['access_token'])   && $cfg['instagram']['access_token']   !== 'YOUR_INSTAGRAM_ACCESS_TOKEN';

$setup_needed = !$openai_ok || !$facebook_ok || !$instagram_ok;

$total_posts    = count($history);
$today_str      = date('Y-m-d');
$posts_today    = count(array_filter($history, function ($h) use ($today_str) {
  return isset($h['date']) && ww_starts_with($h['date'], $today_str);
}));
$fb_success     = count(array_filter($history, function ($h) {
  return ($h['platforms']['facebook']['success'] ?? false) === true;
}));
$ig_success     = count(array_filter($history, function ($h) {
  return ($h['platforms']['instagram']['success'] ?? false) === true;
}));
$schedule_time  = $cfg['schedule']['time'] ?? '09:00';
$schedule_on    = $cfg['schedule']['enabled'] ?? false;

// Latest post for preview
$latest = $history[0] ?? null;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>WISEWORDS — AI Social Media Manager</title>
<meta name="app-config" content="<?= htmlspecialchars(json_encode($cfg), ENT_QUOTES) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="app-wrapper">

  <!-- ── Topbar ──────────────────────────────────────────────────────── -->
  <header class="topbar">
    <div class="topbar-brand">
      <div class="brand-icon">✨</div>
      <span>WISEWORDS</span>
    </div>
    <div class="topbar-actions">
      <span class="text-muted text-sm" style="display:flex;align-items:center;gap:6px;">
        <span class="status-dot <?= $openai_ok ? 'ok' : 'missing' ?>"></span>
        AI <?= $openai_ok ? 'Ready' : 'Unconfigured' ?>
      </span>
      <button id="theme-toggle" class="theme-toggle" title="Toggle theme">🌙</button>
    </div>
  </header>

  <!-- ── Sidebar ─────────────────────────────────────────────────────── -->
  <nav class="sidebar">
    <span class="sidebar-label">Navigation</span>
    <button class="sidebar-item active" data-panel="dashboard">
      <span class="icon">🏠</span> Dashboard
    </button>
    <button class="sidebar-item" data-panel="history">
      <span class="icon">📚</span> Post History
    </button>
    <button class="sidebar-item" data-panel="settings">
      <span class="icon">⚙️</span> Settings
    </button>
    <button class="sidebar-item" data-panel="setup">
      <span class="icon">🚀</span> Setup Guide
    </button>
  </nav>

  <!-- ── Main Content ────────────────────────────────────────────────── -->
  <main class="main-content">

    <!-- ════════════════════════════════════════════════════════════════ -->
    <!-- DASHBOARD PANEL                                                  -->
    <!-- ════════════════════════════════════════════════════════════════ -->
    <section id="panel-dashboard" class="panel active">

      <div class="page-header">
        <div>
          <h1 class="page-title">Dashboard</h1>
          <p class="page-subtitle">Generate and publish daily mental healing posts</p>
        </div>
        <span class="text-muted text-sm"><?= date('l, F j, Y') ?></span>
      </div>

      <?php if ($setup_needed): ?>
      <div class="setup-notice">
        <div class="notice-icon">⚙️</div>
        <div>
          <h3>Setup Required</h3>
          <p>Some API credentials are missing. Go to <strong>Settings</strong> to configure your OpenAI and social media API keys before generating posts.</p>
        </div>
      </div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card primary">
          <div class="stat-icon">📝</div>
          <div class="stat-value" id="stat-total"><?= $total_posts ?></div>
          <div class="stat-label">Total Posts</div>
        </div>
        <div class="stat-card success">
          <div class="stat-icon">📅</div>
          <div class="stat-value" id="stat-today"><?= $posts_today ?></div>
          <div class="stat-label">Posts Today</div>
        </div>
        <div class="stat-card info">
          <div class="stat-icon">📘</div>
          <div class="stat-value" id="stat-facebook"><?= $fb_success ?></div>
          <div class="stat-label">Facebook Published</div>
        </div>
        <div class="stat-card warning">
          <div class="stat-icon">📸</div>
          <div class="stat-value" id="stat-instagram"><?= $ig_success ?></div>
          <div class="stat-label">Instagram Published</div>
        </div>
      </div>

      <!-- Generate card -->
      <div class="generate-card">
        <h2>✨ Generate Today's Post</h2>
        <p>Use AI to create a fresh mental healing quote, generate a beautiful image, and publish to your social platforms instantly.</p>
        <div class="preview-custom-inputs">
          <textarea id="preview-quote" class="form-control" rows="3" maxlength="420" placeholder="Optional custom quote for preview (leave empty to use sample quote)"></textarea>
          <textarea id="preview-caption" class="form-control" rows="2" maxlength="420" placeholder="Optional custom caption for preview"></textarea>
        </div>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
          <button id="btn-preview" class="btn btn-secondary btn-lg" title="Generate visual preview only (no API required)">
            <div class="spinner"></div>
            <span class="btn-label">Preview Only (No API)</span>
          </button>
          <button id="btn-generate" class="btn btn-primary btn-lg" <?= $setup_needed ? 'title="Configure API keys in Settings first"' : '' ?>>
            <div class="spinner"></div>
            <span class="btn-label">Generate &amp; Publish Now</span>
          </button>
        </div>
        <?php if ($schedule_on): ?>
        <p class="text-muted text-sm mt-4">⏰ Auto-scheduler is <strong>active</strong> — daily post scheduled for <strong><?= htmlspecialchars($schedule_time) ?> UTC</strong></p>
        <?php else: ?>
        <p class="text-muted text-sm mt-4">⏰ Auto-scheduler is <strong>off</strong> — enable it in Settings</p>
        <?php endif; ?>
      </div>

      <!-- Platform status -->
      <div class="preview-section">
        <div class="card">
          <div class="card-header">🔗 Platform Status</div>
          <div class="card-body">
            <div class="platform-row">
              <span class="platform-icon">🤖</span>
              <span class="platform-name">OpenAI (Quote Generation)</span>
              <span class="status-dot <?= $openai_ok ? 'ok' : 'missing' ?>"></span>
              <span class="text-sm text-muted"><?= $openai_ok ? 'Connected' : 'Not set' ?></span>
            </div>
            <div class="platform-row">
              <span class="platform-icon">📘</span>
              <span class="platform-name">Facebook Page</span>
              <span class="status-dot <?= $facebook_ok ? 'ok' : 'missing' ?>"></span>
              <span class="text-sm text-muted"><?= $facebook_ok ? 'Connected' : 'Not set' ?></span>
            </div>
            <div class="platform-row">
              <span class="platform-icon">📸</span>
              <span class="platform-name">Instagram Business</span>
              <span class="status-dot <?= $instagram_ok ? 'ok' : 'missing' ?>"></span>
              <span class="text-sm text-muted"><?= $instagram_ok ? 'Connected' : 'Not set' ?></span>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">📊 Quick Stats</div>
          <div class="card-body">
            <div class="platform-row">
              <span class="platform-icon">🎨</span>
              <span class="platform-name">Image Theme</span>
              <span class="badge badge-info"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $cfg['post']['image_theme'] ?? 'random'))) ?></span>
            </div>
            <div class="platform-row">
              <span class="platform-icon">🤖</span>
              <span class="platform-name">AI Model</span>
              <span class="text-sm text-muted"><?= htmlspecialchars($cfg['openai']['model'] ?? 'gpt-4o-mini') ?></span>
            </div>
            <div class="platform-row">
              <span class="platform-icon">⏰</span>
              <span class="platform-name">Daily Post Time</span>
              <span class="text-sm text-muted"><?= htmlspecialchars($schedule_time) ?> UTC</span>
            </div>
            <div class="platform-row">
              <span class="platform-icon">📁</span>
              <span class="platform-name">Saved Images</span>
              <?php
              $img_count = count(glob(OUTPUT_DIR . '/*.jpg') ?: []);
              ?>
              <span class="badge badge-muted"><?= $img_count ?> files</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Latest post preview (JS-rendered after generation, PHP pre-render on load) -->
      <div id="latest-post">
        <?php if ($latest && !empty($latest['image'])): ?>
        <?php
        $img_url = 'output/posts/' . rawurlencode($latest['image']);
        $fb_ok   = ($latest['platforms']['facebook']['success'] ?? null) === true;
        $ig_ok   = ($latest['platforms']['instagram']['success'] ?? null) === true;
        ?>
        <div class="card" style="margin-bottom:0;">
          <div class="card-header">
            🕐 Latest Post — <?= date('M j, Y', strtotime($latest['date'])) ?>
          </div>
          <div class="card-body">
            <div class="preview-section">
              <div>
                <img src="<?= htmlspecialchars($img_url) ?>" alt="Latest post" style="width:100%;border-radius:8px;">
                <a href="<?= htmlspecialchars($img_url) ?>" download class="btn btn-secondary mt-4" style="width:100%;justify-content:center;">⬇ Download</a>
              </div>
              <div>
                <div class="quote-block"><?= htmlspecialchars($latest['quote'] ?? '') ?></div>
                <p class="caption-text mt-4"><?= htmlspecialchars($latest['caption'] ?? '') ?></p>
                <p class="hashtag-text"><?= htmlspecialchars($latest['hashtags'] ?? '') ?></p>
                <div class="section-divider"></div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <span class="badge <?= $fb_ok ? 'badge-success' : 'badge-muted' ?>">
                    <?= $fb_ok ? '✓' : '−' ?> Facebook
                  </span>
                  <span class="badge <?= $ig_ok ? 'badge-success' : 'badge-muted' ?>">
                    <?= $ig_ok ? '✓' : '−' ?> Instagram
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php elseif ($total_posts === 0): ?>
        <div class="empty-state">
          <div class="empty-icon">✨</div>
          <p>No posts yet. Click <strong>Generate &amp; Publish Now</strong> to create your first post!</p>
        </div>
        <?php endif; ?>
      </div>

    </section><!-- /dashboard -->


    <!-- ════════════════════════════════════════════════════════════════ -->
    <!-- HISTORY PANEL                                                    -->
    <!-- ════════════════════════════════════════════════════════════════ -->
    <section id="panel-history" class="panel">
      <div class="page-header">
        <div>
          <h1 class="page-title">Post History</h1>
          <p class="page-subtitle">All <?= $total_posts ?> posts generated so far</p>
        </div>
        <button class="btn btn-secondary" onclick="loadHistory()">🔄 Refresh</button>
      </div>
      <div id="history-grid" class="history-grid">
        <p class="text-muted text-sm pulse">Loading…</p>
      </div>
    </section>


    <!-- ════════════════════════════════════════════════════════════════ -->
    <!-- SETTINGS PANEL                                                   -->
    <!-- ════════════════════════════════════════════════════════════════ -->
    <section id="panel-settings" class="panel">
      <div class="page-header">
        <div>
          <h1 class="page-title">Settings</h1>
          <p class="page-subtitle">Configure API keys, schedule, and post preferences</p>
        </div>
      </div>

      <div class="settings-grid">

        <!-- OpenAI -->
        <div class="settings-section">
          <div class="section-title">🤖 OpenAI</div>
          <div class="section-body">
            <div class="form-group">
              <label for="cfg-openai-key">API Key</label>
              <input type="password" id="cfg-openai-key" class="form-control"
                placeholder="sk-…"
                value="<?= htmlspecialchars($cfg['openai']['api_key'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="cfg-openai-model">Model</label>
              <select id="cfg-openai-model" class="form-control">
                <option value="gpt-4o-mini" <?= ($cfg['openai']['model'] ?? '') === 'gpt-4o-mini' ? 'selected' : '' ?>>gpt-4o-mini (recommended)</option>
                <option value="gpt-4o"      <?= ($cfg['openai']['model'] ?? '') === 'gpt-4o'      ? 'selected' : '' ?>>gpt-4o</option>
                <option value="gpt-3.5-turbo" <?= ($cfg['openai']['model'] ?? '') === 'gpt-3.5-turbo' ? 'selected' : '' ?>>gpt-3.5-turbo</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Facebook -->
        <div class="settings-section">
          <div class="section-title">📘 Facebook</div>
          <div class="section-body">
            <div class="form-group">
              <label for="cfg-fb-page-id">Page ID</label>
              <input type="text" id="cfg-fb-page-id" class="form-control"
                placeholder="123456789"
                value="<?= htmlspecialchars($cfg['facebook']['page_id'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="cfg-fb-token">Page Access Token</label>
              <input type="password" id="cfg-fb-token" class="form-control"
                placeholder="EAAxxxxxx…"
                value="<?= htmlspecialchars($cfg['facebook']['access_token'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- Instagram -->
        <div class="settings-section">
          <div class="section-title">📸 Instagram</div>
          <div class="section-body">
            <div class="form-group">
              <label for="cfg-ig-user-id">Business User ID</label>
              <input type="text" id="cfg-ig-user-id" class="form-control"
                placeholder="17841400000000000"
                value="<?= htmlspecialchars($cfg['instagram']['user_id'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="cfg-ig-token">Access Token</label>
              <input type="password" id="cfg-ig-token" class="form-control"
                placeholder="EAAxxxxxx…"
                value="<?= htmlspecialchars($cfg['instagram']['access_token'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="cfg-public-url">Public Image Base URL</label>
              <input type="url" id="cfg-public-url" class="form-control"
                placeholder="https://yourdomain.com/pgenerator/output/posts/"
                value="<?= htmlspecialchars($cfg['paths']['public_url'] ?? '') ?>">
              <small class="text-muted text-sm">Instagram requires a public HTTPS URL to fetch the image.</small>
            </div>
          </div>
        </div>

        <!-- Schedule & Post -->
        <div class="settings-section">
          <div class="section-title">⏰ Schedule &amp; Post</div>
          <div class="section-body">
            <div class="toggle-row">
              <span class="toggle-label">Enable daily auto-post</span>
              <label class="toggle">
                <input type="checkbox" id="cfg-schedule-on" <?= ($cfg['schedule']['enabled'] ?? false) ? 'checked' : '' ?>>
                <span class="toggle-track"></span>
              </label>
            </div>
            <div class="form-group">
              <label for="cfg-schedule-time">Daily Post Time (UTC)</label>
              <input type="time" id="cfg-schedule-time" class="form-control"
                value="<?= htmlspecialchars($cfg['schedule']['time'] ?? '09:00') ?>">
            </div>
            <div class="form-group">
              <label>Platforms</label>
              <div class="checkbox-group">
                <label class="checkbox-item">
                  <input type="checkbox" id="cfg-plat-fb" <?= in_array('facebook',  $cfg['post']['platforms'] ?? []) ? 'checked' : '' ?>>
                  📘 Facebook
                </label>
                <label class="checkbox-item">
                  <input type="checkbox" id="cfg-plat-ig" <?= in_array('instagram', $cfg['post']['platforms'] ?? []) ? 'checked' : '' ?>>
                  📸 Instagram
                </label>
              </div>
            </div>
            <div class="form-group">
              <label for="cfg-theme">Image Theme</label>
              <select id="cfg-theme" class="form-control">
                <?php
                $themes = [
                  'random'         => '🎲 Random',
                  'calm_blue'      => '🔵 Calm Blue',
                  'healing_purple' => '🟣 Healing Purple',
                  'warm_sunrise'   => '🟠 Warm Sunrise',
                  'mint_peace'     => '🟢 Mint Peace',
                  'rose_love'      => '🌸 Rose Love',
                  'golden_hope'    => '✨ Golden Hope',
                  'deep_ocean'     => '🌊 Deep Ocean',
                  'lavender_calm'  => '💜 Lavender Calm',
                ];
                foreach ($themes as $val => $label):
                  $sel = ($cfg['post']['image_theme'] ?? 'random') === $val ? 'selected' : '';
                ?>
                <option value="<?= $val ?>" <?= $sel ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="cfg-hashtags">Hashtags</label>
              <textarea id="cfg-hashtags" class="form-control" rows="3"
                placeholder="#WISEWORDS #MentalHealth …"><?= htmlspecialchars($cfg['post']['hashtags'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Save bar -->
        <div class="save-bar">
          <button class="btn btn-secondary" onclick="loadSettingsForm()">↩ Reset</button>
          <button id="btn-save-settings" class="btn btn-primary">💾 Save Settings</button>
        </div>

      </div>
    </section>


    <!-- ════════════════════════════════════════════════════════════════ -->
    <!-- SETUP GUIDE PANEL                                                -->
    <!-- ════════════════════════════════════════════════════════════════ -->
    <section id="panel-setup" class="panel">
      <div class="page-header">
        <div>
          <h1 class="page-title">🚀 Setup Guide</h1>
          <p class="page-subtitle">Follow these steps to get WISEWORDS running</p>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:20px;max-width:800px;">

        <div class="card">
          <div class="card-header">Step 1 — Install Python dependencies</div>
          <div class="card-body">
            <p class="text-sm mb-4">Open a terminal in the <code>pgenerator/python/</code> folder and run:</p>
            <pre style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:14px;font-size:.85rem;overflow-x:auto;"><code>pip install -r requirements.txt</code></pre>
            <p class="text-sm text-muted mt-4">Installs: openai, Pillow, requests, schedule, python-dotenv</p>
          </div>
        </div>

        <div class="card">
          <div class="card-header">Step 2 — (Optional) Install better fonts</div>
          <div class="card-body">
            <p class="text-sm mb-4">For beautiful typography, download and place fonts in <code>pgenerator/assets/fonts/</code>:</p>
            <ul style="font-size:.875rem;padding-left:20px;display:flex;flex-direction:column;gap:6px;">
              <li><strong>PlayfairDisplay-Bold.ttf</strong> &amp; <strong>PlayfairDisplay-Regular.ttf</strong> — <a href="https://fonts.google.com/specimen/Playfair+Display" target="_blank">Google Fonts</a></li>
              <li><strong>Lora-Bold.ttf</strong> &amp; <strong>Lora-Regular.ttf</strong> — <a href="https://fonts.google.com/specimen/Lora" target="_blank">Google Fonts</a></li>
            </ul>
            <p class="text-sm text-muted mt-4">The generator will automatically fall back to system fonts (Georgia, Arial) if these are missing.</p>
          </div>
        </div>

        <div class="card">
          <div class="card-header">Step 3 — Get your API keys</div>
          <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:16px;">
              <div>
                <strong>🤖 OpenAI</strong>
                <p class="text-sm text-muted">Go to <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com/api-keys</a> and create an API key.</p>
              </div>
              <div>
                <strong>📘 Facebook Page Access Token</strong>
                <ol style="font-size:.875rem;padding-left:20px;margin-top:6px;display:flex;flex-direction:column;gap:4px;">
                  <li>Go to <a href="https://developers.facebook.com" target="_blank">developers.facebook.com</a> and create an app</li>
                  <li>Add the <strong>Pages</strong> product</li>
                  <li>Generate a <strong>Page Access Token</strong> with <code>pages_manage_posts</code> + <code>pages_read_engagement</code> permissions</li>
                  <li>Copy your <strong>Page ID</strong> from your Page settings</li>
                </ol>
              </div>
              <div>
                <strong>📸 Instagram Graph API</strong>
                <ol style="font-size:.875rem;padding-left:20px;margin-top:6px;display:flex;flex-direction:column;gap:4px;">
                  <li>Your Instagram must be a <strong>Business or Creator account</strong> linked to a Facebook Page</li>
                  <li>In your Facebook App, add <strong>Instagram Graph API</strong> product</li>
                  <li>Get your <strong>Instagram Business Account ID</strong> via the Graph API Explorer</li>
                  <li>Use the same access token as Facebook (with <code>instagram_basic</code>, <code>instagram_content_publish</code> permissions)</li>
                  <li>Set a <strong>public HTTPS URL</strong> for your server in Settings (Instagram must fetch the image from a public URL)</li>
                </ol>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">Step 4 — Enable the daily scheduler</div>
          <div class="card-body">
            <p class="text-sm mb-4">To run the scheduler continuously, open a terminal and run:</p>
            <pre style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:14px;font-size:.85rem;overflow-x:auto;"><code>cd C:\xamppp1\htdocs\pgenerator\python
python scheduler.py</code></pre>
            <p class="text-sm text-muted mt-4">Or run once immediately: <code>python scheduler.py --run-now</code></p>
            <p class="text-sm text-muted mt-4">On a production Windows server, set up a <strong>Task Scheduler</strong> job to run <code>scheduler.py</code> at startup.</p>
          </div>
        </div>

        <div class="card">
          <div class="card-header">Step 5 — Test it!</div>
          <div class="card-body">
            <p class="text-sm">After configuring your API keys in <strong>Settings</strong>, go to the <strong>Dashboard</strong> and click <strong>Generate &amp; Publish Now</strong> to test the full pipeline.</p>
          </div>
        </div>

      </div>
    </section>

  </main><!-- /main-content -->
</div><!-- /app-wrapper -->

<!-- ── History detail modal ───────────────────────────────────────────── -->
<div id="history-modal" class="modal-overlay">
  <div class="modal">
    <div class="modal-header">
      Post Details
      <button class="modal-close">✕</button>
    </div>
    <div class="modal-body" id="history-modal-body"></div>
  </div>
</div>

<!-- ── Toast container ────────────────────────────────────────────────── -->
<div id="toast-container" class="toast-container"></div>

<script src="assets/js/app.js"></script>
</body>
</html>

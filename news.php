<?php
$page_title = "Imo State News & Politics | Imolites in Diaspora Social Club USA";
$meta_description = "Live Imo State news, politics, government updates, Owerri, Orlu & Okigwe developments, and verified Nigerian news sources curated for Imolites worldwide.";
$active_page = 'news';
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';

$cache_file = __DIR__ . '/data/imo_news_cache.json';
$preloaded_news = [];
$news_updated_at = 0;
if (file_exists($cache_file)) {
    $raw_news = @file_get_contents($cache_file);
    $dec_news = $raw_news ? json_decode($raw_news, true) : null;
    if (is_array($dec_news) && !empty($dec_news['articles'])) {
        $preloaded_news = $dec_news['articles'];
        $news_updated_at = intval($dec_news['updated_at'] ?? 0);
    }
}

require __DIR__ . '/includes/header.php';
?>

<main style="background:#f7f5ed; min-height:85vh;">
  <section class="pagehead">
    <div class="wrap">
      <div class="eyebrow">Imo State · Homeland Watch</div>
      <h1 class="title">Imo State News &amp; Politics Desk</h1>
      <p class="lead">Your trusted diaspora source of truth — tracking live headlines, Imo State Government updates, House of Assembly proceedings, and stories across all 27 Local Government Areas.</p>
    </div>
  </section>

  <!-- Emerald Spotlight Summary -->
  <section class="section" style="padding-top:44px; padding-bottom:20px;">
    <div class="wrap">
      <div style="background:linear-gradient(135deg,#042115 0%,#072e1e 65%,#0d4630 100%); border:1.5px solid rgba(212,175,55,0.55); border-radius:16px; padding:24px 28px; color:#fff; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:18px; box-shadow:0 12px 30px rgba(3,36,23,0.16);">
        <div style="max-width:680px;">
          <div style="font-size:11.5px; font-weight:800; color:#e5c278; text-transform:uppercase; letter-spacing:0.12em; margin-bottom:6px;">🏛️ Live Imo State Feed · Sorted Newest First</div>
          <h2 style="font-family:'Playfair Display',serif; color:#fff; font-size:24px; margin:0 0 6px;">Politics, Governance &amp; Development Across Imo State</h2>
          <p style="color:#d4e3d8; font-size:14px; line-height:1.6; margin:0;">
            Filter breaking reports from Owerri, Orlu, and Okigwe zones, sort by topic or date, and verify directly against Nigeria's leading news desks.
          </p>
        </div>
        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
          <button type="button" id="news-refresh-btn" class="btn" onclick="fetchImoNews(true)" style="padding:10px 18px; font-size:13.5px;">
            🔄 Refresh Live News
          </button>
          <span id="news-status-text" style="font-size:12px; color:#dce8df;">Loading latest headlines...</span>
        </div>
      </div>
    </div>
  </section>

  <!-- Filters, Search & Sort Controls -->
  <section class="section" style="padding-top:16px; padding-bottom:50px;">
    <div class="wrap">
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px; margin-bottom:18px;">
        <div class="filterbar" style="margin-bottom:0;" role="group" aria-label="Filter Imo State news by category">
          <button type="button" class="filter active" data-news-cat="all" onclick="setNewsCategory('all', this)">📰 All Imo News</button>
          <button type="button" class="filter" data-news-cat="politics" onclick="setNewsCategory('politics', this)">🏛️ Politics &amp; Government</button>
          <button type="button" class="filter" data-news-cat="economy" onclick="setNewsCategory('economy', this)">🏗️ Economy &amp; Infrastructure</button>
          <button type="button" class="filter" data-news-cat="community" onclick="setNewsCategory('community', this)">🌍 27 LGAs &amp; Communities</button>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
          <input type="text" id="news-search-input" oninput="renderNewsGrid()" placeholder="🔍 Search Owerri, Orlu, Okigwe, politics..." style="padding:10px 14px; border-radius:24px; border:1px solid #c7d7c9; font-size:13.5px; min-width:240px; background:#fff;"/>
          <select id="news-sort-select" onchange="renderNewsGrid()" aria-label="Sort articles" style="padding:10px 14px; border-radius:24px; border:1px solid #c7d7c9; font-size:13.5px; background:#fff; color:#072e1e; font-weight:700;">
            <option value="newest">🕒 Latest First</option>
            <option value="politics_first">🏛️ Politics Priority</option>
            <option value="oldest">📅 Oldest First</option>
          </select>
        </div>
      </div>

      <div id="news-grid" class="news-grid">
        <div style="grid-column:1/-1; background:#fff; border:1px solid #e1e7e0; border-radius:12px; padding:40px; text-align:center; color:#556c60;">
          Loading the latest Imo State news &amp; political developments...
        </div>
      </div>

      <!-- Verified Source of Truth Direct Desk Links -->
      <div style="margin-top:48px; background:#ffffff; border:1.5px solid #dfe6df; border-top:4px solid var(--gold); border-radius:14px; padding:28px;">
        <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Direct Verification Desks</div>
        <h3 style="font-family:'Playfair Display',serif; color:#072e1e; font-size:24px; margin:0 0 8px;">Verified Nigerian &amp; Imo State News Portals</h3>
        <p style="font-size:14px; color:#536659; margin:0 0 18px;">Cross-check breaking political stories, official state announcements, and regional reporting directly with trusted Nigerian newsrooms.</p>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
          <a href="https://imostate.gov.ng/" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#faf7ee; border:1px solid rgba(212,175,55,0.45); text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">🏛️ Imo State Official Portal ↗</strong>
            <small style="color:#556c60;">Official Government House announcements &amp; state releases</small>
          </a>
          <a href="https://www.channelstv.com/?s=Imo+State" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">📺 Channels TV — Imo News ↗</strong>
            <small style="color:#556c60;">Broadcast video reports &amp; Nigerian political coverage</small>
          </a>
          <a href="https://punchng.com/?s=Imo+State" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">🗞️ Punch — Imo State ↗</strong>
            <small style="color:#556c60;">Breaking political &amp; House of Assembly updates</small>
          </a>
          <a href="https://www.vanguardngr.com/?s=Imo+State" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">📰 Vanguard — Imo Coverage ↗</strong>
            <small style="color:#556c60;">South-East regional politics, economy &amp; security</small>
          </a>
          <a href="https://www.premiumtimesng.com/?s=Imo+State" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">🔎 Premium Times — Imo Desk ↗</strong>
            <small style="color:#556c60;">Investigative journalism, budgets &amp; public accountability</small>
          </a>
          <a href="https://dailypost.ng/?s=Imo+State" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">⚡ Daily Post — Owerri &amp; LGAs ↗</strong>
            <small style="color:#556c60;">Rapid grassroots political &amp; community dispatches</small>
          </a>
        </div>
      </div>
    </div>
  </section>
</main>

<script>
let ALL_NEWS = <?= json_encode($preloaded_news, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
if (!Array.isArray(ALL_NEWS)) ALL_NEWS = [];
let activeNewsCat = 'all';

function escapeNewsHtml(str) {
  return String(str || '').replace(/[&<>"']/g, function(ch) {
    return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' })[ch];
  });
}

function classifyClientArticle(title, summary) {
  const hay = (String(title || '') + ' ' + String(summary || '')).toLowerCase();
  if (/(uzodimma|governor|assembly|election|inec|apc|pdp|labour|tribunal|senate|commissioner|government|lawmaker|speaker|politic|lga|policy|court)/.test(hay)) return 'politics';
  if (/(road|infrastructure|airport|power|electricity|gas|oil|orashi|investment|economy|budget|market|tech|hospital|university|futo|imsu|bridge)/.test(hay)) return 'economy';
  if (/(orlu|okigwe|owerri|mbaitoli|orodo|mbaise|ngor|ohaji|oguta|eze|traditional|community|festival|diaspora|security|police|youth|school)/.test(hay)) return 'community';
  return 'politics';
}

function stripTagsClient(html) {
  const txt = String(html || '').replace(/<[^>]*>/g, ' ').replace(/&nbsp;/gi, ' ').replace(/&amp;/gi, '&').replace(/&quot;/gi, '"').replace(/&#39;/gi, "'").replace(/\s+/g, ' ').trim();
  return txt.length > 220 ? (txt.slice(0, 217) + '...') : txt;
}

function setNewsCategory(cat, btn) {
  activeNewsCat = cat;
  document.querySelectorAll('[data-news-cat]').forEach(b => b.classList.toggle('active', b.dataset.newsCat === cat));
  renderNewsGrid();
}

function renderNewsGrid() {
  const grid = document.getElementById('news-grid');
  if (!grid) return;

  const q = (document.getElementById('news-search-input')?.value || '').trim().toLowerCase();
  const sortMode = document.getElementById('news-sort-select')?.value || 'newest';

  let list = ALL_NEWS.filter(a => {
    if (activeNewsCat !== 'all' && a.category !== activeNewsCat) return false;
    if (!q) return true;
    return (a.title || '').toLowerCase().includes(q) ||
           (a.summary || '').toLowerCase().includes(q) ||
           (a.source || '').toLowerCase().includes(q);
  });

  if (sortMode === 'oldest') {
    list = list.slice().sort((a, b) => (a.timestamp || 0) - (b.timestamp || 0));
  } else if (sortMode === 'politics_first') {
    list = list.slice().sort((a, b) => {
      const pa = a.category === 'politics' ? 1 : 0;
      const pb = b.category === 'politics' ? 1 : 0;
      if (pb !== pa) return pb - pa;
      return (b.timestamp || 0) - (a.timestamp || 0);
    });
  } else {
    list = list.slice().sort((a, b) => (b.timestamp || 0) - (a.timestamp || 0));
  }

  if (list.length === 0) {
    grid.innerHTML = `
      <div style="grid-column:1/-1; background:#fff; border:2px dashed #c8d4cc; border-radius:12px; padding:40px 20px; text-align:center; color:#556c60;">
        <span style="font-size:34px; display:block; margin-bottom:8px;">📰</span>
        <h4 style="font-family:'Playfair Display',serif; color:#072e1e; margin:0 0 6px; font-size:20px;">No Matching Articles Found</h4>
        <p style="margin:0 0 14px; font-size:13.5px;">Try clearing your search filter, clicking <strong>Refresh Live News</strong>, or visiting our verified Nigerian newsroom links below.</p>
      </div>`;
    return;
  }

  grid.innerHTML = '';
  const catNames = { politics: 'Politics & Government', economy: 'Economy & Infrastructure', community: '27 LGAs & Community' };

  list.forEach(a => {
    const card = document.createElement('article');
    card.className = 'news-card';
    const cat = a.category || 'politics';
    const catCls = cat === 'politics' ? 'politics' : (cat === 'economy' ? 'economy' : '');
    const catLabel = catNames[cat] || 'Imo State News';
    const href = /^https?:\/\//i.test(a.link || '') ? a.link : 'https://news.google.com/search?q=Imo+State+Nigeria';

    card.innerHTML = `
      <div>
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
          <span class="news-cat-pill ${catCls}">${escapeNewsHtml(catLabel)}</span>
          <small style="color:#6b786e; font-size:11.5px; font-weight:600;">${escapeNewsHtml(a.source || 'Imo Wire')}</small>
        </div>
        <h3 style="font-family:'Playfair Display',serif; color:#072e1e; font-size:18px; line-height:1.35; margin:0 0 10px;">
          <a href="${escapeNewsHtml(href)}" target="_blank" rel="noopener" style="color:inherit; text-decoration:none;">${escapeNewsHtml(a.title)}</a>
        </h3>
        <p style="font-size:13.5px; color:#4f6256; line-height:1.6; margin:0 0 14px;">${escapeNewsHtml(a.summary)}</p>
      </div>
      <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #eef2ee; padding-top:10px; font-size:12px;">
        <span style="color:#77897e;">🕒 ${escapeNewsHtml(a.pubDate || 'Recent')}</span>
        <a href="${escapeNewsHtml(href)}" target="_blank" rel="noopener" style="color:#072e1e; font-weight:800; text-decoration:underline;">Read Full Report ↗</a>
      </div>
    `;
    grid.appendChild(card);
  });
}

async function fetchRssViaClientFallback() {
  const feeds = [
    'https://news.google.com/rss/search?q=Imo+State+politics+OR+government+OR+Uzodimma&hl=en-NG&gl=NG&ceid=NG:en',
    'https://news.google.com/rss/search?q=%22Imo+State%22+OR+%22Owerri%22+Nigeria+news&hl=en-NG&gl=NG&ceid=NG:en'
  ];
  const collected = [];
  const seen = new Set();

  for (const rssUrl of feeds) {
    try {
      const apiRes = await fetch('https://api.rss2json.com/v1/api.json?rss_url=' + encodeURIComponent(rssUrl));
      if (apiRes.ok) {
        const j = await apiRes.json();
        if (j && j.status === 'ok' && Array.isArray(j.items)) {
          j.items.forEach(item => {
            let title = String(item.title || '').trim();
            let source = 'Imo State Desk';
            const split = title.lastIndexOf(' - ');
            if (split > 15) {
              source = title.slice(split + 3).trim();
              title = title.slice(0, split).trim();
            }
            const key = title.toLowerCase().replace(/[^a-z0-9]/g, '');
            if (!key || seen.has(key)) return;
            seen.add(key);
            const ts = item.pubDate ? Math.floor(new Date(item.pubDate).getTime() / 1000) : Math.floor(Date.now() / 1000);
            const rawSum = stripTagsClient(item.description || item.content || '');
            collected.push({
              title,
              link: item.link,
              source,
              category: classifyClientArticle(title, rawSum),
              summary: (!rawSum || rawSum.toLowerCase().startsWith(title.toLowerCase())) ? `Coverage from ${source} on Imo State news and governance.` : rawSum,
              pubDate: item.pubDate ? new Date(item.pubDate).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : 'Recent',
              timestamp: ts
            });
          });
        }
      }
    } catch (e) {}
  }
  return collected;
}

async function fetchImoNews(forceRefresh = false) {
  const btn = document.getElementById('news-refresh-btn');
  const st  = document.getElementById('news-status-text');
  if (btn) { btn.disabled = true; btn.textContent = '⏳ Updating Feed...'; }

  let fetched = [];
  const isStatic = window.location.protocol === 'file:' || window.location.hostname.includes('github.io') || /\.html?$/i.test(window.location.pathname);

  if (!isStatic) {
    try {
      const res = await fetch('news-api.php' + (forceRefresh ? '?refresh=1' : ''));
      if (res.ok && (res.headers.get('content-type') || '').includes('application/json')) {
        const data = await res.json();
        if (data && data.success && Array.isArray(data.articles)) {
          fetched = data.articles;
        }
      }
    } catch (e) {}
  }

  if (fetched.length === 0) {
    fetched = await fetchRssViaClientFallback();
  }

  if (fetched.length > 0) {
    ALL_NEWS = fetched;
    try { localStorage.setItem('imolites_imo_news_cache_v1', JSON.stringify({ updatedAt: Date.now(), articles: ALL_NEWS })); } catch(e) {}
    if (st) st.textContent = `Updated · ${ALL_NEWS.length} verified Imo headlines loaded`;
  } else {
    try {
      const saved = JSON.parse(localStorage.getItem('imolites_imo_news_cache_v1') || 'null');
      if (saved && Array.isArray(saved.articles) && saved.articles.length > 0 && ALL_NEWS.length === 0) {
        ALL_NEWS = saved.articles;
      }
    } catch(e) {}
    if (st) st.textContent = ALL_NEWS.length > 0 ? `Showing ${ALL_NEWS.length} cached stories` : 'Live RSS blocked by network — use Direct Verification Desks below';
  }

  if (btn) { btn.disabled = false; btn.textContent = '🔄 Refresh Live News'; }
  renderNewsGrid();
}

document.addEventListener('DOMContentLoaded', () => {
  if (ALL_NEWS.length > 0) renderNewsGrid();
  fetchImoNews(false);
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

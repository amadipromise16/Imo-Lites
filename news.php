<?php
$page_title = "Imo State News & Politics | Imolites in Diaspora Social Club USA";
$meta_description = "Visual Imo State news and politics link-preview stream — pictures, video reports, Owerri, Orlu & Okigwe stories from The Sun Nigeria, Channels TV, Vanguard, Punch & Daily Post.";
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
      <div class="eyebrow">Imo State · Visual Homeland Watch</div>
      <h1 class="title">Imo State News &amp; Politics Desk</h1>
      <p class="lead">Live visual stories, newspaper cover previews, and broadcast video reports from Imo State — click any picture or story card to read or watch the full report at the source.</p>
    </div>
  </section>

  <!-- Emerald Spotlight Summary -->
  <section class="section" style="padding-top:44px; padding-bottom:20px;">
    <div class="wrap">
      <div style="background:linear-gradient(135deg,#042115 0%,#072e1e 65%,#0d4630 100%); border:1.5px solid rgba(212,175,55,0.55); border-radius:16px; padding:24px 28px; color:#fff; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:18px; box-shadow:0 12px 30px rgba(3,36,23,0.16);">
        <div style="max-width:680px;">
          <div style="font-size:11.5px; font-weight:800; color:#e5c278; text-transform:uppercase; letter-spacing:0.12em; margin-bottom:6px;">🏛️ Live Imo State Feed · Photos, Videos &amp; Newspaper Previews</div>
          <h2 style="font-family:'Playfair Display',serif; color:#fff; font-size:24px; margin:0 0 6px;">See What Is Happening Across Imo State</h2>
          <p style="color:#d4e3d8; font-size:14px; line-height:1.6; margin:0;">
            Every card previews the article picture or TV video report from trusted outlets like <em>The Sun Nigeria</em>, <em>Channels TV</em>, <em>Punch</em>, <em>Vanguard</em>, and <em>Daily Post</em> — tap to go straight to the full story.
          </p>
        </div>
        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
          <button type="button" id="news-refresh-btn" class="btn" onclick="fetchImoNews(true)" style="padding:10px 18px; font-size:13.5px;">
            🔄 Refresh Live News
          </button>
          <span id="news-status-text" style="font-size:12px; color:#dce8df;">Loading latest headlines &amp; previews...</span>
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
          <button type="button" class="filter" data-news-cat="video" onclick="setNewsCategory('video', this)">🎬 Videos &amp; TV Reports</button>
          <button type="button" class="filter" data-news-cat="economy" onclick="setNewsCategory('economy', this)">🏗️ Infrastructure &amp; Economy</button>
          <button type="button" class="filter" data-news-cat="community" onclick="setNewsCategory('community', this)">🌍 27 LGAs &amp; Communities</button>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
          <input type="text" id="news-search-input" oninput="renderNewsGrid()" placeholder="🔍 Search Owerri, Orlu, Okigwe, Uzodimma..." style="padding:10px 14px; border-radius:24px; border:1px solid #c7d7c9; font-size:13.5px; min-width:240px; background:#fff;"/>
          <select id="news-sort-select" onchange="renderNewsGrid()" aria-label="Sort articles" style="padding:10px 14px; border-radius:24px; border:1px solid #c7d7c9; font-size:13.5px; background:#fff; color:#072e1e; font-weight:700;">
            <option value="newest">🕒 Latest First</option>
            <option value="politics_first">🏛️ Politics Priority</option>
            <option value="oldest">📅 Oldest First</option>
          </select>
        </div>
      </div>

      <div id="news-grid" class="news-grid">
        <div style="grid-column:1/-1; background:#fff; border:1px solid #e1e7e0; border-radius:14px; padding:40px; text-align:center; color:#556c60;">
          Loading the latest Imo State news, photos &amp; political developments...
        </div>
      </div>

      <!-- Verified Source of Truth Direct Desk Links -->
      <div style="margin-top:48px; background:#ffffff; border:1.5px solid #dfe6df; border-top:4px solid var(--gold); border-radius:14px; padding:28px;">
        <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Direct Verification Desks</div>
        <h3 style="font-family:'Playfair Display',serif; color:#072e1e; font-size:24px; margin:0 0 8px;">Verified Nigerian &amp; Imo State News Portals</h3>
        <p style="font-size:14px; color:#536659; margin:0 0 18px;">Jump straight to Imo State coverage pages at Nigeria's top newspapers and television broadcasters.</p>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
          <a href="https://thesun.ng/tag/imo-state/" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#faf7ee; border:1px solid rgba(212,175,55,0.45); text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">☀️ The Sun Nigeria — Imo ↗</strong>
            <small style="color:#556c60;">Sun Magazine &amp; Daily Sun Imo politics &amp; state features</small>
          </a>
          <a href="https://www.channelstv.com/tag/imo-state/" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">📺 Channels TV — Imo News ↗</strong>
            <small style="color:#556c60;">Broadcast TV video reports &amp; political debates</small>
          </a>
          <a href="https://imostate.gov.ng/" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">🏛️ Imo State Official Portal ↗</strong>
            <small style="color:#556c60;">Government House Owerri releases &amp; policy updates</small>
          </a>
          <a href="https://punchng.com/?s=Imo+State" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">🗞️ Punch — Imo State ↗</strong>
            <small style="color:#556c60;">Breaking governance &amp; House of Assembly coverage</small>
          </a>
          <a href="https://www.vanguardngr.com/tag/imo-state/" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
            <strong style="display:block; font-size:14.5px;">📰 Vanguard — Imo Coverage ↗</strong>
            <small style="color:#556c60;">South-East politics, economy &amp; infrastructure</small>
          </a>
          <a href="https://dailypost.ng/tag/imo-state/" target="_blank" rel="noopener" style="display:block; padding:14px; border-radius:10px; background:#f7faf7; border:1px solid #d5e2d8; text-decoration:none; color:#072e1e;">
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
const OG_TRIED = new Set();

function escapeNewsHtml(str) {
  return String(str || '').replace(/[&<>"']/g, function(ch) {
    return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' })[ch];
  });
}

function safeHttpUrl(u) {
  const s = String(u || '').trim();
  return /^https?:\/\//i.test(s) ? s : '';
}

function classifyClientArticle(title, summary) {
  const hay = (String(title || '') + ' ' + String(summary || '')).toLowerCase();
  if (/(uzodimma|governor|assembly|election|inec|apc|pdp|labour|tribunal|senate|commissioner|government|lawmaker|speaker|politic|lga|policy|court)/.test(hay)) return 'politics';
  if (/(road|infrastructure|airport|power|electricity|gas|oil|orashi|investment|economy|budget|market|tech|hospital|university|futo|imsu|bridge|flyover|skillup)/.test(hay)) return 'economy';
  if (/(orlu|okigwe|owerri|mbaitoli|orodo|mbaise|ngor|ohaji|oguta|eze|traditional|community|festival|diaspora|security|police|youth|school)/.test(hay)) return 'community';
  return 'politics';
}

function isImoClientRelevant(title, summary, isImoFeed) {
  if (isImoFeed) return true;
  const hay = (String(title || '') + ' ' + String(summary || '')).toLowerCase();
  return /(imo state|owerri|orlu|okigwe|uzodimma|mbaitoli|orodo|mbaise|ngor okpala|ohaji|oguta|ideato|nkwerre|ehime|ihitte|obowo|futo|imsu|imolites)/.test(hay);
}

function detectClientDomain(url, sourceName) {
  try {
    const h = new URL(url).hostname.replace(/^www\./i, '').toLowerCase();
    if (h && !h.includes('news.google.')) return h;
  } catch (e) {}
  const s = String(sourceName || '').toLowerCase();
  const map = { sun: 'thesun.ng', channels: 'channelstv.com', punch: 'punchng.com', vanguard: 'vanguardngr.com', 'daily post': 'dailypost.ng', dailypost: 'dailypost.ng', 'premium times': 'premiumtimesng.com', tvc: 'tvcnews.tv', nation: 'thenationonlineng.net', guardian: 'guardian.ng', thisday: 'thisdaylive.com', leadership: 'leadership.ng', arise: 'arise.tv', youtube: 'youtube.com' };
  for (const k of Object.keys(map)) {
    if (s.includes(k)) return map[k];
  }
  return '';
}

function stripTagsClient(html) {
  const txt = String(html || '').replace(/<[^>]*>/g, ' ').replace(/&nbsp;/gi, ' ').replace(/&amp;/gi, '&').replace(/&quot;/gi, '"').replace(/&#39;/gi, "'").replace(/The post .* appeared first on .*$/i, '').replace(/\s+/g, ' ').trim();
  return txt.length > 190 ? (txt.slice(0, 187) + '...') : txt;
}

function handleNewsImgError(imgEl) {
  const mediaWrap = imgEl.closest('.news-card-media');
  if (!mediaWrap) return;
  const pub = mediaWrap.getAttribute('data-source') || 'Imo State Desk';
  const dom = mediaWrap.getAttribute('data-domain') || '';
  const icon = dom ? `https://www.google.com/s2/favicons?domain=${encodeURIComponent(dom)}&sz=128` : 'assets/crest-logo.png';
  imgEl.style.display = 'none';
  const fb = document.createElement('div');
  fb.className = 'news-media-fallback';
  fb.innerHTML = `<img src="${escapeNewsHtml(icon)}" alt="" onerror="this.src='assets/crest-logo.png'"/><div class="news-fallback-pub">${escapeNewsHtml(pub)}</div>${dom ? `<div class="news-fallback-domain">🔗 ${escapeNewsHtml(dom)}</div>` : ''}`;
  mediaWrap.insertBefore(fb, mediaWrap.firstChild);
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
    if (activeNewsCat === 'video') {
      if (a.media_type !== 'video') return false;
    } else if (activeNewsCat !== 'all' && a.category !== activeNewsCat) {
      return false;
    }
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
        <p style="margin:0 0 14px; font-size:13.5px;">Try switching filter tabs, clearing search, clicking <strong>Refresh Live News</strong>, or visiting our verified portals below.</p>
      </div>`;
    return;
  }

  grid.innerHTML = '';
  const catNames = { politics: 'Politics & Gov', economy: 'Economy & Roads', community: '27 LGAs' };

  list.forEach((a, idx) => {
    const card = document.createElement('article');
    card.className = 'news-card';
    const cat = a.category || 'politics';
    const isVideo = a.media_type === 'video';
    const catCls = isVideo ? 'video' : (cat === 'politics' ? 'politics' : (cat === 'economy' ? 'economy' : ''));
    const catLabel = isVideo ? '🎬 Video Report' : (catNames[cat] || 'Imo News');
    const href = safeHttpUrl(a.link) || 'https://news.google.com/search?q=Imo+State+Nigeria';
    const domain = a.domain || detectClientDomain(href, a.source);
    const favicon = domain ? `https://www.google.com/s2/favicons?domain=${encodeURIComponent(domain)}&sz=64` : 'assets/crest-logo.png';
    const thumb = safeHttpUrl(a.image);

    const mediaInner = thumb
      ? `<img src="${escapeNewsHtml(thumb)}" alt="${escapeNewsHtml(a.title)}" class="news-media-img" loading="lazy" onerror="handleNewsImgError(this)"/><div class="news-media-gradient"></div>`
      : `<div class="news-media-fallback"><img src="${escapeNewsHtml(domain ? `https://www.google.com/s2/favicons?domain=${encodeURIComponent(domain)}&sz=128` : 'assets/crest-logo.png')}" alt="" onerror="this.src='assets/crest-logo.png'"/><div class="news-fallback-pub">${escapeNewsHtml(a.source || 'Imo State Desk')}</div>${domain ? `<div class="news-fallback-domain">🔗 ${escapeNewsHtml(domain)}</div>` : ''}</div>`;

    const videoOverlay = isVideo
      ? `<span class="news-play-circle" aria-hidden="true">▶</span><span class="news-video-badge">▶ VIDEO REPORT</span>`
      : '';

    card.innerHTML = `
      <div>
        <a href="${escapeNewsHtml(href)}" target="_blank" rel="noopener" class="news-card-media" data-source="${escapeNewsHtml(a.source || 'Imo News')}" data-domain="${escapeNewsHtml(domain)}" data-idx="${idx}">
          ${mediaInner}
          <div class="news-top-tags">
            <span class="news-cat-pill ${catCls}">${escapeNewsHtml(catLabel)}</span>
            <span class="news-source-chip"><img src="${escapeNewsHtml(favicon)}" alt="" onerror="this.style.display='none'"/>${escapeNewsHtml(a.source || 'Imo Wire')}</span>
          </div>
          ${videoOverlay}
        </a>
        <div class="news-card-body">
          <h3 style="font-family:'Playfair Display',serif; color:#072e1e; font-size:17.5px; line-height:1.35; margin:0 0 8px;">
            <a href="${escapeNewsHtml(href)}" target="_blank" rel="noopener" style="color:inherit; text-decoration:none;">${escapeNewsHtml(a.title)}</a>
          </h3>
          <p style="font-size:13.5px; color:#4f6256; line-height:1.58; margin:0;">${escapeNewsHtml(a.summary)}</p>
        </div>
      </div>
      <div class="news-card-foot">
        <span style="color:#6d7f74;">🕒 ${escapeNewsHtml(a.pubDate || 'Recent')}</span>
        <a href="${escapeNewsHtml(href)}" target="_blank" rel="noopener" style="color:#072e1e; font-weight:800; text-decoration:underline;">${isVideo ? 'Watch Report ↗' : 'Read Story ↗'}</a>
      </div>
    `;
    grid.appendChild(card);
  });

  enrichMissingThumbnails(list);
}

async function enrichMissingThumbnails(list) {
  const candidates = list.filter(a => !safeHttpUrl(a.image) && a.link && !a.link.includes('news.google.') && !OG_TRIED.has(a.link)).slice(0, 8);
  if (!candidates.length) return;

  for (const art of candidates) {
    OG_TRIED.add(art.link);
    try {
      const mlRes = await fetch('https://api.microlink.io?url=' + encodeURIComponent(art.link));
      if (!mlRes.ok) continue;
      const mlJson = await mlRes.json();
      const foundImg = mlJson?.data?.image?.url;
      if (safeHttpUrl(foundImg)) {
        art.image = foundImg;
        renderNewsGrid();
      }
    } catch (e) {}
  }
}

async function fetchRssViaClientFallback() {
  const feeds = [
    { url: 'https://thesun.ng/tag/imo-state/feed/', imo: true, source: 'The Sun Nigeria' },
    { url: 'https://dailypost.ng/tag/imo-state/feed/', imo: true, source: 'Daily Post Nigeria' },
    { url: 'https://www.vanguardngr.com/tag/imo-state/feed/', imo: true, source: 'Vanguard News' },
    { url: 'https://www.channelstv.com/tag/imo-state/feed/', imo: true, source: 'Channels TV' },
    { url: 'https://news.google.com/rss/search?q=Imo+State+politics+OR+government+OR+Uzodimma&hl=en-NG&gl=NG&ceid=NG:en', imo: true, source: '' },
    { url: 'https://news.google.com/rss/search?q=%22Imo+State%22+OR+%22Owerri%22+Nigeria+news&hl=en-NG&gl=NG&ceid=NG:en', imo: true, source: '' }
  ];
  const collected = [];
  const seen = new Set();

  await Promise.all(feeds.map(async (f) => {
    try {
      const apiRes = await fetch('https://api.rss2json.com/v1/api.json?rss_url=' + encodeURIComponent(f.url));
      if (!apiRes.ok) return;
      const j = await apiRes.json();
      if (!j || j.status !== 'ok' || !Array.isArray(j.items)) return;

      j.items.forEach(item => {
        let title = String(item.title || '').trim();
        let source = f.source || 'Imo State Desk';
        const split = title.lastIndexOf(' - ');
        if (!f.source && split > 12) {
          source = title.slice(split + 3).trim();
          title = title.slice(0, split).trim();
        }
        const rawHtml = (item.content || '') + ' ' + (item.description || '');
        const rawSum = stripTagsClient(rawHtml);
        if (!isImoClientRelevant(title, rawSum, f.imo)) return;

        const key = title.toLowerCase().replace(/[^a-z0-9]/g, '');
        if (!key || seen.has(key)) return;
        seen.add(key);

        let img = safeHttpUrl(item.thumbnail) || (item.enclosure && safeHttpUrl(item.enclosure.link)) || '';
        if (!img) {
          const im = rawHtml.match(/<img[^>]+src=["']([^"']+)["']/i);
          if (im && safeHttpUrl(im[1])) img = im[1];
        }
        const ytm = (String(item.link || '') + ' ' + rawHtml).match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
        if (!img && ytm) img = `https://img.youtube.com/vi/${ytm[1]}/hqdefault.jpg`;

        const isVid = Boolean(ytm) || /channelstv|tvcnews|tvc news|arise|youtube|\bwatch\b|\bvideo\b/i.test(source + ' ' + item.link + ' ' + title);
        const ts = item.pubDate ? Math.floor(new Date(item.pubDate).getTime() / 1000) : Math.floor(Date.now() / 1000);
        collected.push({
          title,
          link: item.link,
          source,
          domain: detectClientDomain(item.link, source),
          image: img,
          media_type: isVid ? 'video' : 'article',
          category: classifyClientArticle(title, rawSum),
          summary: (!rawSum || rawSum.toLowerCase().startsWith(title.toLowerCase())) ? `Coverage from ${source} on Imo State developments.` : rawSum,
          pubDate: item.pubDate ? new Date(item.pubDate).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : 'Recent',
          timestamp: ts
        });
      });
    } catch (e) {}
  }));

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
    try { localStorage.setItem('imolites_imo_news_cache_v2', JSON.stringify({ updatedAt: Date.now(), articles: ALL_NEWS })); } catch(e) {}
    if (st) st.textContent = `Live Feed · ${ALL_NEWS.length} Imo headlines & visual previews`;
  } else {
    try {
      const saved = JSON.parse(localStorage.getItem('imolites_imo_news_cache_v2') || 'null');
      if (saved && Array.isArray(saved.articles) && saved.articles.length > 0 && ALL_NEWS.length === 0) {
        ALL_NEWS = saved.articles;
      }
    } catch(e) {}
    if (st) st.textContent = ALL_NEWS.length > 0 ? `Showing ${ALL_NEWS.length} cached stories` : 'Network RSS blocked — use Verified Portals below';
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

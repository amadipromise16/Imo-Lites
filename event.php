<?php
$page_title = "2026 Induction Celebration | Imolites in Diaspora Social Club USA";
$meta_description = "Join Imolites in Diaspora Social Club USA for our historic Induction & End-of-Year Celebration on Saturday, November 14, 2026 at C & C Ballroom in Garland, TX. Access official brochures, invitations, and event gallery.";
$active_page = 'event';
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';

require_once __DIR__ . '/data/gallery_data.php';
$all_items = get_gallery_items();
$induction_items = array_values(array_filter($all_items, function($item) {
    return isset($item['category']) && ($item['category'] === 'induction' || $item['category'] === 'events');
}));

require __DIR__ . '/includes/header.php';
?>

<main>
  <section class="pagehead">
    <div class="wrap">
      <div class="eyebrow">Official Celebration Archive · November 2026</div>
      <h1 class="title">2026 Induction &amp; End-of-Year Celebration</h1>
      <p class="lead">Celebrating our new inductees, our vibrant Igbo heritage, and the progress of Imolites in Diaspora Social Club USA.</p>
    </div>
  </section>

  <!-- 1. FORMAL GALA INVITATION & DETAILS -->
  <section class="section event" style="border:none">
    <div class="wrap event-flex">
      <div>
        <img alt="Official Imolites 2026 induction and year-end gala invitation" class="poster" loading="lazy" src="assets/gala-poster.webp"/>
      </div>
      <div>
        <div class="eyebrow" style="color:var(--gold-light)">Formal Gala Invitation</div>
        <h2 class="title" style="color:#ffffff">Celebrate Our Progress &amp; Hospitality</h2>
        <p class="intro">An evening of cultural pageantry, induction ceremonies, fellowship, and celebration with Imolites and friends from across the diaspora.</p>

        <div class="detail">
          <b>DATE</b>
          <span>Saturday, November 14, 2026</span>
        </div>
        <div class="detail">
          <b>TIME</b>
          <span>9:00 PM Central Time</span>
        </div>
        <div class="detail">
          <b>VENUE</b>
          <span>C &amp; C Ballroom<br/>3338 Broadway Blvd, #304<br/>Garland, TX 75043</span>
        </div>
        <div class="detail">
          <b>THEME</b>
          <span>Unity · Culture · Heritage · Progress</span>
        </div>

        <div class="actions" style="justify-content:flex-start">
          <a class="btn" href="https://www.google.com/maps/search/?api=1&amp;query=C%26C+Ballroom+3338+Broadway+Blvd+Garland+TX+75043" rel="noopener" target="_blank">Get Directions ↗</a>
          <a class="btn btn-outline" href="gallery<?= $ext ?>?category=induction">View Induction Album ↗</a>
        </div>
        <p class="event-note">Official invitation issued by the Executive Committee of Imolites in Diaspora Social Club USA.</p>
      </div>
    </div>
  </section>

  <!-- 2. OFFICIAL E-BROCHURE & MEDIA HUB -->
  <section class="section" style="background:#ffffff; border-top:1px solid rgba(7,46,30,0.08); border-bottom:1px solid rgba(7,46,30,0.08);">
    <div class="wrap">
      <div style="text-align:center; max-width:760px; margin:0 auto 36px;">
        <div class="eyebrow" style="color:var(--gold)">Digital Commemorative Publications</div>
        <h2 style="font-family:'Playfair Display',serif; color:var(--green); font-size:32px; margin:6px 0 12px;">Official 2026 Induction E-Brochures</h2>
        <p style="color:#556c60; font-size:15px; margin:0;">
          Access the complete commemorative publications for our 2026 celebration in both full-motion landscape video edition and high-resolution portrait layout.
        </p>
      </div>

      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:28px;">
        <!-- Landscape Video Brochure -->
        <div style="background:#fcfaf5; border:2px solid var(--gold); border-radius:14px; overflow:hidden; box-shadow:0 8px 24px rgba(3,36,23,0.08); display:flex; flex-direction:column;">
          <div style="position:relative; background:#000; height:240px; display:flex; align-items:center; justify-content:center;">
            <img src="assets/induction-video-poster.jpg" alt="Landscape Video Edition" style="width:100%; height:100%; object-fit:cover;"/>
            <span style="position:absolute; top:12px; right:12px; background:var(--gold); color:#032417; font-size:11px; font-weight:800; padding:4px 10px; border-radius:12px;">FULL HD (624 MB)</span>
          </div>
          <div style="padding:24px; display:flex; flex-direction:column; flex-grow:1;">
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); font-size:20px; margin:0 0 8px;">Landscape Video Edition (624 MB)</h3>
            <p style="font-size:13.5px; color:#556c60; margin:0 0 16px; flex-grow:1;">
              Complete commemorative video brochure showcasing our inductees, leadership addresses, and diaspora achievements in full 1080p motion.
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:10px;">
              <a href="https://youtu.be/hvrJDQLKgBE?is=4Zr8S_kOlLJ7ViS8" target="_blank" rel="noopener" class="btn" style="background:#cc0000; color:#fff; border:none; padding:9px 16px; font-size:13px; font-weight:700;">
                📺 Watch on YouTube ↗
              </a>
              <a href="https://drive.usercontent.google.com/download?id=17YikZRwCrO4P5-VeyM81MltQjFPUPqc2&export=download&confirm=t" target="_blank" rel="noopener" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:9px 16px; font-size:13px; font-weight:700;">
                📥 Download Full Video (624 MB)
              </a>
            </div>
          </div>
        </div>

        <!-- Portrait Mobile Edition -->
        <div style="background:#fcfaf5; border:1px solid rgba(7,46,30,0.15); border-radius:14px; overflow:hidden; box-shadow:0 8px 24px rgba(3,36,23,0.06); display:flex; flex-direction:column;">
          <div style="position:relative; background:#f4efe4; height:240px; display:flex; align-items:center; justify-content:center;">
            <img src="assets/digital-brochure.webp" alt="Portrait Mobile Edition" style="width:100%; height:100%; object-fit:cover;"/>
            <span style="position:absolute; top:12px; right:12px; background:var(--green); color:#ffffff; font-size:11px; font-weight:800; padding:4px 10px; border-radius:12px;">PRINT / MOBILE</span>
          </div>
          <div style="padding:24px; display:flex; flex-direction:column; flex-grow:1;">
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); font-size:20px; margin:0 0 8px;">Portrait Digital Edition</h3>
            <p style="font-size:13.5px; color:#556c60; margin:0 0 16px; flex-grow:1;">
              High-resolution portrait layout crafted for mobile devices, tablets, and printable memorabilia.
            </p>
            <div>
              <a href="assets/digital-brochure.webp" download="Imolites_2026_Induction_Brochure_Portrait.webp" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:9px 16px; font-size:13px; font-weight:700;">
                📥 Download Portrait Brochure
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. 2026 INDUCTION EVENT GALLERY -->
  <section class="section">
    <div class="wrap">
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:28px;">
        <div>
          <div class="eyebrow" style="color:var(--gold)">Event Photo Archive</div>
          <h2 style="font-family:'Playfair Display',serif; color:var(--green); font-size:32px; margin:4px 0 0;">2026 Induction &amp; Gala Gallery</h2>
        </div>
        <div>
          <a href="gallery<?= $ext ?>?category=induction" class="btn btn-outline" style="font-size:13px; padding:8px 16px;">
            View Full Induction Album ↗
          </a>
        </div>
      </div>

      <!-- Admin Upload Notice Banner -->
      <div style="background:#eaf4ee; border:1px solid #b7dfc3; border-radius:12px; padding:18px 22px; margin-bottom:28px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px;">
        <div style="display:flex; align-items:center; gap:14px;">
          <span style="font-size:28px;">📸</span>
          <div>
            <strong style="color:#1b5e20; font-size:15px; display:block;">Have photos or videos from the 2026 Induction?</strong>
            <span style="font-size:13px; color:#2e7d32;">Authorized club admins can upload photos directly into this section anytime through our Admin Portal by selecting <strong>'🎖️ 2026 Induction'</strong>.</span>
          </div>
        </div>
        <div>
          <a href="admin<?= $ext ?>" class="btn" style="background:#1b5e20; color:#fff; border:none; padding:8px 16px; font-size:13px; font-weight:700;">
            🔒 Admin Upload Portal ↗
          </a>
        </div>
      </div>

      <!-- Induction Gallery Grid -->
      <div class="gallery-grid">
        <?php foreach ($induction_items as $item): ?>
          <article class="gallery-card">
            <div class="gallery-card-img-wrap">
              <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['alt'] ?? $item['title']) ?>" loading="lazy"/>
            </div>
            <div class="gallery-card-content">
              <h3 class="gallery-card-title"><?= htmlspecialchars($item['title']) ?></h3>
              <p class="gallery-card-subtitle"><?= htmlspecialchars($item['subtitle'] ?? '') ?></p>
              <?php if (!empty($item['video'])): ?>
                <div style="margin-top:10px;">
                  <a href="<?= htmlspecialchars($item['youtube_url'] ?? $item['video']) ?>" target="_blank" rel="noopener" class="btn" style="padding:6px 12px; font-size:12px; background:var(--green); color:#fff;">
                    Watch Video ↗
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
$page_title = "Our Club | Imolites in Diaspora Social Club USA";
$meta_description = "Imolites in Diaspora Social Club USA — One Heritage. One People. One Vision. Rooted in the 27 Local Government Areas of Imo State and united in the diaspora.";
$active_page = 'about';
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';

require __DIR__ . '/includes/header.php';
?>

<main>
  <section class="pagehead">
    <div class="wrap">
      <div class="eyebrow">Who We Are · Our Club</div>
      <h1 class="title">One Heritage. One People. One Vision.</h1>
      <p class="lead">Rooted in Imo State. United in the Diaspora. A distinguished nonprofit organization built on heritage, unity, fellowship, accountability, service, and collective progress.</p>
    </div>
  </section>

  <!-- Emerald & Gold Organizational Identity Showcase -->
  <section class="section" style="padding-bottom:36px;">
    <div class="wrap">
      <div class="hero-narrative-card">
        <div class="hn-eyebrow">IMOLITES IN DIASPORA SOCIAL CLUB USA</div>
        <h2>One Heritage. One People. One Vision.</h2>
        <p class="hn-sub">Rooted in Imo State. United in the Diaspora.</p>
        <div class="hn-stats-row">
          <div>
            <div class="hn-stat-num">27</div>
            <div class="hn-stat-label">Local Government<br/>Areas</div>
          </div>
          <div>
            <div class="hn-stat-num">1</div>
            <div class="hn-stat-label">Shared<br/>Heritage</div>
          </div>
          <div>
            <div class="hn-stat-num">1</div>
            <div class="hn-stat-label">United<br/>People</div>
          </div>
        </div>
      </div>

      <!-- Opening Introduction -->
      <div style="background:#ffffff; border:1px solid #e1e7e0; border-left:5px solid var(--gold); border-radius:14px; padding:32px 30px; box-shadow:0 10px 28px rgba(6,46,30,0.06); margin-bottom:34px;">
        <div class="eyebrow" style="margin-bottom:6px;">Distinguished Diaspora Organization</div>
        <h2 style="font-family:'Playfair Display',serif; color:#072e1e; font-size:28px; margin:0 0 14px;">We Are More Than a Social Club</h2>
        <p class="intro" style="margin:0 0 14px;">
          Imolites in Diaspora Social Club USA is a distinguished nonprofit social and cultural organization dedicated to bringing together sons and daughters of Imo State, Nigeria, residing in the United States of America.
        </p>
        <p class="intro" style="margin:0 0 14px;">
          Rooted in the rich heritage of our 27 Local Government Areas, we are united by a common ancestry, shared values and a collective commitment to the advancement of our members, families and communities, both at home and abroad.
        </p>
        <p class="intro" style="margin:0;">
          We are a family of professionals, entrepreneurs, community leaders, business owners and individuals from diverse walks of life who recognize that our collective strength far exceeds our individual capabilities.
        </p>
      </div>

      <!-- Visual Thematic Cards Grid -->
      <div class="narrative-grid">
        <article class="narrative-card">
          <h3>🤝 A Community Built on Fellowship</h3>
          <p>At Imolites, membership represents belonging, responsibility and mutual support. We celebrate one another's achievements, stand together during life's challenges and cultivate meaningful relationships that extend beyond our monthly gatherings.</p>
          <p>Through fellowship, cultural celebrations, community outreach and professional networking, we create an environment where members and their families can thrive socially, professionally and economically.</p>
        </article>

        <article class="narrative-card gold-top">
          <h3>🥁 Preserving Our Heritage</h3>
          <p>Living abroad should never mean losing our identity. We are committed to preserving the language, traditions, customs and cultural values that define us as Imolites.</p>
          <p>We recognize our responsibility to educate our children about their ancestral roots, instill pride in their heritage and ensure that future generations remain connected to Imo State, regardless of where life takes them.</p>
        </article>

        <article class="narrative-card gold-top">
          <h3>⚖️ Leadership, Integrity &amp; Accountability</h3>
          <p>Guided by our constitution, established leadership structure and collective responsibilities, Imolites in Diaspora Social Club USA embraces transparency, discipline, mutual respect and responsible governance.</p>
          <p>We believe that a strong organization is built through active participation, personal accountability and a shared commitment to the greater good.</p>
        </article>

        <article class="narrative-card">
          <h3>🌍 Connecting the Diaspora to Our Homeland</h3>
          <p>Our commitment extends beyond the borders of the United States. Through community engagement, charitable outreach and meaningful partnerships, we seek to positively impact lives in Imo State and the communities in which we reside.</p>
          <p>We carry our heritage with dignity, represent our people with honor and pursue progress with purpose. We are 27 Local Government Areas. One shared heritage. One united people.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- Call & Response + Actions -->
  <section class="section white" style="padding-top:54px;">
    <div class="wrap two">
      <div>
        <div class="eyebrow">We Are Imolites!</div>
        <h2 class="title">Our Roots. Our Responsibility. Our Legacy.</h2>
        <p class="intro">Discover the Seven Pillars guiding our mission, connect with verified Imolites professionals in our Back Office, or explore humanitarian outreach in Imo State.</p>
        <div class="actions" style="justify-content:flex-start;">
          <a class="btn" href="values<?= $ext ?>">Explore Seven Pillars &amp; Purpose →</a>
          <a class="btn btn-outline" style="color:#072e1e; border-color:#072e1e;" href="members<?= $ext ?>">Members Back Office</a>
        </div>
      </div>

      <div class="dark-card">
        <div class="eyebrow">Our Call &amp; Response</div>
        <h2 style="font-family:'Playfair Display',serif;font-size:36px;line-height:1.35;margin:16px 0;color:#ffffff">Imolites! <span style="color:#e5c278">Progress!</span><br/>Imolites! <span style="color:#e5c278">Progress!</span><br/>Progress! <span style="color:#e5c278">Imolites!</span></h2>
        <p style="margin:0;">We Are Imolites! Progress &amp; Hospitality.</p>
      </div>
    </div>
  </section>

  <!-- 3-Pillar Gold Strip -->
  <div class="strip">
    <div>27 Local Government Areas</div>
    <div>1 Shared Heritage</div>
    <div>1 United People</div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

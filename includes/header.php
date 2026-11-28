<?php
if (!isset($page_title)) {
    $page_title = "Imolites in Diaspora Social Club USA | Progress &amp; Hospitality";
}
if (!isset($meta_description)) {
    $meta_description = "Imolites in Diaspora Social Club USA — progress and hospitality, Imo heritage, community and our November 14, 2026 induction and end-of-year celebration.";
}
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';
if (!isset($active_page)) {
    $active_page = 'home';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width,initial-scale=1" name="viewport"/>
  <meta content="#032417" name="theme-color"/>
  <meta content="<?= htmlspecialchars($meta_description, ENT_QUOTES, 'UTF-8') ?>" name="description"/>
  <title><?= $page_title ?></title>
  <link rel="icon" href="assets/crest-logo.png?v=2" type="image/png"/>
  <link href="style.css?v=20261128_v5" rel="stylesheet"/>
</head>
<body>
<div class="topline">Our roots unite us. Progress moves us forward.</div>
<header class="nav">
  <div class="wrap nav-row">
    <a class="brand" href="index<?= $ext ?>">
      <img alt="Official Imolites club crest" src="assets/crest-logo.png?v=2"/>
      <span><strong>IMOLITES</strong><small>IN DIASPORA · SOCIAL CLUB USA</small></span>
    </a>
    <button aria-expanded="false" aria-label="Open navigation" class="hamb">☰</button>
    <nav class="navlinks" id="navlinks">
      <a class="<?= $active_page === 'home' ? 'active' : '' ?>" href="index<?= $ext ?>">Home</a>
      <a class="<?= $active_page === 'about' ? 'active' : '' ?>" href="about<?= $ext ?>">Our Club</a>
      <a class="<?= $active_page === 'values' ? 'active' : '' ?>" href="values<?= $ext ?>">Our Purpose</a>
      <a class="<?= $active_page === 'event' ? 'active' : '' ?>" href="event<?= $ext ?>">2026 Induction</a>
      <a class="<?= $active_page === 'videos' ? 'active' : '' ?>" href="videos<?= $ext ?>">Videos</a>
      <div class="nav-dropdown" data-dropdown="gallery">
        <button type="button" class="nav-drop-btn <?= $active_page === 'gallery' ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
          <span>Gallery</span><span class="nav-arrow" aria-hidden="true">▾</span>
        </button>
        <div class="nav-submenu" role="menu">
          <a href="gallery<?= $ext ?>?category=executive">Executive Committee</a>
          <a href="gallery<?= $ext ?>?category=trustees">Board of Trustees &amp; Founder</a>
          <a href="gallery<?= $ext ?>?category=induction_committee">Induction Committee</a>
          <a href="gallery<?= $ext ?>?category=induction">🎖️ 2026 Induction</a>
          <a href="gallery<?= $ext ?>?category=charity">❤️ Charity Outreach</a>
          <a href="gallery<?= $ext ?>?category=community">Community Snaps</a>
          <a href="gallery<?= $ext ?>?category=heritage">Imo State Artwork</a>
          <a href="gallery<?= $ext ?>?category=branding">Official Crest &amp; Swag</a>
        </div>
      </div>
      <div class="nav-dropdown" data-dropdown="shop">
        <button type="button" class="nav-drop-btn <?= $active_page === 'shop' ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
          <span>Shop</span><span class="nav-arrow" aria-hidden="true">▾</span>
        </button>
        <div class="nav-submenu" role="menu">
          <a href="shop<?= $ext ?>?category=all">🛍️ All Products</a>
          <a href="shop<?= $ext ?>?category=apparel">👕 Club Apparel</a>
          <a href="shop<?= $ext ?>?category=accessories">👑 Accessories &amp; Keepsakes</a>
        </div>
      </div>
      <a class="<?= $active_page === 'members' ? 'active' : '' ?>" href="members<?= $ext ?>">Members</a>
      <a class="<?= $active_page === 'connect' ? 'active' : '' ?>" href="connect<?= $ext ?>">Connect</a>
      <a class="navcta" href="event<?= $ext ?>">Event Details</a>
    </nav>
  </div>
</header>
<script>
(function() {
  var btn = document.querySelector('.hamb');
  var nav = document.getElementById('navlinks') || document.querySelector('.navlinks');
  if (!btn || !nav || btn.dataset.navBound) return;
  btn.dataset.navBound = '1';

  function closeAllDropdowns(except) {
    nav.querySelectorAll('.nav-dropdown.open').forEach(function(dd) {
      if (dd !== except) {
        dd.classList.remove('open');
        var b = dd.querySelector('.nav-drop-btn');
        if (b) b.setAttribute('aria-expanded', 'false');
      }
    });
  }

  function openDropdown(dd, fromTouch) {
    if (!dd) return;
    closeAllDropdowns(dd);
    if (!dd.classList.contains('open')) {
      dd.classList.add('open');
      if (fromTouch) dd.dataset.justOpened = String(Date.now());
    }
    var b = dd.querySelector('.nav-drop-btn');
    if (b) b.setAttribute('aria-expanded', 'true');
  }

  btn.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var isOpen = nav.classList.toggle('open');
    btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    if (!isOpen) closeAllDropdowns(null);
  });

  nav.querySelectorAll('.nav-dropdown').forEach(function(dd) {
    var dropBtn = dd.querySelector('.nav-drop-btn');
    var leaveTimer = null;

    dd.addEventListener('mouseenter', function() {
      if (window.innerWidth > 1050) {
        if (leaveTimer) { clearTimeout(leaveTimer); leaveTimer = null; }
        openDropdown(dd, false);
      }
    });

    dd.addEventListener('mouseleave', function() {
      if (window.innerWidth > 1050) {
        leaveTimer = setTimeout(function() {
          dd.classList.remove('open');
          if (dropBtn) dropBtn.setAttribute('aria-expanded', 'false');
        }, 120);
      }
    });

    if (dropBtn) {
      dropBtn.addEventListener('pointerenter', function(e) {
        if (e.pointerType !== 'touch') {
          if (leaveTimer) { clearTimeout(leaveTimer); leaveTimer = null; }
          openDropdown(dd, false);
        }
      });

      dropBtn.addEventListener('touchstart', function() {
        if (!dd.classList.contains('open')) {
          openDropdown(dd, true);
        }
      }, { passive: true });

      dropBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var recent = Number(dd.dataset.justOpened || '0');
        if (Date.now() - recent < 450) return;
        var willOpen = !dd.classList.contains('open');
        closeAllDropdowns(dd);
        dd.classList.toggle('open', willOpen);
        dropBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
    }
  });

  // Allow moving finger over Gallery / Shop rows in mobile drawer to drop them open automatically
  nav.addEventListener('touchmove', function(e) {
    if (window.innerWidth <= 1050 && e.touches && e.touches.length) {
      var el = document.elementFromPoint(e.touches[0].clientX, e.touches[0].clientY);
      if (el) {
        var dropBtn = el.closest('.nav-drop-btn');
        if (dropBtn) {
          openDropdown(dropBtn.closest('.nav-dropdown'), true);
        }
      }
    }
  }, { passive: true });

  nav.querySelectorAll('a').forEach(function(a) {
    a.addEventListener('click', function() {
      nav.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
      closeAllDropdowns(null);
    });
  });

  document.addEventListener('click', function(e) {
    if (nav.classList.contains('open') && !nav.contains(e.target) && !btn.contains(e.target)) {
      nav.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    }
    if (!nav.contains(e.target)) {
      closeAllDropdowns(null);
    }
  });
})();
</script>

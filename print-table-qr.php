<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
?>
<?php if (!isset($ext)) { $ext = (!isset($static_export) || !$static_export) ? '.php' : '.html'; } ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>2026 Gala Banquet Table QR Card — Imolites in Diaspora Social Club USA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,900;1,600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --gold: #d4af37;
      --gold-dark: #b8860b;
      --gold-light: #f3e0aa;
      --green-dark: #042115;
      --green-mid: #072e1e;
      --green-light: #0d4630;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      background: #0f1c16;
      color: #1a2e22;
      display: flex;
      flex-direction: column;
      align-items: center;
      min-height: 100vh;
      padding: 24px 16px;
    }

    /* Screen Toolbar */
    .print-toolbar {
      width: 100%;
      max-width: 680px;
      background: #072e1e;
      border: 1.5px solid var(--gold);
      border-radius: 12px;
      padding: 14px 20px;
      margin-bottom: 24px;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.4);
    }
    .print-toolbar h1 {
      font-size: 15px;
      color: #ffffff;
      font-weight: 700;
    }
    .print-toolbar small {
      display: block;
      color: var(--gold-light);
      font-size: 12px;
      font-weight: normal;
    }
    .btn-group {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
      border: none;
      transition: all 0.2s;
    }
    .btn-primary {
      background: linear-gradient(135deg, #d4af37 0%, #b8860b 100%);
      color: #042115;
    }
    .btn-primary:hover {
      background: #f3e0aa;
      transform: translateY(-1px);
    }
    .btn-outline {
      background: transparent;
      border: 1.5px solid var(--gold);
      color: var(--gold-light);
    }
    .btn-outline:hover {
      background: rgba(212,175,55,0.15);
    }

    /* Table Tent Card Sheet */
    .sheet {
      width: 100%;
      max-width: 650px;
      background: #ffffff;
      border: 4px solid var(--gold);
      border-radius: 20px;
      padding: 36px 32px 32px;
      text-align: center;
      box-shadow: 0 20px 50px rgba(0,0,0,0.5);
      position: relative;
      background-image: radial-gradient(circle at 50% 0%, #fffdf7 0%, #ffffff 70%);
    }

    /* Outer decorative border lines */
    .sheet::before {
      content: '';
      position: absolute;
      top: 8px; left: 8px; right: 8px; bottom: 8px;
      border: 1.5px solid var(--gold);
      border-radius: 14px;
      pointer-events: none;
      opacity: 0.6;
    }

    .card-crest-header {
      background: linear-gradient(135deg, #042115 0%, #072e1e 50%, #0d4630 100%);
      color: #ffffff;
      padding: 16px 20px;
      border-radius: 12px;
      border: 2px solid var(--gold);
      margin-bottom: 24px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }
    .card-crest-header .club-name {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 22px;
      font-weight: 900;
      letter-spacing: 1.5px;
      color: var(--gold-light);
      margin-bottom: 4px;
      text-transform: uppercase;
    }
    .card-crest-header .event-title {
      font-size: 13.5px;
      font-weight: 700;
      color: #ffffff;
      letter-spacing: 2px;
      text-transform: uppercase;
    }

    .welcome-badge {
      display: inline-block;
      background: rgba(7, 46, 30, 0.08);
      border: 1px solid var(--gold);
      color: #072e1e;
      font-size: 12px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 1.5px;
      padding: 5px 16px;
      border-radius: 20px;
      margin-bottom: 16px;
    }

    .card-headline {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 26px;
      color: #072e1e;
      margin-bottom: 8px;
      font-weight: 900;
    }
    .card-subtext {
      font-size: 14px;
      color: #3e5045;
      line-height: 1.5;
      max-width: 480px;
      margin: 0 auto 20px;
    }

    /* Logo Shaped QR Code Display */
    .qr-container {
      display: inline-block;
      margin: 8px auto 20px;
      position: relative;
    }
    .qr-container img {
      width: 320px;
      height: 320px;
      display: block;
      margin: 0 auto;
      filter: drop-shadow(0 12px 24px rgba(4,33,21,0.25));
    }

    .scan-callout {
      background: linear-gradient(135deg, #072e1e 0%, #042115 100%);
      color: #ffffff;
      border: 2px solid var(--gold);
      border-radius: 12px;
      padding: 14px 20px;
      margin: 12px auto 20px;
      max-width: 500px;
    }
    .scan-callout h3 {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 18px;
      color: var(--gold-light);
      margin-bottom: 4px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .scan-callout p {
      font-size: 13px;
      color: #d0ded5;
      line-height: 1.45;
      margin: 0;
    }

    .table-info-box {
      display: flex;
      justify-content: space-around;
      align-items: center;
      border-top: 1.5px dashed #c59b27;
      border-bottom: 1.5px dashed #c59b27;
      padding: 12px 16px;
      margin: 16px 0;
    }
    .table-num {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 18px;
      font-weight: 700;
      color: #072e1e;
    }
    .table-num span {
      display: inline-block;
      min-width: 90px;
      border-bottom: 2px solid #072e1e;
      margin-left: 6px;
    }
    .table-web {
      font-size: 14px;
      font-weight: 700;
      color: #072e1e;
      letter-spacing: 0.5px;
    }

    .card-footer {
      font-size: 11.5px;
      color: #5a6b61;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-top: 8px;
    }

    /* Print Styles */
    @media print {
      body {
        background: #ffffff !important;
        padding: 0 !important;
      }
      .print-toolbar {
        display: none !important;
      }
      .sheet {
        box-shadow: none !important;
        border: 2px solid var(--gold) !important;
        max-width: 100% !important;
        page-break-inside: avoid;
        margin: 0 auto;
        padding: 24px 20px !important;
      }
      .qr-container img {
        width: 300px !important;
        height: 300px !important;
      }
      * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
    }
  </style>
</head>
<body>

  <!-- Screen-Only Toolbar -->
  <div class="print-toolbar">
    <div>
      <h1>Event Banquet Table QR Stand Card</h1>
      <small>Logo-Shaped QR Code Edition · Formatted for 5"x7" or Letter Table Tents</small>
    </div>
    <div class="btn-group">
      <button class="btn btn-primary" onclick="window.print()">🖨️ Print Cards</button>
      <a class="btn btn-outline" href="assets/imolites-logo-qr-code.png?v=20261114_v2" download="imolites-logo-qr-code.png">📥 PNG (300 DPI)</a>
      <a class="btn btn-outline" href="assets/imolites-logo-qr-code.svg?v=20261114_v2" download="imolites-logo-qr-code.svg">SVG</a>
      <a class="btn btn-outline" href="admin<?= $ext ?>">← Admin</a>
    </div>
  </div>

  <!-- Banquet Table Tent Card -->
  <div class="sheet">
    <div class="card-crest-header">
      <div class="club-name">Imolites In Diaspora</div>
      <div class="event-title">Social Club USA · 2026 Induction Gala</div>
    </div>

    <div class="welcome-badge">★ Welcome Honored Guests ★</div>
    <h2 class="card-headline">Welcome to Imolites in Diaspora USA</h2>
    <p class="card-subtext">
      Please scan our official crest QR code with your smartphone camera to visit our website (www.imolites.org), explore our club community, meet our executives &amp; honorees, and access official gala media.
    </p>

    <!-- Custom Logo-Shaped QR Code -->
    <div class="qr-container">
      <img src="assets/imolites-official-qr-code.png?v=20261114_v3" alt="Official Imolites Crest Logo QR Code"/>
    </div>

    <div class="scan-callout">
      <h3>📱 Point Phone Camera to Open</h3>
      <p>Instantly opens <strong>www.imolites.org</strong> with club history, official brochures, documentary videos, charity outreach, and photo galleries.</p>
    </div>

    <div class="table-info-box">
      <div class="table-num">TABLE NO: <span></span></div>
      <div class="table-web">🌐 www.imolites.org</div>
    </div>

    <div class="card-footer">
      Progress and Hospitality • Unity and Faith, Peace and Progress
    </div>
  </div>

</body>
</html>

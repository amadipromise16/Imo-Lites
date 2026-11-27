<?php
$page_title = "Official Swag Store | Imolites in Diaspora Social Club USA";
$meta_description = "Shop official Imolites in Diaspora Social Club USA swag — embroidered club polos, varsity jackets, official caps, ceramic mugs, and travel accessories.";
$active_page = 'shop';
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';

$swag_file = __DIR__ . '/data/swag_items.json';
$swag_items = [];
if (file_exists($swag_file)) {
    $swag_items = json_decode(file_get_contents($swag_file), true) ?: [];
}

require __DIR__ . '/includes/header.php';
?>

<main>
  <section class="pagehead" style="background: radial-gradient(circle at 50% 20%, #0d4a34 0%, #032417 80%); color:#ffffff; padding: 50px 0 35px; text-align:center;">
    <div class="wrap">
      <div class="eyebrow" style="color:var(--gold-light)">Official Club Regalia &amp; Merchandise</div>
      <h1 class="title" style="color:#ffffff">Imolites Diaspora Swag Store</h1>
      <p class="lead" style="color:#e0ece6; max-width:760px; margin:12px auto 0">
        Wear our pride, celebrate our Igbo heritage, and support our community missions. High-quality official club apparel and memorabilia for members and diaspora supporters worldwide.
      </p>
    </div>
  </section>

  <section class="section" style="padding-top:25px;">
    <div class="wrap">
      <!-- Filter Bar (matching Gallery Page design & colors) -->
      <div class="filterbar" style="justify-content:center; margin: 15px 0 30px;">
        <button type="button" class="filter active" data-filter="all">🛍️ All Products (6)</button>
        <button type="button" class="filter" data-filter="apparel">👕 Club Apparel</button>
        <button type="button" class="filter" data-filter="accessories">👑 Accessories &amp; Keepsakes</button>
      </div>

      <!-- Swag Products Grid -->
      <div class="shop-grid" id="swag-grid">
        <?php foreach ($swag_items as $item): ?>
          <div class="shop-card" data-category="<?= htmlspecialchars($item['category']) ?>">
            <div class="shop-card-img-wrap" style="height:250px; background:#f4efe4; display:flex; align-items:center; justify-content:center;">
              <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="shop-card-img" style="object-fit:cover; width:100%; height:100%;" loading="lazy"/>
              <?php if (!empty($item['badge'])): ?>
                <span class="shop-card-badge"><?= htmlspecialchars($item['badge']) ?></span>
              <?php endif; ?>
            </div>
            <div class="shop-card-body">
              <h3 class="shop-card-title"><?= htmlspecialchars($item['name']) ?></h3>
              <p class="shop-card-desc"><?= htmlspecialchars($item['description']) ?></p>
              
              <div class="shop-card-meta">
                <?php if (!empty($item['sizes'])): ?>
                  <span class="shop-pill">📏 <?= htmlspecialchars(implode(', ', $item['sizes'])) ?></span>
                <?php endif; ?>
                <?php if (!empty($item['colors'])): ?>
                  <span class="shop-pill">🎨 <?= htmlspecialchars(implode(', ', $item['colors'])) ?></span>
                <?php endif; ?>
              </div>

              <div class="shop-card-footer">
                <span class="shop-price">$<?= number_format($item['price'], 2) ?></span>
                <button type="button" class="shop-order-btn" 
                  data-id="<?= htmlspecialchars($item['id']) ?>"
                  data-name="<?= htmlspecialchars($item['name']) ?>"
                  data-price="<?= number_format($item['price'], 2) ?>"
                  data-sizes='<?= htmlspecialchars(json_encode($item['sizes']), ENT_QUOTES, 'UTF-8') ?>'
                  data-colors='<?= htmlspecialchars(json_encode($item['colors']), ENT_QUOTES, 'UTF-8') ?>'>
                  Order Swag 🛍️
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Member Guarantee Banner -->
      <div style="background:#f4efe4; border:1px solid rgba(212,175,55,0.4); border-radius:12px; padding:24px; margin-top:40px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:20px;">
        <div style="display:flex; align-items:center; gap:16px;">
          <img src="assets/crest-logo.png" alt="Crest" style="width:54px; height:54px;"/>
          <div>
            <h4 style="margin:0 0 4px; color:var(--green); font-size:18px;">Official Member Verification</h4>
            <p style="margin:0; font-size:13.5px; color:#556c60;">All proceeds from official swag sales go directly to supporting Imolites community outreach programs and the 2026 Charity Wall initiative.</p>
          </div>
        </div>
        <div>
          <a href="members<?= $ext ?>" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:10px 20px; font-size:13.5px;">Members Back Office ↗</a>
        </div>
      </div>
    </div>
  </section>
</main>

<!-- Order Swag Modal -->
<div class="modal-overlay" id="order-modal">
  <div class="modal-card">
    <button type="button" class="modal-close-btn" id="modal-close">&times;</button>
    <div style="text-align:center; margin-bottom:20px;">
      <span style="font-size:32px;">🛍️</span>
      <h3 id="modal-item-name" style="font-family:'Playfair Display',serif; color:var(--green); margin:6px 0 2px;">Order Official Swag</h3>
      <p id="modal-item-price" style="font-weight:800; color:var(--gold); font-size:18px; margin:0;">$0.00</p>
    </div>

    <form id="swag-order-form" onsubmit="handleOrderSubmit(event)">
      <div style="margin-bottom:14px;">
        <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Select Size / Fit</label>
        <select id="order-size" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required>
          <!-- Populated by JS -->
        </select>
      </div>

      <div style="margin-bottom:14px;">
        <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Select Color</label>
        <select id="order-color" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required>
          <!-- Populated by JS -->
        </select>
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
        <div>
          <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Quantity</label>
          <input type="number" id="order-qty" value="1" min="1" max="50" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
        </div>
        <div>
          <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Full Name</label>
          <input type="text" id="order-name" placeholder="Member / Buyer Name" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
        </div>
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
        <div>
          <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Phone / WhatsApp</label>
          <input type="tel" id="order-phone" placeholder="+1 (214) 000-0000" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
        </div>
        <div>
          <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Delivery Option</label>
          <select id="order-delivery" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;">
            <option value="USPS Domestic Shipping">USPS Domestic Shipping ($5.00)</option>
            <option value="Pick-up at Next Club Meeting">Pick-up at Next Club Meeting</option>
            <option value="International Shipping">International Shipping</option>
          </select>
        </div>
      </div>

      <div style="margin-bottom:14px;">
        <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Shipping Address</label>
        <input type="text" id="order-address" placeholder="Street, City, State, ZIP code" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
      </div>

      <div style="background:#f9f8f4; border:1px solid #e2ddd3; border-radius:8px; padding:12px; margin-bottom:18px; font-size:13px;">
        <div style="font-weight:700; color:var(--green); margin-bottom:4px;">💳 Official Club Payment Details:</div>
        <div><strong>Zelle:</strong> payments@imolites.org</div>
        <div><strong>CashApp:</strong> $ImolitesUSA</div>
        <div style="font-size:12px; color:#666; margin-top:4px;">Include your name and item in the payment memo.</div>
      </div>

      <div style="display:flex; flex-direction:column; gap:10px;">
        <button type="submit" class="btn" style="background:#25D366; color:#ffffff; border:none; padding:12px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">
          📱 Complete Order on WhatsApp
        </button>
        <button type="button" onclick="confirmDirectOrder()" class="btn" style="background:var(--green); color:#ffffff; border:1px solid var(--gold); padding:12px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">
          ✅ Submit &amp; Pay via Zelle / CashApp
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Filter Swag items using exact gallery-style filter
document.querySelectorAll('.filterbar .filter').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.filterbar .filter').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    const filter = this.getAttribute('data-filter');
    document.querySelectorAll('.shop-card').forEach(card => {
      if (filter === 'all' || card.getAttribute('data-category') === filter) {
        card.style.display = 'flex';
      } else {
        card.style.display = 'none';
      }
    });
  });
});

// Order Modal Handler
const modal = document.getElementById('order-modal');
let currentItem = {};

document.querySelectorAll('.shop-order-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    currentItem = {
      id: this.getAttribute('data-id'),
      name: this.getAttribute('data-name'),
      price: this.getAttribute('data-price'),
      sizes: JSON.parse(this.getAttribute('data-sizes') || '[]'),
      colors: JSON.parse(this.getAttribute('data-colors') || '[]')
    };

    document.getElementById('modal-item-name').textContent = currentItem.name;
    document.getElementById('modal-item-price').textContent = '$' + currentItem.price;

    const sizeSelect = document.getElementById('order-size');
    sizeSelect.innerHTML = '';
    currentItem.sizes.forEach(s => {
      const opt = document.createElement('option');
      opt.value = s;
      opt.textContent = s;
      sizeSelect.appendChild(opt);
    });

    const colorSelect = document.getElementById('order-color');
    colorSelect.innerHTML = '';
    currentItem.colors.forEach(c => {
      const opt = document.createElement('option');
      opt.value = c;
      opt.textContent = c;
      colorSelect.appendChild(opt);
    });

    modal.classList.add('active');
  });
});

document.getElementById('modal-close').addEventListener('click', () => {
  modal.classList.remove('active');
});

modal.addEventListener('click', (e) => {
  if (e.target === modal) modal.classList.remove('active');
});

function handleOrderSubmit(e) {
  e.preventDefault();
  const name = document.getElementById('order-name').value;
  const phone = document.getElementById('order-phone').value;
  const size = document.getElementById('order-size').value;
  const color = document.getElementById('order-color').value;
  const qty = document.getElementById('order-qty').value;
  const delivery = document.getElementById('order-delivery').value;
  const address = document.getElementById('order-address').value;

  const total = (parseFloat(currentItem.price) * parseInt(qty)).toFixed(2);

  const text = `Hello Imolites Club Secretariat! 👋\nI would like to order Official Club Swag:\n\n` +
    `📦 *Item:* ${currentItem.name}\n` +
    `📏 *Size:* ${size}\n` +
    `🎨 *Color:* ${color}\n` +
    `🔢 *Quantity:* ${qty}\n` +
    `💵 *Total Amount:* $${total}\n\n` +
    `👤 *Buyer Name:* ${name}\n` +
    `📞 *Phone:* ${phone}\n` +
    `🚚 *Delivery:* ${delivery}\n` +
    `📍 *Address:* ${address}\n\n` +
    `I am ready to complete payment via Zelle/CashApp. Thank you!`;

  const waUrl = 'https://wa.me/12145550101?text=' + encodeURIComponent(text);
  window.open(waUrl, '_blank');
  modal.classList.remove('active');
}

function confirmDirectOrder() {
  const name = document.getElementById('order-name').value;
  if (!name) {
    alert('Please enter your full name before confirming.');
    return;
  }
  const qty = document.getElementById('order-qty').value || 1;
  const total = (parseFloat(currentItem.price) * parseInt(qty)).toFixed(2);
  alert(`Thank you, ${name}! Your order for ${qty}x ${currentItem.name} ($${total}) has been recorded.\n\nPlease send your payment to Zelle: payments@imolites.org or CashApp: $ImolitesUSA with your name in the memo.`);
  modal.classList.remove('active');
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

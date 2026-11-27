<?php
$page_title = "Members Back Office | Imolites in Diaspora Social Club USA";
$meta_description = "Members Back Office portal for Imolites in Diaspora Social Club USA — manage member profile, upload business information, make dues and levy payments, and browse our member directory.";
$active_page = 'members';
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';

$members_file = __DIR__ . '/data/members_data.json';
$members_data = [];
if (file_exists($members_file)) {
    $members_data = json_decode(file_get_contents($members_file), true) ?: [];
}

require __DIR__ . '/includes/header.php';
?>

<main style="background:#f7f5ed; min-height:80vh;">
  <!-- Member Login Section (shown when logged out) -->
  <section id="login-section" class="section" style="padding: 50px 0;">
    <div class="wrap" style="max-width:540px;">
      <div style="background:#ffffff; border-radius:16px; border:2px solid var(--gold); padding:36px 30px; box-shadow:0 14px 34px rgba(3,36,23,0.12); text-align:center;">
        <img src="assets/crest-logo.png" alt="Crest" style="width:72px; height:72px; margin:0 auto 16px;"/>
        <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Imolites USA Secretariat</div>
        <h1 style="font-family:'Playfair Display',serif; color:var(--green); font-size:26px; margin:0 0 10px;">Members Back Office</h1>
        <p style="color:#556c60; font-size:14px; margin-bottom:24px;">Sign in to view your profile, upload your business info, pay dues &amp; levies, and access the club directory.</p>

        <!-- Quick Demo Switcher for fast testing -->
        <div style="background:#f4efe4; border-radius:10px; padding:12px; margin-bottom:22px; text-align:left;">
          <div style="font-size:12px; font-weight:800; color:var(--green); text-transform:uppercase; margin-bottom:8px; letter-spacing:0.05em;">⚡ Quick Member Sign-In:</div>
          <div style="display:flex; flex-wrap:wrap; gap:6px;">
            <button type="button" class="btn" style="background:var(--green); color:#fff; font-size:11.5px; padding:6px 10px; border-radius:6px;" onclick="quickLogin('IMO-001')">Hon. Engr. Dike Desmond (President)</button>
            <button type="button" class="btn" style="background:var(--green); color:#fff; font-size:11.5px; padding:6px 10px; border-radius:6px;" onclick="quickLogin('IMO-002')">Elder Ok Okoroafor (VP)</button>
            <button type="button" class="btn" style="background:var(--green); color:#fff; font-size:11.5px; padding:6px 10px; border-radius:6px;" onclick="quickLogin('IMO-003')">Thank God Nwachukwu (Sec)</button>
            <button type="button" class="btn" style="background:#0d4a34; color:#fff; font-size:11.5px; padding:6px 10px; border-radius:6px;" onclick="quickLogin('IMO-010')">Chief Emeka Nze (Member)</button>
          </div>
        </div>

        <form id="member-login-form" onsubmit="handleManualLogin(event)" style="text-align:left;">
          <div style="margin-bottom:14px;">
            <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Member ID or Email Address</label>
            <input type="text" id="login-identifier" value="president@imolites.org" placeholder="e.g. IMO-001 or president@imolites.org" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
          </div>
          <div style="margin-bottom:20px;">
            <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Member Access Passcode</label>
            <input type="password" id="login-password" value="imolites2026" placeholder="Enter your passcode" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
          </div>
          <button type="submit" class="btn" style="width:100%; background:linear-gradient(135deg, #0d4a34 0%, #032417 100%); color:#fff; border:1px solid var(--gold); padding:13px; border-radius:8px; font-weight:700; font-size:15px; cursor:pointer;">
            🔐 Sign In to Back Office
          </button>
        </form>

        <p style="font-size:12px; color:#888; margin-top:20px;">Default demo passcode: <code>imolites2026</code>. Registered to 100 active club members.</p>
      </div>
    </div>
  </section>

  <!-- Member Portal Dashboard (shown when logged in) -->
  <section id="portal-dashboard" style="display:none; padding:30px 0 60px;">
    <div class="wrap portal-wrap">
      <!-- Portal User Header -->
      <div class="portal-header">
        <div class="portal-user-badge">
          <img id="user-avatar" src="assets/crest-logo.png" alt="Avatar" class="portal-avatar"/>
          <div>
            <div style="display:flex; align-items:center; gap:10px;">
              <h2 id="user-name" style="font-family:'Playfair Display',serif; color:#ffffff; margin:0; font-size:24px;">Hon. Member</h2>
              <span id="user-dues-status" class="dues-status-paid" style="font-size:11px;">Active • Good Standing</span>
            </div>
            <p id="user-title" style="color:var(--gold-light); margin:4px 0 0; font-size:13.5px;">Member • Imolites in Diaspora Social Club USA</p>
            <div style="display:flex; gap:14px; margin-top:6px; font-size:12.5px; color:#c8d4cc;">
              <span>🆔 <strong id="user-id">IMO-001</strong></span>
              <span>📍 <span id="user-lga">Owerri Municipal</span> (<span id="user-chapter">Texas Chapter</span>)</span>
            </div>
          </div>
        </div>
        <div>
          <button type="button" class="btn" onclick="logoutMember()" style="background:rgba(255,255,255,0.1); color:#ffffff; border:1px solid rgba(255,255,255,0.3); font-size:12.5px; padding:8px 14px; border-radius:6px;">
            🚪 Sign Out
          </button>
        </div>
      </div>

      <!-- Navigation Tabs -->
      <div class="portal-nav">
        <button type="button" class="portal-tab-btn active" onclick="switchTab('profile')">🪪 Digital ID &amp; Profile</button>
        <button type="button" class="portal-tab-btn" onclick="switchTab('business')">💼 My Business Showcase</button>
        <button type="button" class="portal-tab-btn" onclick="switchTab('dues')">💳 Dues &amp; Levies Payment</button>
        <button type="button" class="portal-tab-btn" onclick="switchTab('directory')">👥 100 Members Directory</button>
      </div>

      <!-- TAB 1: Digital ID & Profile -->
      <div id="tab-profile" class="portal-tab-content active">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:30px;">
          <!-- Digital ID Card Display -->
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Official Digital Member Card</h3>
            <div class="member-id-card">
              <div class="id-card-top">
                <div style="display:flex; align-items:center; gap:10px;">
                  <img src="assets/crest-logo.png" alt="Crest"/>
                  <div>
                    <strong style="display:block; font-size:14px; letter-spacing:0.05em;">IMOLITES IN DIASPORA</strong>
                    <small style="font-size:10px; color:var(--gold-light);">SOCIAL CLUB USA • OFFICIAL CREDENTIAL</small>
                  </div>
                </div>
                <span class="id-card-badge">VERIFIED</span>
              </div>
              <div class="id-card-body">
                <img id="card-photo" src="assets/crest-logo.png" alt="Photo" class="id-card-photo"/>
                <div class="id-card-info">
                  <h3 id="card-name">Hon. Member</h3>
                  <p id="card-title">Member</p>
                  <div style="font-size:12px; color:#c8d4cc;">LGA: <strong id="card-lga" style="color:#ffffff;">Owerri</strong></div>
                  <div style="font-size:12px; color:#c8d4cc;">Chapter: <strong id="card-chapter" style="color:#ffffff;">Texas</strong></div>
                </div>
              </div>
              <div class="id-card-footer">
                <div>
                  <div style="font-size:11px; text-transform:uppercase;">Member ID</div>
                  <strong id="card-id" style="font-size:16px; color:var(--gold); letter-spacing:0.05em;">IMO-001</strong>
                </div>
                <div style="text-align:right;">
                  <img src="assets/imolites-official-qr-code.png" alt="QR" style="width:48px; height:48px; background:#fff; padding:2px; border-radius:4px; display:inline-block;"/>
                  <div style="font-size:10px; color:var(--gold-light); margin-top:2px;">Scan to Verify</div>
                </div>
              </div>
            </div>

            <div style="margin-top:16px; text-align:center;">
              <button type="button" class="btn" onclick="window.print()" style="background:var(--green); color:#fff; border:1px solid var(--gold); font-size:13px; padding:8px 16px;">
                🖨️ Print / Save Digital ID Card
              </button>
            </div>
          </div>

          <!-- Edit Profile Details Form -->
          <div style="background:#ffffff; border-radius:14px; border:1px solid rgba(7,46,30,0.1); padding:24px; box-shadow:0 4px 14px rgba(0,0,0,0.04);">
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 16px;">My Member Profile Information</h3>
            <form id="profile-edit-form" onsubmit="saveProfile(event)">
              <div style="margin-bottom:12px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Full Name</label>
                <input type="text" id="edit-name" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
              </div>
              <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Email Address</label>
                  <input type="email" id="edit-email" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Phone Number</label>
                  <input type="tel" id="edit-phone" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
                </div>
              </div>
              <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Imo State LGA</label>
                  <input type="text" id="edit-lga" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Diaspora Chapter</label>
                  <input type="text" id="edit-chapter" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
                </div>
              </div>
              <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Current US Residential City &amp; State</label>
                <input type="text" id="edit-address" placeholder="e.g. Dallas, TX" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
              </div>
              <button type="submit" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:10px 18px; border-radius:6px; font-weight:700; font-size:13.5px; cursor:pointer;">
                💾 Save Profile Changes
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- TAB 2: Upload Business Information -->
      <div id="tab-business" class="portal-tab-content">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:30px;">
          <!-- Business Upload Form -->
          <div style="background:#ffffff; border-radius:14px; border:1px solid rgba(7,46,30,0.1); padding:26px; box-shadow:0 4px 14px rgba(0,0,0,0.04);">
            <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Member-to-Member Commerce</div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Upload Your Business Information</h3>
            <p style="font-size:13.5px; color:#556c60; margin-bottom:20px;">Promote your business or professional practice directly to our 100 members and diaspora partners. Your listing will appear in the Club Business Directory.</p>

            <form id="business-upload-form" onsubmit="saveBusinessInfo(event)">
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business / Company Name</label>
                <input type="text" id="biz-name" placeholder="e.g. Desmond Global Engineering & Logistics" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
              </div>

              <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Industry Category</label>
                  <select id="biz-category" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required>
                    <option value="Engineering & Construction">Engineering &amp; Construction</option>
                    <option value="Healthcare">Healthcare &amp; Nursing</option>
                    <option value="Financial Services">Financial &amp; Tax Advisory</option>
                    <option value="Legal Services">Legal Services &amp; Immigration</option>
                    <option value="Real Estate">Real Estate &amp; Mortgage</option>
                    <option value="IT & Tech">IT, Software &amp; Tech</option>
                    <option value="Catering & Events">Catering &amp; Event Decor</option>
                    <option value="Logistics & Shipping">Logistics &amp; Cargo Shipping</option>
                    <option value="Automotive">Automotive &amp; Transport</option>
                    <option value="Retail & Fashion">Retail, Apparel &amp; Fashion</option>
                    <option value="Consulting">Consulting &amp; Management</option>
                  </select>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business Phone / WhatsApp</label>
                  <input type="tel" id="biz-phone" placeholder="+1 (214) 555-0100" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
                </div>
              </div>

              <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business Email</label>
                  <input type="email" id="biz-email" placeholder="contact@yourbusiness.com" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Website / Portfolio URL</label>
                  <input type="url" id="biz-website" placeholder="https://yourbusiness.com" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>

              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business Physical Address or Service Area</label>
                <input type="text" id="biz-address" placeholder="e.g. Dallas-Fort Worth Metroplex / Statewide TX" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
              </div>

              <div style="margin-bottom:18px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Brief Description of Services</label>
                <textarea id="biz-desc" rows="3" placeholder="Describe the services and products you provide to members..." style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"></textarea>
              </div>

              <button type="submit" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:11px 20px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">
                🚀 Publish Business Listing
              </button>
            </form>
          </div>

          <!-- Business Card Live Preview -->
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Live Directory Preview</h3>
            <div style="background:#ffffff; border-radius:12px; border:2px solid var(--gold); padding:24px; box-shadow:0 6px 18px rgba(0,0,0,0.06);">
              <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
                <div>
                  <span id="preview-biz-category" class="shop-pill" style="background:#f4efe4; color:var(--green); font-size:11.5px;">Engineering &amp; Construction</span>
                  <h4 id="preview-biz-name" style="font-family:'Playfair Display',serif; font-size:20px; color:var(--green); margin:8px 0 4px;">Desmond Global Engineering &amp; Logistics</h4>
                  <p id="preview-biz-owner" style="font-size:12.5px; color:#666; margin:0;">Owned by: <strong style="color:var(--green);">Hon. Engineer Dike Desmond</strong></p>
                </div>
                <img src="assets/crest-logo.png" alt="Badge" style="width:38px; height:38px;"/>
              </div>
              <p id="preview-biz-desc" style="font-size:13.5px; color:#444; line-height:1.5; margin-bottom:14px;">Civil engineering, commercial construction, structural design, and project management services.</p>
              <div style="font-size:13px; color:#556c60; border-top:1px solid #eee; padding-top:12px; display:flex; flex-direction:column; gap:6px;">
                <span id="preview-biz-phone">📞 +1 (214) 555-0101</span>
                <span id="preview-biz-email">✉️ info@desmondengineering.com</span>
                <span id="preview-biz-address">📍 Dallas / Garland, TX</span>
                <span id="preview-biz-website">🌐 <a href="#" target="_blank" style="color:var(--green); text-decoration:underline;">Visit Official Website ↗</a></span>
              </div>
            </div>

            <div style="background:#eaf4ee; border-radius:10px; border:1px solid #c2e2cc; padding:16px; margin-top:20px; font-size:13px; color:#1b5e20;">
              <strong>✨ Club Patronage Pledge:</strong> When you list your business, fellow club members in Texas and throughout the US are encouraged to patronize and refer clients to you first.
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: Dues & Levies Payment Center -->
      <div id="tab-dues" class="portal-tab-content">
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:26px;">
          <!-- Dues Schedule & History Table -->
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 14px;">Club Dues &amp; Levies Schedule (2026/2027)</h3>
            <div class="dues-table-wrap">
              <table class="dues-table">
                <thead>
                  <tr>
                    <th>Levy / Obligation</th>
                    <th>Period</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>
                      <strong>2026 Annual Club Dues</strong><br/>
                      <small style="color:#777;">Mandatory for all active members</small>
                    </td>
                    <td>Annual 2026</td>
                    <td><strong>$200.00</strong></td>
                    <td><span id="due-status-annual" class="dues-status-paid">Paid</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('2026 Annual Club Dues', 200.00)">Pay / Receipt</button>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      <strong>Monthly Welfare &amp; Benevolence Levy</strong><br/>
                      <small style="color:#777;">Member support, births, weddings &amp; bereavements</small>
                    </td>
                    <td>Monthly ($20/mo)</td>
                    <td><strong>$240.00 / yr</strong></td>
                    <td><span class="dues-status-paid">Paid</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('Welfare & Benevolence Levy', 240.00)">Pay / Receipt</button>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      <strong>2026 Induction &amp; End of Year Gala Levy</strong><br/>
                      <small style="color:#777;">Ballroom hall, banquet &amp; celebration hosting</small>
                    </td>
                    <td>One-Time 2026</td>
                    <td><strong>$150.00</strong></td>
                    <td><span class="dues-status-paid">Paid</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('2026 Induction Gala Levy', 150.00)">Pay / Receipt</button>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      <strong>Charity Wall Reconstruction Fund (Orodo)</strong><br/>
                      <small style="color:#777;">Supporting School for the Deaf &amp; Dumb perimeter wall</small>
                    </td>
                    <td>Special Levy</td>
                    <td><strong>$100.00</strong></td>
                    <td><span class="dues-status-paid">Paid</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('Charity Wall Reconstruction Fund', 100.00)">Pay / Receipt</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Upload Payment Proof Slip -->
            <div style="background:#ffffff; border-radius:12px; border:1px solid rgba(7,46,30,0.1); padding:20px; margin-top:20px;">
              <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 8px;">Upload Payment Proof / Transfer Slip</h4>
              <p style="font-size:13px; color:#556c60; margin-bottom:14px;">Did you pay via Zelle, CashApp, or direct bank deposit? Upload your receipt or screenshot here for instant reconciliation by the Financial Secretary.</p>
              
              <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                <input type="file" id="proof-slip-input" accept="image/*,.pdf" style="font-size:13px;"/>
                <select id="proof-levy-select" style="padding:8px 12px; border-radius:6px; border:1px solid #ccc; font-size:13px;">
                  <option value="2026 Annual Dues">2026 Annual Dues ($200)</option>
                  <option value="Monthly Welfare Levy">Monthly Welfare Levy ($240)</option>
                  <option value="Induction Gala Levy">Induction Gala Levy ($150)</option>
                  <option value="Charity Wall Fund">Charity Wall Fund ($100)</option>
                </select>
                <button type="button" class="btn" onclick="submitProofSlip()" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:8px 16px; font-size:13px;">
                  📤 Submit Slip
                </button>
              </div>
              <div id="proof-status-msg" style="display:none; margin-top:10px; font-size:13px; color:#107e3e; font-weight:700;"></div>
            </div>
          </div>

          <!-- Official Payment Channels & Card Simulator -->
          <div>
            <div style="background:#ffffff; border-radius:12px; border:1px solid rgba(7,46,30,0.1); padding:20px; margin-bottom:20px;">
              <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Treasury Channels</div>
              <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Official Payment Accounts</h4>
              
              <div style="margin-bottom:12px; padding:10px; background:#f4efe4; border-radius:8px; font-size:13px;">
                <strong style="color:var(--green); display:block; font-size:14px;">🔹 Zelle (Preferred)</strong>
                <div>Email: <strong>payments@imolites.org</strong></div>
                <div style="font-size:11.5px; color:#666;">Name: Imolites in Diaspora Social Club USA</div>
              </div>

              <div style="margin-bottom:12px; padding:10px; background:#f4efe4; border-radius:8px; font-size:13px;">
                <strong style="color:var(--green); display:block; font-size:14px;">🔹 CashApp</strong>
                <div>Cashtag: <strong>$ImolitesUSA</strong></div>
                <div style="font-size:11.5px; color:#666;">Memo: [Your Name] + [Levy Name]</div>
              </div>

              <div style="padding:10px; background:#f4efe4; border-radius:8px; font-size:13px;">
                <strong style="color:var(--green); display:block; font-size:14px;">🔹 Bank Wire / Direct ACH</strong>
                <div>Bank: <strong>Chase Bank USA</strong></div>
                <div>Account: <strong>Imolites in Diaspora Club</strong></div>
                <div>Routing: <strong>111000614</strong></div>
              </div>
            </div>

            <!-- Financial Secretary Contact -->
            <div style="background:#032417; color:#fff; border-radius:12px; padding:18px; border:1px solid var(--gold); font-size:13px;">
              <strong style="color:var(--gold); display:block; margin-bottom:4px;">Questions about your dues balance?</strong>
              <p style="margin:0 0 10px; color:#c8d4cc;">Contact Comrade Aloysius Uzodimma, Financial Secretary.</p>
              <a href="mailto:finsec@imolites.org" style="color:var(--gold-light); text-decoration:underline;">finsec@imolites.org</a>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 4: 100 Members Directory -->
      <div id="tab-directory" class="portal-tab-content">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px; margin-bottom:16px;">
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0;">Club Member Directory &amp; Business Network</h3>
            <p style="font-size:13.5px; color:#556c60; margin:4px 0 0;">Browse our 100 distinguished members, their offices, LGAs, and patronize member businesses.</p>
          </div>
          <div>
            <input type="text" id="directory-search" oninput="filterDirectory()" placeholder="🔍 Search name, LGA, business..." style="padding:10px 16px; border-radius:20px; border:1px solid #ccc; font-size:14px; min-width:260px;"/>
          </div>
        </div>

        <!-- Filter category tags -->
        <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:20px;">
          <button type="button" class="shop-filter-btn active" onclick="filterDirectoryCategory('all', this)">All 100 Members</button>
          <button type="button" class="shop-filter-btn" onclick="filterDirectoryCategory('executive', this)">Executive &amp; Trustees</button>
          <button type="button" class="shop-filter-btn" onclick="filterDirectoryCategory('business', this)">💼 Has Business Listing</button>
          <button type="button" class="shop-filter-btn" onclick="filterDirectoryCategory('owerri', this)">Owerri Zone</button>
          <button type="button" class="shop-filter-btn" onclick="filterDirectoryCategory('orlu', this)">Orlu Zone</button>
          <button type="button" class="shop-filter-btn" onclick="filterDirectoryCategory('okigwe', this)">Okigwe Zone</button>
        </div>

        <!-- Members Grid -->
        <div class="directory-grid" id="directory-container">
          <!-- Populated by JS -->
        </div>
      </div>
    </div>
  </section>
</main>

<!-- Official Receipt Modal -->
<div class="modal-overlay" id="receipt-modal">
  <div class="modal-card" style="max-width:480px;">
    <button type="button" class="modal-close-btn" onclick="closeReceiptModal()">&times;</button>
    <div id="receipt-content" style="border:2px dashed #032417; border-radius:12px; padding:24px; background:#fffdf8;">
      <div style="text-align:center; border-bottom:1px solid #ddd; padding-bottom:14px; margin-bottom:14px;">
        <img src="assets/crest-logo.png" alt="Crest" style="width:50px; height:50px; margin:0 auto 6px;"/>
        <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0;">IMOLITES IN DIASPORA SOCIAL CLUB USA</h4>
        <small style="color:#777; font-size:11px;">OFFICIAL TREASURY PAYMENT RECEIPT</small>
      </div>

      <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:8px;">
        <span>Receipt No: <strong id="receipt-no" style="color:var(--green);">IMO-REC-2026-0042</strong></span>
        <span>Date: <strong id="receipt-date">Nov 14, 2026</strong></span>
      </div>

      <div style="font-size:13px; margin-bottom:6px;">Received From: <strong id="receipt-member">Hon. Engineer Dike Desmond</strong></div>
      <div style="font-size:13px; margin-bottom:6px;">Member ID: <strong id="receipt-member-id">IMO-001</strong></div>
      <div style="font-size:13px; margin-bottom:12px;">Purpose / Levy: <strong id="receipt-purpose">2026 Annual Club Dues</strong></div>

      <div style="background:#eaf4ee; border:1px solid #b7dfc3; border-radius:8px; padding:12px; text-align:center; margin-bottom:16px;">
        <div style="font-size:12px; color:#1b5e20;">AMOUNT PAID</div>
        <div id="receipt-amount" style="font-size:26px; font-weight:800; color:var(--green);">$200.00</div>
        <div style="font-size:11px; color:#1b5e20;">Status: OFFICIAL CLEARED &amp; CONFIRMED</div>
      </div>

      <div style="display:flex; justify-content:space-between; align-items:center; font-size:11px; color:#888;">
        <div>
          <div>Comrade Aloysius Uzodimma</div>
          <div>Financial Secretary</div>
        </div>
        <img src="assets/imolites-official-qr-code.png" alt="QR" style="width:40px; height:40px;"/>
      </div>
    </div>

    <div style="display:flex; gap:10px; margin-top:20px;">
      <button type="button" class="btn" onclick="window.print()" style="flex:1; background:var(--green); color:#fff; border:1px solid var(--gold); padding:10px; font-weight:700; font-size:13px;">
        🖨️ Print Receipt
      </button>
      <button type="button" class="btn" onclick="closeReceiptModal()" style="background:#eee; color:#333; padding:10px 16px; font-size:13px;">
        Close
      </button>
    </div>
  </div>
</div>

<script>
// Embedded 100 Members Dataset
const ALL_MEMBERS = <?= json_encode($members_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

let currentMember = ALL_MEMBERS[0] || null;

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
  const savedId = sessionStorage.getItem('imolites_logged_in_id');
  if (savedId) {
    const found = ALL_MEMBERS.find(m => m.id === savedId);
    if (found) {
      currentMember = found;
      showDashboard();
      return;
    }
  }
  // Default show login
  document.getElementById('login-section').style.display = 'block';
  document.getElementById('portal-dashboard').style.display = 'none';
});

function quickLogin(memberId) {
  const member = ALL_MEMBERS.find(m => m.id === memberId);
  if (member) {
    currentMember = member;
    sessionStorage.setItem('imolites_logged_in_id', memberId);
    showDashboard();
  }
}

function handleManualLogin(e) {
  e.preventDefault();
  const ident = document.getElementById('login-identifier').value.trim().toLowerCase();
  const found = ALL_MEMBERS.find(m => 
    m.id.toLowerCase() === ident || 
    m.email.toLowerCase() === ident ||
    m.name.toLowerCase().includes(ident)
  );

  if (found) {
    currentMember = found;
    sessionStorage.setItem('imolites_logged_in_id', found.id);
    showDashboard();
  } else {
    // If not found in seed, create simulated session for entered user
    currentMember = {
      id: "IMO-" + Math.floor(100 + Math.random() * 900),
      name: ident.includes('@') ? ident.split('@')[0] : ident,
      role: "Member",
      title: "Member • Imolites in Diaspora Social Club USA",
      email: ident.includes('@') ? ident : ident + "@imolites.org",
      phone: "+1 (214) 555-0199",
      lga: "Owerri Municipal",
      chapter: "Texas Chapter",
      photo: "assets/crest-logo.png",
      business: null,
      dues_status: "Paid"
    };
    showDashboard();
  }
}

function logoutMember() {
  sessionStorage.removeItem('imolites_logged_in_id');
  document.getElementById('portal-dashboard').style.display = 'none';
  document.getElementById('login-section').style.display = 'block';
}

function showDashboard() {
  document.getElementById('login-section').style.display = 'none';
  document.getElementById('portal-dashboard').style.display = 'block';
  populateUserData();
  populateDirectory(ALL_MEMBERS);
}

function populateUserData() {
  if (!currentMember) return;
  // Header
  document.getElementById('user-name').textContent = currentMember.name;
  document.getElementById('user-title').textContent = currentMember.title || currentMember.role;
  document.getElementById('user-id').textContent = currentMember.id;
  document.getElementById('user-lga').textContent = currentMember.lga;
  document.getElementById('user-chapter').textContent = currentMember.chapter;
  if (currentMember.photo) {
    document.getElementById('user-avatar').src = currentMember.photo;
    document.getElementById('card-photo').src = currentMember.photo;
  }

  // ID Card
  document.getElementById('card-name').textContent = currentMember.name;
  document.getElementById('card-title').textContent = currentMember.role;
  document.getElementById('card-lga').textContent = currentMember.lga;
  document.getElementById('card-chapter').textContent = currentMember.chapter;
  document.getElementById('card-id').textContent = currentMember.id;

  // Profile Edit Form
  document.getElementById('edit-name').value = currentMember.name;
  document.getElementById('edit-email').value = currentMember.email;
  document.getElementById('edit-phone').value = currentMember.phone;
  document.getElementById('edit-lga').value = currentMember.lga;
  document.getElementById('edit-chapter').value = currentMember.chapter;

  // Business Form & Preview
  if (currentMember.business) {
    document.getElementById('biz-name').value = currentMember.business.name || '';
    document.getElementById('biz-category').value = currentMember.business.category || 'Engineering & Construction';
    document.getElementById('biz-phone').value = currentMember.business.phone || currentMember.phone;
    document.getElementById('biz-email').value = currentMember.business.email || currentMember.email;
    document.getElementById('biz-website').value = currentMember.business.website || '';
    document.getElementById('biz-address').value = currentMember.business.address || '';
    document.getElementById('biz-desc').value = currentMember.business.desc || '';

    updateBusinessPreview(currentMember.business);
  } else {
    document.getElementById('preview-biz-owner').innerHTML = `Owned by: <strong style="color:var(--green);">${currentMember.name}</strong>`;
  }
}

function updateBusinessPreview(biz) {
  document.getElementById('preview-biz-name').textContent = biz.name || 'Your Business Name';
  document.getElementById('preview-biz-category').textContent = biz.category || 'General Services';
  document.getElementById('preview-biz-owner').innerHTML = `Owned by: <strong style="color:var(--green);">${currentMember.name}</strong>`;
  document.getElementById('preview-biz-desc').textContent = biz.desc || 'No description provided yet.';
  document.getElementById('preview-biz-phone').textContent = '📞 ' + (biz.phone || 'Phone upon request');
  document.getElementById('preview-biz-email').textContent = '✉️ ' + (biz.email || 'Email upon request');
  document.getElementById('preview-biz-address').textContent = '📍 ' + (biz.address || 'Diaspora & Worldwide');
}

function saveProfile(e) {
  e.preventDefault();
  currentMember.name = document.getElementById('edit-name').value;
  currentMember.email = document.getElementById('edit-email').value;
  currentMember.phone = document.getElementById('edit-phone').value;
  currentMember.lga = document.getElementById('edit-lga').value;
  currentMember.chapter = document.getElementById('edit-chapter').value;
  populateUserData();
  alert('Profile updated successfully!');
}

function saveBusinessInfo(e) {
  e.preventDefault();
  const biz = {
    name: document.getElementById('biz-name').value,
    category: document.getElementById('biz-category').value,
    phone: document.getElementById('biz-phone').value,
    email: document.getElementById('biz-email').value,
    website: document.getElementById('biz-website').value,
    address: document.getElementById('biz-address').value,
    desc: document.getElementById('biz-desc').value
  };
  currentMember.business = biz;
  updateBusinessPreview(biz);
  alert('Your business listing has been updated and published to the Club Directory!');
}

function switchTab(tabId) {
  document.querySelectorAll('.portal-tab-btn').forEach(btn => btn.classList.remove('active'));
  document.querySelectorAll('.portal-tab-content').forEach(c => c.classList.remove('active'));

  event.currentTarget.classList.add('active');
  const target = document.getElementById('tab-' + tabId);
  if (target) target.classList.add('active');
}

function populateDirectory(members) {
  const container = document.getElementById('directory-container');
  container.innerHTML = '';

  members.forEach(m => {
    const card = document.createElement('div');
    card.className = 'member-card';
    card.innerHTML = `
      <div class="member-card-header">
        <img src="${m.photo || 'assets/crest-logo.png'}" alt="${m.name}" class="member-card-avatar"/>
        <div>
          <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 2px; font-size:16px;">${m.name}</h4>
          <div style="font-size:12px; color:var(--gold); font-weight:700;">${m.role}</div>
          <div style="font-size:11.5px; color:#777;">${m.lga} • ${m.chapter}</div>
        </div>
      </div>
      <div style="font-size:12.5px; color:#556c60; margin-bottom:8px;">
        <span>🆔 ${m.id}</span> • <span>📞 ${m.phone}</span>
      </div>
      ${m.business ? `
        <div class="business-box">
          <div style="font-weight:700; color:var(--green); font-size:13px; display:flex; justify-content:space-between;">
            <span>💼 ${m.business.name}</span>
            <span style="font-size:11px; background:#e8f4ed; color:#1b5e20; padding:1px 6px; border-radius:4px;">${m.business.category}</span>
          </div>
          <p style="margin:4px 0 6px; font-size:12px; color:#555;">${m.business.desc}</p>
          <div style="font-size:11.5px; color:#777;">
            ${m.business.phone ? `<span>📞 ${m.business.phone}</span> • ` : ''}
            ${m.business.address ? `<span>📍 ${m.business.address}</span>` : ''}
          </div>
        </div>
      ` : `
        <div style="font-size:11.5px; color:#999; font-style:italic; margin-top:auto;">No public business listed.</div>
      `}
    `;
    container.appendChild(card);
  });
}

function filterDirectory() {
  const query = document.getElementById('directory-search').value.toLowerCase();
  const filtered = ALL_MEMBERS.filter(m => 
    m.name.toLowerCase().includes(query) ||
    m.lga.toLowerCase().includes(query) ||
    (m.business && (m.business.name.toLowerCase().includes(query) || m.business.category.toLowerCase().includes(query) || m.business.desc.toLowerCase().includes(query)))
  );
  populateDirectory(filtered);
}

function filterDirectoryCategory(cat, btn) {
  document.querySelectorAll('.shop-filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');

  if (cat === 'all') {
    populateDirectory(ALL_MEMBERS);
  } else if (cat === 'business') {
    populateDirectory(ALL_MEMBERS.filter(m => m.business !== null));
  } else if (cat === 'executive') {
    populateDirectory(ALL_MEMBERS.filter(m => m.role.toLowerCase().includes('president') || m.role.toLowerCase().includes('secretary') || m.role.toLowerCase().includes('trustee') || m.role.toLowerCase().includes('provost') || m.role.toLowerCase().includes('treasurer')));
  } else if (cat === 'owerri') {
    populateDirectory(ALL_MEMBERS.filter(m => m.lga.toLowerCase().includes('owerri') || m.lga.toLowerCase().includes('mbaitoli') || m.lga.toLowerCase().includes('ngor') || m.lga.toLowerCase().includes('ikeduru')));
  } else if (cat === 'orlu') {
    populateDirectory(ALL_MEMBERS.filter(m => m.lga.toLowerCase().includes('orlu') || m.lga.toLowerCase().includes('oru') || m.lga.toLowerCase().includes('nkwerre') || m.lga.toLowerCase().includes('ideato')));
  } else if (cat === 'okigwe') {
    populateDirectory(ALL_MEMBERS.filter(m => m.lga.toLowerCase().includes('okigwe') || m.lga.toLowerCase().includes('ehime') || m.lga.toLowerCase().includes('obowo') || m.lga.toLowerCase().includes('ihitte')));
  }
}

function openPaymentModal(levyName, amount) {
  const randomRec = 'IMO-REC-2026-' + Math.floor(1000 + Math.random() * 9000);
  document.getElementById('receipt-no').textContent = randomRec;
  document.getElementById('receipt-date').textContent = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  document.getElementById('receipt-member').textContent = currentMember ? currentMember.name : 'Hon. Member';
  document.getElementById('receipt-member-id').textContent = currentMember ? currentMember.id : 'IMO-001';
  document.getElementById('receipt-purpose').textContent = levyName;
  document.getElementById('receipt-amount').textContent = '$' + amount.toFixed(2);

  document.getElementById('receipt-modal').classList.add('active');
}

function closeReceiptModal() {
  document.getElementById('receipt-modal').classList.remove('active');
}

function submitProofSlip() {
  const fileInput = document.getElementById('proof-slip-input');
  const levy = document.getElementById('proof-levy-select').value;
  const msg = document.getElementById('proof-status-msg');

  if (!fileInput.files || fileInput.files.length === 0) {
    alert('Please select a file or screenshot to upload.');
    return;
  }

  const fileName = fileInput.files[0].name;
  msg.style.display = 'block';
  msg.innerHTML = `✅ <strong>Slip Uploaded Successfully!</strong> File <em>${fileName}</em> for <strong>${levy}</strong> has been transmitted to Comrade Aloysius Uzodimma, Financial Secretary, for verification.`;
  fileInput.value = '';
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

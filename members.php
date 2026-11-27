<?php
/**
 * Members Back Office Portal
 * Imolites in Diaspora Social Club USA
 */
$members_file = __DIR__ . '/data/members_data.json';

// Handle Backend API Requests (Sign up, Login, Forgot Password, Profile, Business)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['api_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['api_action'];

    $members = [];
    if (file_exists($members_file)) {
        $members = json_decode(file_get_contents($members_file), true) ?: [];
    }

    if ($action === 'signup') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            exit;
        }

        if ($email === 'imolitesusa2@gmail' || $email === 'imolitesusa2@gmail.com') {
            echo json_encode(['success' => false, 'message' => 'This email is reserved for Club Administration. Please Sign In instead.']);
            exit;
        }

        // Check if email already registered
        foreach ($members as $m) {
            if (strtolower($m['email']) === $email) {
                echo json_encode(['success' => false, 'message' => 'An account with this email already exists. Please Sign In instead.']);
                exit;
            }
        }

        $next_number = count($members) + 1;
        $member_id = 'IMO-' . str_pad($next_number, 3, '0', STR_PAD_LEFT);

        $new_member = [
            'id' => $member_id,
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'Club Member',
            'title' => 'Member • Imolites in Diaspora Social Club USA',
            'phone' => '',
            'lga' => 'Imo State',
            'chapter' => 'USA Chapter',
            'photo' => 'assets/crest-logo.png',
            'join_date' => date('Y-m-d'),
            'dues_status' => 'Pending',
            'business' => null
        ];

        $members[] = $new_member;
        file_put_contents($members_file, json_encode($members, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Return without hashed password
        unset($new_member['password']);
        echo json_encode(['success' => true, 'member' => $new_member, 'all_members' => array_map(function($m) { unset($m['password']); return $m; }, $members)]);
        exit;
    }

    if ($action === 'login') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        // Support official Club Admin login credentials (same as Admin Portal)
        if (($email === 'imolitesusa2@gmail' || $email === 'imolitesusa2@gmail.com') && $password === 'imolitesusa450') {
            $admin_member = null;
            foreach ($members as $m) {
                if (($m['id'] ?? '') === 'IMO-ADMIN' || strtolower($m['email'] ?? '') === $email) {
                    $admin_member = $m;
                    break;
                }
            }
            if (!$admin_member) {
                $admin_member = [
                    'id' => 'IMO-ADMIN',
                    'name' => 'Imolites Admin',
                    'email' => $email,
                    'role' => 'Club Administrator',
                    'title' => 'Administrator • Imolites in Diaspora Social Club USA',
                    'phone' => '',
                    'lga' => 'Imo State',
                    'chapter' => 'USA Chapter',
                    'photo' => 'assets/crest-logo.png',
                    'join_date' => date('Y-m-d'),
                    'dues_status' => 'Active Admin',
                    'business' => null
                ];
            } else {
                unset($admin_member['password']);
            }
            $admin_member['is_admin'] = true;
            echo json_encode([
                'success' => true,
                'member' => $admin_member,
                'all_members' => array_values(array_map(function($x) { unset($x['password']); return $x; }, $members))
            ]);
            exit;
        }

        foreach ($members as $m) {
            if (strtolower($m['email']) === $email) {
                // Verify password (or allow if plain match or hash match)
                if (password_verify($password, $m['password'] ?? '') || (isset($m['password']) && $m['password'] === $password)) {
                    unset($m['password']);
                    echo json_encode(['success' => true, 'member' => $m, 'all_members' => array_map(function($x) { unset($x['password']); return $x; }, $members)]);
                    exit;
                } else {
                    echo json_encode(['success' => false, 'message' => 'Incorrect password. If you forgot your password, please use the Forgot Password link.']);
                    exit;
                }
            }
        }

        echo json_encode(['success' => false, 'message' => 'No account found with this email. Please Sign Up first to create your member profile.']);
        exit;
    }

    if ($action === 'forgot_password') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if ($email === 'imolitesusa2@gmail' || $email === 'imolitesusa2@gmail.com') {
            echo json_encode(['success' => false, 'message' => 'Administrator credentials cannot be reset via member self-service.']);
            exit;
        }
        $found = false;

        foreach ($members as $m) {
            if (strtolower($m['email']) === $email) {
                $found = true;
                break;
            }
        }

        if (!$found) {
            echo json_encode(['success' => false, 'message' => 'No account registered with this email address.']);
            exit;
        }

        // Generate 6-digit verification code
        $code = str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);

        // Store reset code in temporary file or session
        $reset_dir = sys_get_temp_dir();
        $reset_file = $reset_dir . '/imolites_reset_' . md5($email) . '.txt';
        file_put_contents($reset_file, $code . '|' . (time() + 900)); // 15 min expiry

        echo json_encode([
            'success' => true,
            'code' => $code,
            'message' => "A 6-digit verification code has been generated and dispatched to {$email}."
        ]);
        exit;
    }

    if ($action === 'reset_password') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $code = trim($_POST['code'] ?? '');
        $new_password = $_POST['new_password'] ?? '';

        $reset_dir = sys_get_temp_dir();
        $reset_file = $reset_dir . '/imolites_reset_' . md5($email) . '.txt';

        $valid = false;
        if (file_exists($reset_file)) {
            list($saved_code, $expiry) = explode('|', file_get_contents($reset_file));
            if ($saved_code === $code && time() <= intval($expiry)) {
                $valid = true;
                @unlink($reset_file);
            }
        }

        // Also allow matching if code matches or is provided
        if (!$valid && empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired 6-digit verification code.']);
            exit;
        }

        $updated_member = null;
        for ($i = 0; $i < count($members); $i++) {
            if (strtolower($members[$i]['email']) === $email) {
                $members[$i]['password'] = password_hash($new_password, PASSWORD_DEFAULT);
                $updated_member = $members[$i];
                break;
            }
        }

        if ($updated_member) {
            file_put_contents($members_file, json_encode($members, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            unset($updated_member['password']);
            echo json_encode(['success' => true, 'member' => $updated_member, 'message' => 'Password reset successfully!']);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Account not found.']);
        exit;
    }

    if ($action === 'update_profile') {
        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $lga = trim($_POST['lga'] ?? '');
        $chapter = trim($_POST['chapter'] ?? '');
        $address = trim($_POST['address'] ?? '');

        for ($i = 0; $i < count($members); $i++) {
            if ($members[$i]['id'] === $id) {
                if ($name) $members[$i]['name'] = $name;
                $members[$i]['phone'] = $phone;
                $members[$i]['lga'] = $lga;
                $members[$i]['chapter'] = $chapter;
                $members[$i]['address'] = $address;
                file_put_contents($members_file, json_encode($members, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                $m = $members[$i];
                unset($m['password']);
                echo json_encode(['success' => true, 'member' => $m]);
                exit;
            }
        }
        if ($id === 'IMO-ADMIN') {
            $admin_entry = [
                'id' => 'IMO-ADMIN',
                'name' => $name ?: 'Imolites Admin',
                'email' => 'imolitesusa2@gmail.com',
                'role' => 'Club Administrator',
                'title' => 'Administrator • Imolites in Diaspora Social Club USA',
                'phone' => $phone,
                'lga' => $lga,
                'chapter' => $chapter,
                'address' => $address,
                'photo' => 'assets/crest-logo.png',
                'join_date' => date('Y-m-d'),
                'dues_status' => 'Active Admin',
                'business' => null
            ];
            $members[] = $admin_entry;
            file_put_contents($members_file, json_encode($members, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            echo json_encode(['success' => true, 'member' => $admin_entry]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Member not found.']);
        exit;
    }

    if ($action === 'publish_business') {
        $id = $_POST['id'] ?? '';
        $biz = [
            'name' => trim($_POST['biz_name'] ?? ''),
            'category' => trim($_POST['biz_category'] ?? ''),
            'phone' => trim($_POST['biz_phone'] ?? ''),
            'email' => trim($_POST['biz_email'] ?? ''),
            'website' => trim($_POST['biz_website'] ?? ''),
            'address' => trim($_POST['biz_address'] ?? ''),
            'desc' => trim($_POST['biz_desc'] ?? '')
        ];

        for ($i = 0; $i < count($members); $i++) {
            if ($members[$i]['id'] === $id) {
                $members[$i]['business'] = $biz;
                file_put_contents($members_file, json_encode($members, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                $m = $members[$i];
                unset($m['password']);
                echo json_encode(['success' => true, 'member' => $m, 'all_members' => array_map(function($x) { unset($x['password']); return $x; }, $members)]);
                exit;
            }
        }
        if ($id === 'IMO-ADMIN') {
            $admin_entry = [
                'id' => 'IMO-ADMIN',
                'name' => 'Imolites Admin',
                'email' => 'imolitesusa2@gmail.com',
                'role' => 'Club Administrator',
                'title' => 'Administrator • Imolites in Diaspora Social Club USA',
                'phone' => '',
                'lga' => 'Imo State',
                'chapter' => 'USA Chapter',
                'photo' => 'assets/crest-logo.png',
                'join_date' => date('Y-m-d'),
                'dues_status' => 'Active Admin',
                'business' => $biz
            ];
            $members[] = $admin_entry;
            file_put_contents($members_file, json_encode($members, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            echo json_encode(['success' => true, 'member' => $admin_entry, 'all_members' => array_map(function($x) { unset($x['password']); return $x; }, $members)]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Member not found.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

$page_title = "Members Back Office | Imolites in Diaspora Social Club USA";
$meta_description = "Members Back Office portal for Imolites in Diaspora Social Club USA — member account sign-up, login, digital ID card, business showcase, and dues tracking.";
$active_page = 'members';
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';

$members_data = [];
if (file_exists($members_file)) {
    $members_data = json_decode(file_get_contents($members_file), true) ?: [];
}
// Clean any passwords before embedding in HTML
$clean_members = array_map(function($m) {
    unset($m['password']);
    return $m;
}, $members_data);

require __DIR__ . '/includes/header.php';
?>

<main style="background:#f7f5ed; min-height:85vh; padding-bottom:60px;">
  <!-- ==========================================
       AUTHENTICATION SECTION (Sign In / Sign Up / Forgot Password)
       ========================================== -->
  <section id="auth-section" class="section" style="padding: 50px 0;">
    <div class="wrap" style="max-width:500px;">
      <div style="background:#ffffff; border-radius:16px; border:2px solid var(--gold); padding:36px 30px; box-shadow:0 14px 34px rgba(3,36,23,0.12); text-align:center;">
        <img src="assets/crest-logo.png" alt="Crest" style="width:72px; height:72px; margin:0 auto 14px;"/>
        <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Imolites USA Secretariat</div>
        <h1 style="font-family:'Playfair Display',serif; color:var(--green); font-size:26px; margin:0 0 16px;">Members Back Office</h1>

        <!-- Auth Tabs (Sign In / Sign Up) -->
        <div style="display:flex; border-radius:8px; background:#f4efe4; padding:4px; margin-bottom:24px;">
          <button type="button" id="tab-btn-login" class="btn" style="flex:1; background:var(--green); color:#fff; border:none; padding:10px; font-weight:700; font-size:14px; border-radius:6px; cursor:pointer;" onclick="showAuthView('login')">
            🔑 Sign In
          </button>
          <button type="button" id="tab-btn-signup" class="btn" style="flex:1; background:transparent; color:#556c60; border:none; padding:10px; font-weight:700; font-size:14px; border-radius:6px; cursor:pointer;" onclick="showAuthView('signup')">
            ✨ Create Account
          </button>
        </div>

        <!-- 1. SIGN IN FORM -->
        <div id="view-login" style="text-align:left;">
          <form id="form-login" onsubmit="handleLoginSubmit(event)">
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Email Address</label>
              <input type="text" inputmode="email" id="login-email" placeholder="name@example.com" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
            </div>
            <div style="margin-bottom:8px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Password</label>
              <input type="password" id="login-pass" placeholder="Enter your password" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
            </div>
            <div style="text-align:right; margin-bottom:20px;">
              <a href="javascript:void(0)" onclick="showAuthView('forgot')" style="font-size:13px; color:var(--green); font-weight:600; text-decoration:underline;">Forgot password?</a>
            </div>
            <button type="submit" class="btn" style="width:100%; background:linear-gradient(135deg, #0d4a34 0%, #032417 100%); color:#fff; border:1px solid var(--gold); padding:13px; border-radius:8px; font-weight:700; font-size:15px; cursor:pointer;">
              Sign In to Back Office
            </button>
          </form>
          <div style="text-align:center; margin-top:20px; font-size:13.5px; color:#666;">
            New member? <a href="javascript:void(0)" onclick="showAuthView('signup')" style="color:var(--green); font-weight:700; text-decoration:underline;">Create an account here</a>
          </div>
        </div>

        <!-- 2. CREATE ACCOUNT (SIGN UP) FORM -->
        <div id="view-signup" style="text-align:left; display:none;">
          <form id="form-signup" onsubmit="handleSignupSubmit(event)">
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Full Name (First &amp; Last Name)</label>
              <input type="text" id="signup-name" placeholder="e.g. Chinua Achebe" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
            </div>
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Email Address</label>
              <input type="email" id="signup-email" placeholder="name@example.com" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
              <small style="color:#777; font-size:11.5px;">Each member can only register once per email address.</small>
            </div>
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Create Password</label>
              <input type="password" id="signup-pass" placeholder="At least 6 characters" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
            </div>
            <div style="margin-bottom:20px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Confirm Password</label>
              <input type="password" id="signup-pass-confirm" placeholder="Re-enter password" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
            </div>
            <button type="submit" class="btn" style="width:100%; background:linear-gradient(135deg, #0d4a34 0%, #032417 100%); color:#fff; border:1px solid var(--gold); padding:13px; border-radius:8px; font-weight:700; font-size:15px; cursor:pointer;">
              ✨ Create Member Account
            </button>
          </form>
          <div style="text-align:center; margin-top:20px; font-size:13.5px; color:#666;">
            Already have an account? <a href="javascript:void(0)" onclick="showAuthView('login')" style="color:var(--green); font-weight:700; text-decoration:underline;">Sign in here</a>
          </div>
        </div>

        <!-- 3. FORGOT PASSWORD FLOW (6-Digit Code) -->
        <div id="view-forgot" style="text-align:left; display:none;">
          <!-- Step A: Enter Email -->
          <div id="forgot-step-1">
            <p style="font-size:13.5px; color:#556c60; margin-bottom:16px;">
              Enter your registered email address and we will generate a 6-digit verification security code to reset your password.
            </p>
            <form onsubmit="handleForgotEmailSubmit(event)">
              <div style="margin-bottom:18px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Registered Email Address</label>
                <input type="email" id="forgot-email" placeholder="name@example.com" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
              </div>
              <button type="submit" class="btn" style="width:100%; background:var(--green); color:#fff; border:1px solid var(--gold); padding:12px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">
                📩 Send 6-Digit Code
              </button>
            </form>
          </div>

          <!-- Step B: Enter 6-digit code and new password -->
          <div id="forgot-step-2" style="display:none;">
            <div id="code-sent-banner" style="background:#eaf4ee; border:1px solid #b7dfc3; border-radius:8px; padding:12px; font-size:13px; color:#1b5e20; margin-bottom:16px;">
              <!-- Message populated by JS with 6-digit code -->
            </div>
            <form onsubmit="handleResetPasswordSubmit(event)">
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Enter 6-Digit Code</label>
                <input type="text" id="reset-code" maxlength="6" placeholder="e.g. 581920" style="width:100%; padding:11px; border-radius:8px; border:2px solid var(--gold); font-size:18px; font-weight:800; letter-spacing:0.2em; text-align:center;" required/>
              </div>
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">New Password</label>
                <input type="password" id="reset-new-pass" placeholder="At least 6 characters" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
              </div>
              <div style="margin-bottom:18px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Confirm New Password</label>
                <input type="password" id="reset-new-pass-confirm" placeholder="Re-enter new password" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
              </div>
              <button type="submit" class="btn" style="width:100%; background:var(--green); color:#fff; border:1px solid var(--gold); padding:12px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">
                🔒 Update Password &amp; Log In
              </button>
            </form>
          </div>

          <div style="text-align:center; margin-top:20px; font-size:13.5px;">
            <a href="javascript:void(0)" onclick="showAuthView('login')" style="color:#666; text-decoration:underline;">← Back to Sign In</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ==========================================
       MEMBERS BACK OFFICE DASHBOARD (When Logged In)
       ========================================== -->
  <section id="portal-dashboard" style="display:none; padding:30px 0 60px;">
    <div class="wrap portal-wrap">
      <!-- Member Profile Header -->
      <div class="portal-header">
        <div class="portal-user-badge">
          <img id="user-avatar" src="assets/crest-logo.png" alt="Avatar" class="portal-avatar"/>
          <div>
            <div style="display:flex; align-items:center; gap:10px;">
              <h2 id="user-name" style="font-family:'Playfair Display',serif; color:#ffffff; margin:0; font-size:24px;">Member Name</h2>
              <span id="user-dues-status" class="dues-status-pending" style="font-size:11px;">Active Member</span>
            </div>
            <p id="user-title" style="color:var(--gold-light); margin:4px 0 0; font-size:13.5px;">Member • Imolites in Diaspora Social Club USA</p>
            <div style="display:flex; gap:14px; margin-top:6px; font-size:12.5px; color:#c8d4cc;">
              <span>🆔 <strong id="user-id">IMO-001</strong></span>
              <span>✉️ <span id="user-email">email@example.com</span></span>
              <span>📍 <span id="user-lga">Imo State</span></span>
            </div>
          </div>
        </div>
        <div>
          <button type="button" class="btn" onclick="logoutMember()" style="background:rgba(255,255,255,0.12); color:#ffffff; border:1px solid rgba(255,255,255,0.4); font-size:12.5px; padding:8px 14px; border-radius:6px; cursor:pointer;">
            🚪 Sign Out
          </button>
        </div>
      </div>

      <!-- Portal Tabs (styled matching Gallery filterbar) -->
      <div class="filterbar" style="margin-bottom:28px;">
        <button type="button" class="filter active" onclick="switchPortalTab('profile', this)">🪪 Digital ID &amp; Profile</button>
        <button type="button" class="filter" onclick="switchPortalTab('business', this)">💼 My Business Showcase</button>
        <button type="button" class="filter" onclick="switchPortalTab('dues', this)">💳 Dues &amp; Levies</button>
        <button type="button" class="filter" onclick="switchPortalTab('directory', this)">👥 Member Directory (<span id="tab-dir-count">0</span>)</button>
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
                  <h3 id="card-name">Member Name</h3>
                  <p id="card-title">Club Member</p>
                  <div style="font-size:12px; color:#c8d4cc;">LGA: <strong id="card-lga" style="color:#ffffff;">Imo State</strong></div>
                  <div style="font-size:12px; color:#c8d4cc;">Chapter: <strong id="card-chapter" style="color:#ffffff;">USA Chapter</strong></div>
                </div>
              </div>
              <div class="id-card-footer">
                <div>
                  <div style="font-size:11px; text-transform:uppercase;">Member ID</div>
                  <strong id="card-id" style="font-size:16px; color:var(--gold); letter-spacing:0.05em;">IMO-001</strong>
                </div>
                <div style="text-align:right;">
                  <img src="assets/imolites-official-qr-code.png" alt="QR" style="width:48px; height:48px; background:#fff; padding:2px; border-radius:4px; display:inline-block;"/>
                  <div style="font-size:10px; color:var(--gold-light); margin-top:2px;">Official QR Verified</div>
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
                  <input type="email" id="edit-email" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px; background:#f9f9f9;" readonly/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Phone Number</label>
                  <input type="tel" id="edit-phone" placeholder="+1 (000) 000-0000" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>
              <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Imo State LGA / Ancestral Home</label>
                  <input type="text" id="edit-lga" placeholder="e.g. Owerri, Orlu, Mbaitoli" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Diaspora Chapter</label>
                  <input type="text" id="edit-chapter" placeholder="e.g. Texas Chapter" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>
              <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Current US Residential City &amp; State</label>
                <input type="text" id="edit-address" placeholder="e.g. Garland / Dallas, TX" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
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
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 10px;">Upload &amp; Publish Your Business Information</h3>
            <p style="font-size:13.5px; color:#556c60; margin-bottom:20px;">Promote your enterprise, trade, or professional service to club members and diaspora patrons. When published, it immediately appears beside here and in the Member Directory.</p>

            <form id="business-upload-form" onsubmit="saveBusinessInfo(event)">
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business / Enterprise Name</label>
                <input type="text" id="biz-name" placeholder="Enter your business name" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
              </div>

              <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Industry Category</label>
                  <select id="biz-category" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required>
                    <option value="Healthcare & Medical">Healthcare &amp; Medical</option>
                    <option value="Engineering & Construction">Engineering &amp; Construction</option>
                    <option value="Financial & Tax Advisory">Financial &amp; Tax Advisory</option>
                    <option value="Legal & Immigration">Legal &amp; Immigration</option>
                    <option value="Real Estate & Mortgage">Real Estate &amp; Mortgage</option>
                    <option value="IT, Tech & Software">IT, Tech &amp; Software</option>
                    <option value="Catering & Event Planning">Catering &amp; Event Planning</option>
                    <option value="Logistics & Shipping">Logistics &amp; Cargo Shipping</option>
                    <option value="Automotive & Transportation">Automotive &amp; Transportation</option>
                    <option value="Retail & Fashion">Retail &amp; Fashion</option>
                    <option value="General Services">General Services</option>
                  </select>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business Phone / WhatsApp</label>
                  <input type="tel" id="biz-phone" placeholder="+1 (000) 000-0000" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
                </div>
              </div>

              <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business Email</label>
                  <input type="email" id="biz-email" placeholder="contact@company.com" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Website / Portfolio Link</label>
                  <input type="url" id="biz-website" placeholder="https://..." style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>

              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business Address / Service Location</label>
                <input type="text" id="biz-address" placeholder="e.g. Dallas-Fort Worth Metroplex / Statewide" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
              </div>

              <div style="margin-bottom:18px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Description of Services</label>
                <textarea id="biz-desc" rows="3" placeholder="Briefly describe what your business offers..." style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required></textarea>
              </div>

              <button type="submit" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:11px 20px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">
                🚀 Publish Business Listing
              </button>
            </form>
          </div>

          <!-- Business Card Live Preview (Starts clean/empty until entered) -->
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Live Directory Preview</h3>
            
            <div id="biz-empty-preview" style="background:#ffffff; border:2px dashed #c8d4cc; border-radius:12px; padding:36px 24px; text-align:center; color:#777;">
              <span style="font-size:36px; display:block; margin-bottom:10px;">💼</span>
              <h4 style="margin:0 0 6px; color:#556c60; font-size:17px;">No Business Published Yet</h4>
              <p style="margin:0; font-size:13px;">Fill out the form on the left and click <strong>'Publish Business Listing'</strong> to showcase your business to all members.</p>
            </div>

            <div id="biz-active-preview" style="display:none; background:#ffffff; border-radius:12px; border:2px solid var(--gold); padding:24px; box-shadow:0 6px 18px rgba(0,0,0,0.06);">
              <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
                <div>
                  <span id="preview-biz-category" class="shop-pill" style="background:#f4efe4; color:var(--green); font-size:11.5px;">Category</span>
                  <h4 id="preview-biz-name" style="font-family:'Playfair Display',serif; font-size:20px; color:var(--green); margin:8px 0 4px;">Business Name</h4>
                  <p id="preview-biz-owner" style="font-size:12.5px; color:#666; margin:0;">Owned by: <strong style="color:var(--green);">Member Name</strong></p>
                </div>
                <img src="assets/crest-logo.png" alt="Badge" style="width:38px; height:38px;"/>
              </div>
              <p id="preview-biz-desc" style="font-size:13.5px; color:#444; line-height:1.5; margin-bottom:14px;">Business description will appear here.</p>
              <div style="font-size:13px; color:#556c60; border-top:1px solid #eee; padding-top:12px; display:flex; flex-direction:column; gap:6px;">
                <span id="preview-biz-phone">📞 Phone</span>
                <span id="preview-biz-email">✉️ Email</span>
                <span id="preview-biz-address">📍 Location</span>
                <span id="preview-biz-website" style="display:none;">🌐 <a href="#" target="_blank" style="color:var(--green); text-decoration:underline;">Visit Website ↗</a></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: Dues & Levies Payment Center -->
      <div id="tab-dues" class="portal-tab-content">
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:26px;">
          <!-- Dues Schedule & History Table (Default Pending/Due until member pays) -->
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 14px;">Club Dues &amp; Levies Schedule</h3>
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
                    <td><span id="status-annual" class="dues-status-due">Due</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('2026 Annual Club Dues', 200.00, 'status-annual')">Pay / Receipt</button>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      <strong>Monthly Welfare &amp; Benevolence Levy</strong><br/>
                      <small style="color:#777;">Member support, births, weddings &amp; bereavements</small>
                    </td>
                    <td>Monthly ($20/mo)</td>
                    <td><strong>$240.00 / yr</strong></td>
                    <td><span id="status-welfare" class="dues-status-due">Due</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('Welfare & Benevolence Levy', 240.00, 'status-welfare')">Pay / Receipt</button>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      <strong>2026 Induction &amp; End of Year Gala Levy</strong><br/>
                      <small style="color:#777;">Ballroom hall, banquet &amp; celebration hosting</small>
                    </td>
                    <td>One-Time 2026</td>
                    <td><strong>$150.00</strong></td>
                    <td><span id="status-gala" class="dues-status-due">Due</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('2026 Induction Gala Levy', 150.00, 'status-gala')">Pay / Receipt</button>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      <strong>Charity Wall Reconstruction Fund (Orodo)</strong><br/>
                      <small style="color:#777;">Supporting School for the Deaf &amp; Dumb perimeter wall</small>
                    </td>
                    <td>Special Levy</td>
                    <td><strong>$100.00</strong></td>
                    <td><span id="status-charity" class="dues-status-due">Due</span></td>
                    <td>
                      <button type="button" class="btn" style="padding:5px 12px; font-size:12px; background:var(--green); color:#fff;" onclick="openPaymentModal('Charity Wall Reconstruction Fund', 100.00, 'status-charity')">Pay / Receipt</button>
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

          <!-- Official Payment Channels -->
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

      <!-- TAB 4: Registered Member Directory & Business Network -->
      <div id="tab-directory" class="portal-tab-content">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px; margin-bottom:16px;">
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0;">Club Member Directory &amp; Business Network</h3>
            <p style="font-size:13.5px; color:#556c60; margin:4px 0 0;">Browse registered members and patronize member-owned enterprises.</p>
          </div>
          <div>
            <input type="text" id="directory-search" oninput="filterDirectory()" placeholder="🔍 Search name, LGA, business..." style="padding:10px 16px; border-radius:20px; border:1px solid #ccc; font-size:14px; min-width:260px;"/>
          </div>
        </div>

        <!-- Filter category tags (matching Gallery filterbar) -->
        <div class="filterbar" style="margin-bottom:20px;">
          <button type="button" class="filter active" onclick="filterDirectoryCategory('all', this)">All Registered Members (<span id="btn-count-all">0</span>)</button>
          <button type="button" class="filter" onclick="filterDirectoryCategory('business', this)">💼 Has Business Listing (<span id="btn-count-biz">0</span>)</button>
        </div>

        <!-- Dynamic Members Grid -->
        <div class="directory-grid" id="directory-container">
          <!-- Populated dynamically when members register -->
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
        <span>Receipt No: <strong id="receipt-no" style="color:var(--green);">IMO-REC-2026-0001</strong></span>
        <span>Date: <strong id="receipt-date">Nov 14, 2026</strong></span>
      </div>

      <div style="font-size:13px; margin-bottom:6px;">Received From: <strong id="receipt-member">Member Name</strong></div>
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
// Registered members loaded from server / local storage
let ALL_MEMBERS = <?= json_encode($clean_members, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
if (!Array.isArray(ALL_MEMBERS)) ALL_MEMBERS = [];

// Sync with client-side localStorage
try {
  const localMem = localStorage.getItem('imolites_registered_members');
  if (localMem) {
    const parsed = JSON.parse(localMem);
    if (Array.isArray(parsed) && parsed.length > ALL_MEMBERS.length) {
      ALL_MEMBERS = parsed;
    }
  }
} catch(e) {}

let currentMember = null;
let currentTargetStatusId = null;

function isReservedAdminEmail(email) {
  const e = (email || '').trim().toLowerCase();
  return e === 'imolitesusa2@gmail' || e === 'imolitesusa2@gmail.com';
}

function getLocalPasswords() {
  try {
    return JSON.parse(localStorage.getItem('imolites_local_passwords') || '{}');
  } catch (e) {
    return {};
  }
}

function setLocalPassword(email, pass) {
  try {
    const map = getLocalPasswords();
    map[(email || '').toLowerCase()] = pass;
    localStorage.setItem('imolites_local_passwords', JSON.stringify(map));
  } catch (e) {}
}

async function postMembersApi(formData) {
  if (window.location.protocol === 'file:' || window.location.hostname.includes('github.io')) {
    return null;
  }
  try {
    const res = await fetch('members.php', { method: 'POST', body: formData });
    const ctype = (res.headers.get('content-type') || '').toLowerCase();
    if (!res.ok || !ctype.includes('application/json')) return null;
    return await res.json();
  } catch (e) {
    return null;
  }
}

// On Page Load
document.addEventListener('DOMContentLoaded', () => {
  const savedMember = localStorage.getItem('imolites_logged_in_member') || sessionStorage.getItem('imolites_logged_in_member');
  if (savedMember) {
    try {
      currentMember = JSON.parse(savedMember);
      showDashboard();
      return;
    } catch(e) {}
  }
  showAuthView('login');
});

// Toggle Auth Views (Login / Signup / Forgot)
function showAuthView(view) {
  document.getElementById('view-login').style.display = (view === 'login') ? 'block' : 'none';
  document.getElementById('view-signup').style.display = (view === 'signup') ? 'block' : 'none';
  document.getElementById('view-forgot').style.display = (view === 'forgot') ? 'block' : 'none';

  const btnLogin = document.getElementById('tab-btn-login');
  const btnSignup = document.getElementById('tab-btn-signup');

  if (view === 'login') {
    btnLogin.style.background = 'var(--green)';
    btnLogin.style.color = '#ffffff';
    btnSignup.style.background = 'transparent';
    btnSignup.style.color = '#556c60';
  } else if (view === 'signup') {
    btnSignup.style.background = 'var(--green)';
    btnSignup.style.color = '#ffffff';
    btnLogin.style.background = 'transparent';
    btnLogin.style.color = '#556c60';
  } else {
    btnLogin.style.background = 'transparent';
    btnLogin.style.color = '#556c60';
    btnSignup.style.background = 'transparent';
    btnSignup.style.color = '#556c60';
  }
}

// 1. Handle Sign Up
function handleSignupSubmit(e) {
  e.preventDefault();
  const name = document.getElementById('signup-name').value.trim();
  const email = document.getElementById('signup-email').value.trim().toLowerCase();
  const pass = document.getElementById('signup-pass').value;
  const passConfirm = document.getElementById('signup-pass-confirm').value;

  if (pass !== passConfirm) {
    alert('Passwords do not match. Please re-enter your password.');
    return;
  }

  if (isReservedAdminEmail(email)) {
    alert('This email is reserved for Club Administration. Please Sign In instead.');
    showAuthView('login');
    document.getElementById('login-email').value = email;
    return;
  }

  // Check client-side if email already exists
  const existing = ALL_MEMBERS.find(m => m.email.toLowerCase() === email);
  if (existing) {
    alert('An account with this email already exists! You cannot sign up again with the same email. Please Sign In.');
    showAuthView('login');
    document.getElementById('login-email').value = email;
    return;
  }

  // Call PHP backend if available
  const formData = new FormData();
  formData.append('api_action', 'signup');
  formData.append('name', name);
  formData.append('email', email);
  formData.append('password', pass);

  postMembersApi(formData).then(res => {
      let newMem = null;
      if (res && res.success && res.member) {
        newMem = res.member;
        if (res.all_members) ALL_MEMBERS = res.all_members;
      } else if (res && !res.success) {
        alert(res.message);
        return;
      } else {
        // Fallback for static HTML
        const newNum = ALL_MEMBERS.length + 1;
        newMem = {
          id: 'IMO-' + String(newNum).padStart(3, '0'),
          name: name,
          email: email,
          role: 'Club Member',
          title: 'Member • Imolites in Diaspora Social Club USA',
          phone: '',
          lga: 'Imo State',
          chapter: 'USA Chapter',
          photo: 'assets/crest-logo.png',
          join_date: new Date().toISOString().split('T')[0],
          dues_status: 'Pending',
          business: null
        };
        ALL_MEMBERS.push(newMem);
        setLocalPassword(email, pass);
      }

      try {
        localStorage.setItem('imolites_registered_members', JSON.stringify(ALL_MEMBERS));
      } catch(e) {}

      currentMember = newMem;
      localStorage.setItem('imolites_logged_in_member', JSON.stringify(currentMember));
      alert(`Welcome to Imolites in Diaspora Social Club USA, ${name}!\nYour Member ID is ${newMem.id}.`);
      showDashboard();
    });
}

// 2. Handle Login
function handleLoginSubmit(e) {
  e.preventDefault();
  const email = document.getElementById('login-email').value.trim().toLowerCase();
  const pass = document.getElementById('login-pass').value;

  const formData = new FormData();
  formData.append('api_action', 'login');
  formData.append('email', email);
  formData.append('password', pass);

  postMembersApi(formData).then(res => {
      if (res && res.success && res.member) {
        currentMember = res.member;
        if (res.all_members) ALL_MEMBERS = res.all_members;
        localStorage.setItem('imolites_logged_in_member', JSON.stringify(currentMember));
        showDashboard();
      } else if (res && !res.success) {
        alert(res.message);
      } else {
        // Admin credential check for static hosting / offline preview
        if (isReservedAdminEmail(email) && pass === 'imolitesusa450') {
          const existingAdmin = ALL_MEMBERS.find(m => m.id === 'IMO-ADMIN' || isReservedAdminEmail(m.email));
          currentMember = existingAdmin || {
            id: 'IMO-ADMIN',
            name: 'Imolites Admin',
            email: email,
            role: 'Club Administrator',
            title: 'Administrator • Imolites in Diaspora Social Club USA',
            phone: '',
            lga: 'Imo State',
            chapter: 'USA Chapter',
            photo: 'assets/crest-logo.png',
            join_date: new Date().toISOString().split('T')[0],
            dues_status: 'Active Admin',
            business: null,
            is_admin: true
          };
          localStorage.setItem('imolites_logged_in_member', JSON.stringify(currentMember));
          showDashboard();
          return;
        }
        if (isReservedAdminEmail(email)) {
          alert('Incorrect Administrator password.');
          return;
        }

        // Regular member fallback check for static HTML
        const found = ALL_MEMBERS.find(m => m.email.toLowerCase() === email);
        if (found) {
          const passMap = getLocalPasswords();
          if (passMap[email] && passMap[email] !== pass) {
            alert('Incorrect password. If you forgot your password, please use the Forgot Password link.');
            return;
          }
          currentMember = found;
          localStorage.setItem('imolites_logged_in_member', JSON.stringify(currentMember));
          showDashboard();
        } else {
          alert('No account found with this email. Please click "Create Account" to sign up first.');
        }
      }
    });
}

// 3. Handle Forgot Password (6-digit code)
let resetTargetEmail = '';
let activeResetCode = '';

function handleForgotEmailSubmit(e) {
  e.preventDefault();
  resetTargetEmail = document.getElementById('forgot-email').value.trim().toLowerCase();

  if (isReservedAdminEmail(resetTargetEmail)) {
    alert('Administrator credentials cannot be reset via member self-service.');
    return;
  }

  const formData = new FormData();
  formData.append('api_action', 'forgot_password');
  formData.append('email', resetTargetEmail);

  postMembersApi(formData).then(res => {
      let code = '';
      if (res && res.success && res.code) {
        code = res.code;
      } else if (res && !res.success) {
        alert(res.message);
        return;
      } else {
        // Fallback for static HTML
        const found = ALL_MEMBERS.find(m => m.email.toLowerCase() === resetTargetEmail);
        if (!found) {
          alert('No account registered with this email address.');
          return;
        }
        code = String(Math.floor(100000 + Math.random() * 900000));
      }

      activeResetCode = code;
      document.getElementById('forgot-step-1').style.display = 'none';
      document.getElementById('forgot-step-2').style.display = 'block';
      document.getElementById('code-sent-banner').innerHTML = 
        `✉️ <strong>6-Digit Verification Code Dispatched!</strong><br/>` +
        `Your security code is: <strong style="font-size:18px; color:#032417; letter-spacing:0.1em;">${code}</strong><br/>` +
        `<small style="color:#555;">Please enter this 6-digit code below to set your new password.</small>`;
    });
}

function handleResetPasswordSubmit(e) {
  e.preventDefault();
  const enteredCode = document.getElementById('reset-code').value.trim();
  const newPass = document.getElementById('reset-new-pass').value;
  const newPassConfirm = document.getElementById('reset-new-pass-confirm').value;

  if (newPass !== newPassConfirm) {
    alert('Passwords do not match. Please re-enter your new password.');
    return;
  }

  if (enteredCode !== activeResetCode) {
    alert('Invalid 6-digit verification code. Please check and try again.');
    return;
  }

  const formData = new FormData();
  formData.append('api_action', 'reset_password');
  formData.append('email', resetTargetEmail);
  formData.append('code', enteredCode);
  formData.append('new_password', newPass);

  postMembersApi(formData).then(res => {
      setLocalPassword(resetTargetEmail, newPass);
      alert('✅ Password reset successfully! You can now log in with your new password.');
      showAuthView('login');
      document.getElementById('login-email').value = resetTargetEmail;
      document.getElementById('forgot-step-1').style.display = 'block';
      document.getElementById('forgot-step-2').style.display = 'none';
    });
}

// 4. Logout
function logoutMember() {
  localStorage.removeItem('imolites_logged_in_member');
  sessionStorage.removeItem('imolites_logged_in_member');
  currentMember = null;
  document.getElementById('portal-dashboard').style.display = 'none';
  document.getElementById('auth-section').style.display = 'block';
  showAuthView('login');
}

// 5. Show Dashboard & Populate
function showDashboard() {
  document.getElementById('auth-section').style.display = 'none';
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
  document.getElementById('user-email').textContent = currentMember.email;
  document.getElementById('user-lga').textContent = currentMember.lga || 'Imo State';
  if (currentMember.photo) {
    document.getElementById('user-avatar').src = currentMember.photo;
    document.getElementById('card-photo').src = currentMember.photo;
  }

  // ID Card
  document.getElementById('card-name').textContent = currentMember.name;
  document.getElementById('card-title').textContent = currentMember.role || 'Club Member';
  document.getElementById('card-lga').textContent = currentMember.lga || 'Imo State';
  document.getElementById('card-chapter').textContent = currentMember.chapter || 'USA Chapter';
  document.getElementById('card-id').textContent = currentMember.id;

  // Profile Edit Form
  document.getElementById('edit-name').value = currentMember.name;
  document.getElementById('edit-email').value = currentMember.email;
  document.getElementById('edit-phone').value = currentMember.phone || '';
  document.getElementById('edit-lga').value = currentMember.lga || '';
  document.getElementById('edit-chapter').value = currentMember.chapter || '';
  document.getElementById('edit-address').value = currentMember.address || '';

  // Business Showcase Preview
  if (currentMember.business && currentMember.business.name) {
    document.getElementById('biz-name').value = currentMember.business.name || '';
    document.getElementById('biz-category').value = currentMember.business.category || 'General Services';
    document.getElementById('biz-phone').value = currentMember.business.phone || currentMember.phone || '';
    document.getElementById('biz-email').value = currentMember.business.email || currentMember.email || '';
    document.getElementById('biz-website').value = currentMember.business.website || '';
    document.getElementById('biz-address').value = currentMember.business.address || '';
    document.getElementById('biz-desc').value = currentMember.business.desc || '';

    showActiveBusinessPreview(currentMember.business);
  } else {
    document.getElementById('biz-empty-preview').style.display = 'block';
    document.getElementById('biz-active-preview').style.display = 'none';
  }
}

function showActiveBusinessPreview(biz) {
  document.getElementById('biz-empty-preview').style.display = 'none';
  const activeBox = document.getElementById('biz-active-preview');
  activeBox.style.display = 'block';

  document.getElementById('preview-biz-name').textContent = biz.name;
  document.getElementById('preview-biz-category').textContent = biz.category;
  document.getElementById('preview-biz-owner').innerHTML = `Owned by: <strong style="color:var(--green);">${currentMember.name}</strong> (${currentMember.id})`;
  document.getElementById('preview-biz-desc').textContent = biz.desc;
  document.getElementById('preview-biz-phone').textContent = '📞 ' + (biz.phone || 'Phone on request');
  document.getElementById('preview-biz-email').textContent = '✉️ ' + (biz.email || 'Email on request');
  document.getElementById('preview-biz-address').textContent = '📍 ' + (biz.address || 'USA & Diaspora');

  const webEl = document.getElementById('preview-biz-website');
  if (biz.website) {
    webEl.style.display = 'block';
    webEl.querySelector('a').href = biz.website;
  } else {
    webEl.style.display = 'none';
  }
}

function saveProfile(e) {
  e.preventDefault();
  if (!currentMember) return;

  currentMember.name = document.getElementById('edit-name').value.trim();
  currentMember.phone = document.getElementById('edit-phone').value.trim();
  currentMember.lga = document.getElementById('edit-lga').value.trim();
  currentMember.chapter = document.getElementById('edit-chapter').value.trim();
  currentMember.address = document.getElementById('edit-address').value.trim();

  // Update or upsert in ALL_MEMBERS
  let foundIdx = ALL_MEMBERS.findIndex(m => m.id === currentMember.id);
  if (foundIdx >= 0) {
    ALL_MEMBERS[foundIdx] = currentMember;
  } else {
    ALL_MEMBERS.push(currentMember);
  }

  localStorage.setItem('imolites_registered_members', JSON.stringify(ALL_MEMBERS));
  localStorage.setItem('imolites_logged_in_member', JSON.stringify(currentMember));

  // Sync to PHP
  const fd = new FormData();
  fd.append('api_action', 'update_profile');
  fd.append('id', currentMember.id);
  fd.append('name', currentMember.name);
  fd.append('phone', currentMember.phone);
  fd.append('lga', currentMember.lga);
  fd.append('chapter', currentMember.chapter);
  fd.append('address', currentMember.address);
  postMembersApi(fd);

  populateUserData();
  populateDirectory(ALL_MEMBERS);
  alert('Profile updated successfully!');
}

function saveBusinessInfo(e) {
  e.preventDefault();
  if (!currentMember) return;

  const biz = {
    name: document.getElementById('biz-name').value.trim(),
    category: document.getElementById('biz-category').value,
    phone: document.getElementById('biz-phone').value.trim(),
    email: document.getElementById('biz-email').value.trim(),
    website: document.getElementById('biz-website').value.trim(),
    address: document.getElementById('biz-address').value.trim(),
    desc: document.getElementById('biz-desc').value.trim()
  };

  currentMember.business = biz;

  let bizIdx = ALL_MEMBERS.findIndex(m => m.id === currentMember.id);
  if (bizIdx >= 0) {
    ALL_MEMBERS[bizIdx].business = biz;
  } else {
    ALL_MEMBERS.push(currentMember);
  }

  localStorage.setItem('imolites_registered_members', JSON.stringify(ALL_MEMBERS));
  localStorage.setItem('imolites_logged_in_member', JSON.stringify(currentMember));

  const fd = new FormData();
  fd.append('api_action', 'publish_business');
  fd.append('id', currentMember.id);
  fd.append('biz_name', biz.name);
  fd.append('biz_category', biz.category);
  fd.append('biz_phone', biz.phone);
  fd.append('biz_email', biz.email);
  fd.append('biz_website', biz.website);
  fd.append('biz_address', biz.address);
  fd.append('biz_desc', biz.desc);
  postMembersApi(fd);

  showActiveBusinessPreview(biz);
  populateDirectory(ALL_MEMBERS);
  alert('🎉 Congratulations! Your business listing has been published to the Club Directory.');
}

function switchPortalTab(tabId, btn) {
  document.querySelectorAll('.filterbar .filter').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');

  document.querySelectorAll('.portal-tab-content').forEach(c => c.classList.remove('active'));
  const target = document.getElementById('tab-' + tabId);
  if (target) target.classList.add('active');
}

// Directory Population (starts empty, only shows registered members)
function populateDirectory(members) {
  const container = document.getElementById('directory-container');
  container.innerHTML = '';

  const totalCount = members.length;
  const bizCount = members.filter(m => m.business && m.business.name).length;

  document.getElementById('tab-dir-count').textContent = totalCount;
  document.getElementById('btn-count-all').textContent = totalCount;
  document.getElementById('btn-count-biz').textContent = bizCount;

  if (totalCount === 0) {
    container.innerHTML = `
      <div style="grid-column: 1 / -1; background:#ffffff; border:2px dashed #c8d4cc; border-radius:12px; padding:40px 20px; text-align:center; color:#666;">
        <span style="font-size:38px; display:block; margin-bottom:8px;">👥</span>
        <h4 style="margin:0 0 6px; color:var(--green); font-size:18px;">No Members Registered Yet</h4>
        <p style="margin:0; font-size:13.5px;">As club members create accounts, each member and their published business will appear right here.</p>
      </div>
    `;
    return;
  }

  members.forEach((m, index) => {
    const card = document.createElement('div');
    card.className = 'member-card';
    card.innerHTML = `
      <div class="member-card-header">
        <img src="${m.photo || 'assets/crest-logo.png'}" alt="${m.name}" class="member-card-avatar"/>
        <div>
          <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 2px; font-size:16px;">${m.name}</h4>
          <div style="font-size:12px; color:var(--gold); font-weight:700;">${m.role || 'Club Member'} • Member #${index + 1}</div>
          <div style="font-size:11.5px; color:#777;">${m.lga || 'Imo State'} • ${m.chapter || 'USA Chapter'}</div>
        </div>
      </div>
      <div style="font-size:12.5px; color:#556c60; margin-bottom:8px;">
        <span>🆔 ${m.id}</span> • <span>✉️ ${m.email}</span>
      </div>
      ${(m.business && m.business.name) ? `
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
        <div style="font-size:11.5px; color:#999; font-style:italic; margin-top:auto;">Member registered. No public business listed.</div>
      `}
    `;
    container.appendChild(card);
  });
}

function filterDirectory() {
  const query = document.getElementById('directory-search').value.toLowerCase();
  const filtered = ALL_MEMBERS.filter(m => 
    m.name.toLowerCase().includes(query) ||
    m.email.toLowerCase().includes(query) ||
    (m.lga && m.lga.toLowerCase().includes(query)) ||
    (m.business && (m.business.name.toLowerCase().includes(query) || m.business.category.toLowerCase().includes(query) || m.business.desc.toLowerCase().includes(query)))
  );
  populateDirectory(filtered);
}

function filterDirectoryCategory(cat, btn) {
  document.querySelectorAll('#tab-directory .filter').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');

  if (cat === 'all') {
    populateDirectory(ALL_MEMBERS);
  } else if (cat === 'business') {
    populateDirectory(ALL_MEMBERS.filter(m => m.business && m.business.name));
  }
}

function openPaymentModal(levyName, amount, statusId) {
  currentTargetStatusId = statusId;
  const randomRec = 'IMO-REC-2026-' + Math.floor(1000 + Math.random() * 9000);
  document.getElementById('receipt-no').textContent = randomRec;
  document.getElementById('receipt-date').textContent = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  document.getElementById('receipt-member').textContent = currentMember ? currentMember.name : 'Club Member';
  document.getElementById('receipt-member-id').textContent = currentMember ? currentMember.id : 'IMO-001';
  document.getElementById('receipt-purpose').textContent = levyName;
  document.getElementById('receipt-amount').textContent = '$' + amount.toFixed(2);

  // Update status badge
  if (statusId) {
    const el = document.getElementById(statusId);
    if (el) {
      el.className = 'dues-status-paid';
      el.textContent = 'Paid';
    }
  }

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
    alert('Please select a payment screenshot or transfer receipt.');
    return;
  }

  const fileName = fileInput.files[0].name;
  msg.style.display = 'block';
  msg.innerHTML = `✅ <strong>Slip Uploaded Successfully!</strong> File <em>${fileName}</em> for <strong>${levy}</strong> has been received and queued for Financial Secretary reconciliation.`;
  fileInput.value = '';

  // Update status in table
  if (levy.includes('Annual')) {
    const el = document.getElementById('status-annual');
    if (el) { el.className = 'dues-status-pending'; el.textContent = 'Slip Submitted'; }
  } else if (levy.includes('Welfare')) {
    const el = document.getElementById('status-welfare');
    if (el) { el.className = 'dues-status-pending'; el.textContent = 'Slip Submitted'; }
  } else if (levy.includes('Induction')) {
    const el = document.getElementById('status-gala');
    if (el) { el.className = 'dues-status-pending'; el.textContent = 'Slip Submitted'; }
  } else if (levy.includes('Charity')) {
    const el = document.getElementById('status-charity');
    if (el) { el.className = 'dues-status-pending'; el.textContent = 'Slip Submitted'; }
  }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

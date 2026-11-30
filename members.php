<?php
/**
 * Members Back Office & Membership Portal
 * Imolites in Diaspora Social Club USA
 * Supports: Member Auth, Extended Profiles with Photo Upload, Searchable Directory,
 * Multi-Platform Payments (Card, PayPal, Venmo, Zelle, CashApp, Cash, Check, Bank Wire),
 * Payment History & Receipts, Automated Reminders, Executive Management, RBAC & CSV Reporting.
 */
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$data_dir         = __DIR__ . '/data';
$members_file     = $data_dir . '/members_data.json';
$obligations_file = $data_dir . '/obligations_data.json';
$tx_file          = $data_dir . '/transactions_data.json';
$reminders_file   = $data_dir . '/reminders_data.json';
$resets_file      = $data_dir . '/password_resets.json';

function load_json_array($path, $fallback = []) {
    if (!file_exists($path)) return $fallback;
    $raw = @file_get_contents($path);
    $decoded = $raw ? json_decode($raw, true) : null;
    return is_array($decoded) ? $decoded : $fallback;
}

function save_json_array($path, $data) {
    return @file_put_contents($path, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

function load_json_map($path) {
    if (!file_exists($path)) return [];
    $raw = @file_get_contents($path);
    $decoded = $raw ? json_decode($raw, true) : null;
    return is_array($decoded) ? $decoded : [];
}

function save_json_map($path, $map) {
    return @file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

function generate_unique_member_ref($members) {
    $existing = [];
    foreach ($members as $m) {
        if (!empty($m['id'])) $existing[$m['id']] = true;
    }
    for ($i = 0; $i < 40; $i++) {
        $num = function_exists('random_int') ? random_int(200000, 999999) : mt_rand(200000, 999999);
        if (($num % 1000) === 1) continue;
        $cand = 'IMO-' . $num;
        if (!isset($existing[$cand])) return $cand;
    }
    return 'IMO-' . strtoupper(bin2hex(random_bytes(3)));
}

function normalize_member_businesses(&$m) {
    $list = [];
    if (isset($m['businesses']) && is_array($m['businesses'])) {
        foreach ($m['businesses'] as $b) {
            if (is_array($b) && !empty(trim((string)($b['name'] ?? '')))) {
                if (empty($b['biz_id'])) {
                    $b['biz_id'] = 'BIZ-' . bin2hex(random_bytes(4));
                }
                if (!isset($b['photo'])) $b['photo'] = '';
                $list[] = $b;
            }
        }
    } elseif (isset($m['business']) && is_array($m['business']) && !empty(trim((string)($m['business']['name'] ?? '')))) {
        $b = $m['business'];
        if (empty($b['biz_id'])) $b['biz_id'] = 'BIZ-' . bin2hex(random_bytes(4));
        if (!isset($b['photo'])) $b['photo'] = '';
        $list[] = $b;
    }
    if (count($list) > 2) $list = array_slice($list, 0, 2);
    $m['businesses'] = array_values($list);
    $m['business'] = $m['businesses'][0] ?? null;
}

function default_obligations_list() {
    return [];
}

function is_reserved_admin_email($email) {
    $e = strtolower(trim($email));
    return $e === 'imolitesusa2@gmail' || $e === 'imolitesusa2@gmail.com';
}

function is_exec_role($role) {
    return in_array(strtolower((string)$role), ['admin', 'president', 'financial_secretary', 'treasurer', 'secretary'], true);
}

function role_label_for($role) {
    $map = [
        'admin' => 'Club Administrator',
        'president' => 'Club President',
        'financial_secretary' => 'Financial Secretary',
        'treasurer' => 'Treasurer',
        'secretary' => 'General Secretary',
        'member' => 'Club Member'
    ];
    return $map[strtolower((string)$role)] ?? 'Club Member';
}

function sanitize_member($m) {
    if (!is_array($m)) return null;
    unset($m['password']);
    if (!isset($m['role'])) $m['role'] = 'member';
    if (!isset($m['role_label'])) $m['role_label'] = role_label_for($m['role']);
    if (($m['id'] ?? '') === 'IMO-ADMIN') {
        $m['title'] = 'Imolites Admin • Imolites in Diaspora Social Club USA';
        $m['role_label'] = 'Club Administrator';
    }
    normalize_member_businesses($m);
    return $m;
}

function save_sanitized_image($data_url, $subdir, $prefix) {
    if (!preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,(.+)$/i', $data_url, $matches)) {
        return null;
    }
    $binary = base64_decode($matches[2]);
    if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
        return null;
    }
    if (@getimagesizefromstring($binary) === false) {
        return null;
    }
    $target_dir = __DIR__ . '/uploads/' . $subdir;
    if (!file_exists($target_dir)) {
        @mkdir($target_dir, 0755, true);
    }
    $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.jpg';
    $full_path = $target_dir . '/' . $filename;

    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $im = @imagecreatefromstring($binary);
        if ($im) {
            @imagejpeg($im, $full_path, 86);
            @imagedestroy($im);
            return 'uploads/' . $subdir . '/' . $filename;
        }
    }
    $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
    $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    @file_put_contents($target_dir . '/' . $filename, $binary);
    return 'uploads/' . $subdir . '/' . $filename;
}

function try_send_portal_email($to_email, $subject, $body) {
    if (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) return false;
    $headers = "MIME-Version: 1.0\r\n" .
               "From: Imolites in Diaspora Social Club USA <noreply@imolites.org>\r\n" .
               "Reply-To: payments@imolites.org\r\n" .
               "X-Mailer: Imolites-BackOffice-PHP/" . phpversion() . "\r\n" .
               "Content-Type: text/plain; charset=UTF-8\r\n";
    $sent = @mail($to_email, $subject, $body, $headers, '-f noreply@imolites.org');
    if (!$sent) {
        $sent = @mail($to_email, $subject, $body, $headers);
    }
    return (bool)$sent;
}

function build_portal_payload($current_member, $members, $obligations, $transactions, $reminders) {
    $is_exec = $current_member && is_exec_role($current_member['role'] ?? 'member');
    $clean_members = array_values(array_filter(array_map('sanitize_member', $members)));
    $member_id = $current_member['id'] ?? '';

    $visible_tx = $is_exec ? $transactions : array_values(array_filter($transactions, function($t) use ($member_id) {
        return ($t['member_id'] ?? '') === $member_id;
    }));
    $visible_rem = $is_exec ? $reminders : array_values(array_filter($reminders, function($r) use ($member_id) {
        return ($r['member_id'] ?? '') === $member_id || ($r['member_id'] ?? '') === 'ALL';
    }));

    return [
        'member' => sanitize_member($current_member),
        'all_members' => $clean_members,
        'obligations' => $obligations,
        'transactions' => array_values($visible_tx),
        'reminders' => array_values($visible_rem)
    ];
}

// ======================================================
// BACKEND API HANDLER (POST requests from Portal JS)
// ======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['api_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['api_action'];

    $members      = load_json_array($members_file, []);
    $obligations  = load_json_array($obligations_file, default_obligations_list());
    $transactions = load_json_array($tx_file, []);
    $reminders    = load_json_array($reminders_file, []);

    if ($action === 'signup') {
        $name     = trim($_POST['name'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Please enter your full name, valid email, and password (min 6 characters).']);
            exit;
        }
        if (is_reserved_admin_email($email)) {
            echo json_encode(['success' => false, 'message' => 'This email is reserved for Club Administration. Please Sign In instead.']);
            exit;
        }
        foreach ($members as $m) {
            if (strtolower($m['email'] ?? '') === $email) {
                echo json_encode(['success' => false, 'message' => 'An account with this email already exists. Please Sign In instead.']);
                exit;
            }
        }

        $member_id = generate_unique_member_ref($members);

        $new_member = [
            'id' => $member_id,
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'member',
            'role_label' => 'Club Member',
            'title' => 'Member • Imolites in Diaspora Social Club USA',
            'phone' => '',
            'hometown' => '',
            'lga' => 'Imo State',
            'occupation' => '',
            'chapter' => 'USA Chapter',
            'address' => '',
            'photo' => 'assets/crest-logo.png',
            'join_date' => date('Y-m-d'),
            'status' => 'Active',
            'businesses' => [],
            'business' => null
        ];

        $members[] = $new_member;
        save_json_array($members_file, $members);

        // Automated welcome reminder for outstanding club obligations
        $reminders[] = [
            'id' => 'REM-' . time() . '-' . mt_rand(100, 999),
            'member_id' => $member_id,
            'type' => 'welcome',
            'title' => 'Welcome to Imolites in Diaspora Back Office!',
            'message' => 'Complete your member profile (photo, hometown, LGA & occupation), showcase your business in the directory, and manage dues or donations anytime.',
            'created_at' => date('Y-m-d H:i')
        ];
        save_json_array($reminders_file, $reminders);

        $_SESSION['imolites_member_id'] = $member_id;
        $_SESSION['imolites_member_role'] = 'member';

        echo json_encode(array_merge(['success' => true], build_portal_payload($new_member, $members, $obligations, $transactions, $reminders)));
        exit;
    }

    if ($action === 'login') {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (is_reserved_admin_email($email) && $password === 'imolitesusa450') {
            $admin_member = null;
            foreach ($members as $m) {
                if (($m['id'] ?? '') === 'IMO-ADMIN' || is_reserved_admin_email($m['email'] ?? '')) {
                    $admin_member = $m;
                    break;
                }
            }
            if (!$admin_member) {
                $admin_member = [
                    'id' => 'IMO-ADMIN',
                    'name' => 'Imolites Admin',
                    'email' => $email,
                    'role' => 'admin',
                    'role_label' => 'Club Administrator',
                    'title' => 'Imolites Admin • Imolites in Diaspora Social Club USA',
                    'phone' => '',
                    'hometown' => '',
                    'lga' => 'Imo State',
                    'occupation' => 'Executive Leadership',
                    'chapter' => 'USA Chapter',
                    'address' => '',
                    'photo' => 'assets/crest-logo.png',
                    'join_date' => date('Y-m-d'),
                    'status' => 'Verified Executive'
                ];
            } else {
                $admin_member['role'] = 'admin';
                $admin_member['role_label'] = 'Club Administrator';
            }
            $admin_member['is_admin'] = true;

            $_SESSION['imolites_member_id'] = $admin_member['id'];
            $_SESSION['imolites_member_role'] = 'admin';

            echo json_encode(array_merge(['success' => true], build_portal_payload($admin_member, $members, $obligations, $transactions, $reminders)));
            exit;
        }

        if (is_reserved_admin_email($email)) {
            echo json_encode(['success' => false, 'message' => 'Incorrect Administrator password.']);
            exit;
        }

        foreach ($members as $m) {
            if (strtolower($m['email'] ?? '') === $email) {
                if (password_verify($password, $m['password'] ?? '') || (isset($m['password']) && $m['password'] === $password)) {
                    $_SESSION['imolites_member_id'] = $m['id'];
                    $_SESSION['imolites_member_role'] = $m['role'] ?? 'member';
                    echo json_encode(array_merge(['success' => true], build_portal_payload($m, $members, $obligations, $transactions, $reminders)));
                    exit;
                } else {
                    echo json_encode(['success' => false, 'message' => 'Incorrect password. Use Forgot Password if needed.']);
                    exit;
                }
            }
        }
        echo json_encode(['success' => false, 'message' => 'No account found with this email. Please click Create Account first.']);
        exit;
    }

    if ($action === 'logout') {
        unset($_SESSION['imolites_member_id'], $_SESSION['imolites_member_role']);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'forgot_password') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (is_reserved_admin_email($email)) {
            echo json_encode(['success' => false, 'message' => 'Administrator credentials cannot be reset via member self-service.']);
            exit;
        }
        $target_member = null;
        foreach ($members as $m) {
            if (strtolower($m['email'] ?? '') === $email) {
                $target_member = $m;
                break;
            }
        }
        if (!$target_member) {
            echo json_encode(['success' => false, 'message' => 'No account registered with this email address.']);
            exit;
        }
        $code = str_pad((string)(function_exists('random_int') ? random_int(100000, 999999) : mt_rand(100000, 999999)), 6, '0', STR_PAD_LEFT);
        $resets = load_json_map($resets_file);
        $now = time();
        foreach ($resets as $k => $v) {
            if (!is_array($v) || intval($v['expires'] ?? 0) < $now) {
                unset($resets[$k]);
            }
        }
        $resets[$email] = [
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires' => $now + 900,
            'attempts' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        save_json_map($resets_file, $resets);

        $member_name = $target_member['name'] ?? 'Club Member';
        $email_body = "Hello {$member_name},\n\nYour 6-digit verification code for the Imolites in Diaspora Members Back Office is:\n\n    {$code}\n\nEnter this 6-digit code on the Forgot Password screen to set a new password. This code expires in 15 minutes.\n\nIf you did not request a password reset, please ignore this email.\n\nImolites in Diaspora Social Club USA";
        $mail_sent = try_send_portal_email($email, 'Imolites Back Office — Your 6-Digit Password Reset Code', $email_body);

        if ($mail_sent) {
            echo json_encode([
                'success' => true,
                'mail_sent' => true,
                'message' => "A 6-digit verification code has been sent to {$email}. Please check your Inbox and Spam/Junk folder."
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'mail_sent' => false,
                'code' => $code,
                'message' => "Generated a 6-digit verification code for {$email}. (Server email transport is currently unavailable; use the code displayed below.)"
            ]);
        }
        exit;
    }

    if ($action === 'reset_password') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $code = trim($_POST['code'] ?? '');
        $new_password = $_POST['new_password'] ?? '';

        if (strlen($new_password) < 6) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long.']);
            exit;
        }
        $resets = load_json_map($resets_file);
        $entry = $resets[$email] ?? null;

        if (!is_array($entry) || time() > intval($entry['expires'] ?? 0)) {
            unset($resets[$email]);
            save_json_map($resets_file, $resets);
            echo json_encode(['success' => false, 'message' => 'This 6-digit code has expired or was not found. Please request a new code.']);
            exit;
        }
        $attempts = intval($entry['attempts'] ?? 0);
        if ($attempts >= 5) {
            unset($resets[$email]);
            save_json_map($resets_file, $resets);
            echo json_encode(['success' => false, 'message' => 'Too many incorrect code attempts. Please request a new 6-digit code.']);
            exit;
        }
        if (!preg_match('/^\d{6}$/', $code) || !password_verify($code, $entry['code_hash'] ?? '')) {
            $resets[$email]['attempts'] = $attempts + 1;
            save_json_map($resets_file, $resets);
            $rem = max(0, 5 - ($attempts + 1));
            echo json_encode(['success' => false, 'message' => "Incorrect 6-digit verification code. ({$rem} attempts remaining)"]);
            exit;
        }

        for ($i = 0; $i < count($members); $i++) {
            if (strtolower($members[$i]['email'] ?? '') === $email) {
                $members[$i]['password'] = password_hash($new_password, PASSWORD_DEFAULT);
                save_json_array($members_file, $members);
                unset($resets[$email]);
                save_json_map($resets_file, $resets);
                echo json_encode(['success' => true, 'member' => sanitize_member($members[$i]), 'message' => 'Password updated successfully!']);
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Account not found.']);
        exit;
    }

    // Authenticated session verification
    $sess_id = $_SESSION['imolites_member_id'] ?? ($_POST['session_id'] ?? '');
    $sess_role = $_SESSION['imolites_member_role'] ?? 'member';

    // Re-sync actual role from members file (never trust spoofed role alone)
    if ($sess_id === 'IMO-ADMIN') {
        $sess_role = 'admin';
    } else {
        foreach ($members as $m) {
            if (($m['id'] ?? '') === $sess_id) {
                $sess_role = $m['role'] ?? 'member';
                break;
            }
        }
    }

    if ($action === 'update_profile') {
        $id = $_POST['id'] ?? '';
        if ($id !== $sess_id && !is_exec_role($sess_role)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized profile update.']);
            exit;
        }
        $name       = trim($_POST['name'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $hometown   = trim($_POST['hometown'] ?? '');
        $lga        = trim($_POST['lga'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $chapter    = trim($_POST['chapter'] ?? '');
        $address    = trim($_POST['address'] ?? '');
        $photo_data = $_POST['photo_data'] ?? '';

        $saved_photo = null;
        if (!empty($photo_data)) {
            $saved_photo = save_sanitized_image($photo_data, 'members', 'member_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $id));
        }

        $updated = null;
        for ($i = 0; $i < count($members); $i++) {
            if (($members[$i]['id'] ?? '') === $id) {
                if ($name) $members[$i]['name'] = $name;
                $members[$i]['phone'] = $phone;
                $members[$i]['hometown'] = $hometown;
                $members[$i]['lga'] = $lga;
                $members[$i]['occupation'] = $occupation;
                $members[$i]['chapter'] = $chapter;
                $members[$i]['address'] = $address;
                if ($saved_photo) $members[$i]['photo'] = $saved_photo;
                $updated = $members[$i];
                break;
            }
        }
        if (!$updated && $id === 'IMO-ADMIN') {
            $updated = [
                'id' => 'IMO-ADMIN',
                'name' => $name ?: 'Imolites Admin',
                'email' => 'imolitesusa2@gmail.com',
                'role' => 'admin',
                'role_label' => 'Club Administrator',
                'title' => 'Imolites Admin • Imolites in Diaspora Social Club USA',
                'phone' => $phone,
                'hometown' => $hometown,
                'lga' => $lga ?: 'Imo State',
                'occupation' => $occupation ?: 'Executive Leadership',
                'chapter' => $chapter ?: 'USA Chapter',
                'address' => $address,
                'photo' => $saved_photo ?: 'assets/crest-logo.png',
                'join_date' => date('Y-m-d'),
                'status' => 'Verified Executive',
                'business' => null
            ];
            $members[] = $updated;
        }
        if ($updated) {
            save_json_array($members_file, $members);
            echo json_encode(['success' => true, 'member' => sanitize_member($updated), 'all_members' => array_values(array_map('sanitize_member', $members))]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Member not found.']);
        exit;
    }

    if ($action === 'publish_business') {
        $id = $_POST['id'] ?? '';
        if ($id !== $sess_id && !is_exec_role($sess_role)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
            exit;
        }
        $biz_id   = trim($_POST['biz_id'] ?? '');
        $biz_name = trim($_POST['biz_name'] ?? '');
        $biz_cat  = trim($_POST['biz_category'] ?? 'General Services');
        $biz_ph   = trim($_POST['biz_phone'] ?? '');
        $biz_em   = trim($_POST['biz_email'] ?? '');
        $biz_addr = trim($_POST['biz_address'] ?? '');
        $biz_desc = trim($_POST['biz_desc'] ?? '');
        if ($biz_name === '' || $biz_ph === '' || $biz_desc === '') {
            echo json_encode(['success' => false, 'message' => 'Please enter Business Name, Phone, and Description.']);
            exit;
        }

        $biz_website = trim($_POST['biz_website'] ?? '');
        if ($biz_website !== '' && !preg_match('/^https?:\/\//i', $biz_website)) {
            $biz_website = 'https://' . $biz_website;
        }

        $saved_biz_photo = null;
        $biz_photo_data = $_POST['biz_photo_data'] ?? '';
        if (!empty($biz_photo_data)) {
            $saved_biz_photo = save_sanitized_image($biz_photo_data, 'businesses', 'biz_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $id));
        }
        $remove_biz_photo = ($_POST['remove_biz_photo'] ?? '') === '1';

        $target_idx = -1;
        for ($i = 0; $i < count($members); $i++) {
            if (($members[$i]['id'] ?? '') === $id) {
                $target_idx = $i;
                break;
            }
        }
        if ($target_idx === -1 && $id === 'IMO-ADMIN') {
            $members[] = [
                'id' => 'IMO-ADMIN',
                'name' => 'Imolites Admin',
                'email' => 'imolitesusa2@gmail.com',
                'role' => 'admin',
                'role_label' => 'Club Administrator',
                'title' => 'Imolites Admin • Imolites in Diaspora Social Club USA',
                'phone' => '',
                'hometown' => '',
                'lga' => 'Imo State',
                'occupation' => 'Executive Leadership',
                'chapter' => 'USA Chapter',
                'address' => '',
                'photo' => 'assets/crest-logo.png',
                'join_date' => date('Y-m-d'),
                'status' => 'Verified Executive',
                'businesses' => [],
                'business' => null
            ];
            $target_idx = count($members) - 1;
        }
        if ($target_idx === -1) {
            echo json_encode(['success' => false, 'message' => 'Member not found.']);
            exit;
        }

        normalize_member_businesses($members[$target_idx]);
        $biz_list = $members[$target_idx]['businesses'];

        $existing_idx = -1;
        if ($biz_id !== '') {
            for ($j = 0; $j < count($biz_list); $j++) {
                if (($biz_list[$j]['biz_id'] ?? '') === $biz_id) {
                    $existing_idx = $j;
                    break;
                }
            }
        }

        if ($existing_idx === -1 && count($biz_list) >= 2) {
            echo json_encode(['success' => false, 'message' => 'Limit reached: Each member can only list a maximum of 2 businesses. Please edit or delete an existing listing first.']);
            exit;
        }

        $prev_photo = ($existing_idx >= 0) ? ($biz_list[$existing_idx]['photo'] ?? '') : '';
        $final_photo = $saved_biz_photo ?: ($remove_biz_photo ? '' : $prev_photo);

        $entry = [
            'biz_id' => ($existing_idx >= 0) ? $biz_list[$existing_idx]['biz_id'] : ('BIZ-' . bin2hex(random_bytes(4))),
            'name' => $biz_name,
            'category' => $biz_cat,
            'phone' => $biz_ph,
            'email' => $biz_em,
            'website' => $biz_website,
            'address' => $biz_addr,
            'desc' => $biz_desc,
            'photo' => $final_photo,
            'updated_at' => date('Y-m-d H:i')
        ];

        if ($existing_idx >= 0) {
            $biz_list[$existing_idx] = $entry;
        } else {
            $biz_list[] = $entry;
        }

        $members[$target_idx]['businesses'] = array_values($biz_list);
        $members[$target_idx]['business'] = $members[$target_idx]['businesses'][0] ?? null;

        save_json_array($members_file, $members);
        echo json_encode([
            'success' => true,
            'member' => sanitize_member($members[$target_idx]),
            'all_members' => array_values(array_map('sanitize_member', $members))
        ]);
        exit;
    }

    if ($action === 'delete_business') {
        $id = $_POST['id'] ?? '';
        $biz_id = trim($_POST['biz_id'] ?? '');
        if ($id !== $sess_id && !is_exec_role($sess_role)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
            exit;
        }
        for ($i = 0; $i < count($members); $i++) {
            if (($members[$i]['id'] ?? '') === $id) {
                normalize_member_businesses($members[$i]);
                $next = [];
                foreach ($members[$i]['businesses'] as $b) {
                    if (($b['biz_id'] ?? '') === $biz_id) {
                        $p = $b['photo'] ?? '';
                        if ($p && strpos($p, 'uploads/businesses/') === 0 && file_exists(__DIR__ . '/' . $p)) {
                            @unlink(__DIR__ . '/' . $p);
                        }
                        continue;
                    }
                    $next[] = $b;
                }
                $members[$i]['businesses'] = array_values($next);
                $members[$i]['business'] = $members[$i]['businesses'][0] ?? null;
                save_json_array($members_file, $members);
                echo json_encode([
                    'success' => true,
                    'member' => sanitize_member($members[$i]),
                    'all_members' => array_values(array_map('sanitize_member', $members))
                ]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Member not found.']);
        exit;
    }

    if ($action === 'record_payment') {
        $member_id   = trim($_POST['member_id'] ?? $sess_id);
        $member_name = trim($_POST['member_name'] ?? 'Club Member');
        $member_email= trim($_POST['member_email'] ?? '');
        $obl_id      = trim($_POST['obligation_id'] ?? 'CUSTOM');
        $obl_title   = trim($_POST['obligation_title'] ?? 'Club Payment');
        $category    = trim($_POST['category'] ?? 'Dues');
        $amount      = floatval($_POST['amount'] ?? 0);
        $method      = trim($_POST['method'] ?? 'Credit / Debit Card');
        $reference   = trim($_POST['reference'] ?? '');
        $notes       = trim($_POST['notes'] ?? '');
        $proof_data  = $_POST['proof_data'] ?? '';

        if ($amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Payment amount must be greater than $0.00.']);
            exit;
        }

        $saved_proof = null;
        if (!empty($proof_data)) {
            $saved_proof = save_sanitized_image($proof_data, 'slips', 'slip_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $member_id));
        }

        // Digital card gateway auto-confirms; manual offline claims & slips enter verification queue
        $instant_methods = ['Credit / Debit Card', 'PayPal', 'Venmo'];
        $is_instant = in_array($method, $instant_methods, true) && !empty($reference);
        $status = $is_instant ? 'Paid' : 'Pending Verification';

        $receipt_no = 'IMO-REC-' . date('Y') . '-' . str_pad(count($transactions) + 1, 4, '0', STR_PAD_LEFT);
        $tx = [
            'tx_id' => 'TXN-' . date('Ymd') . '-' . mt_rand(1000, 9999),
            'receipt_no' => $receipt_no,
            'member_id' => $member_id,
            'member_name' => $member_name,
            'member_email' => $member_email,
            'obligation_id' => $obl_id,
            'obligation_title' => $obl_title,
            'category' => $category,
            'amount' => round($amount, 2),
            'method' => $method,
            'reference' => $reference ?: 'Online Portal Submission',
            'proof_image' => $saved_proof,
            'status' => $status,
            'recorded_by' => $member_id,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s')
        ];

        array_unshift($transactions, $tx);
        save_json_array($tx_file, $transactions);

        // Automated Payment Confirmation Notification
        $conf_msg = ($status === 'Paid')
            ? "Payment confirmed! \${$tx['amount']} for {$obl_title} via {$method}. Official Receipt: {$receipt_no}."
            : "Payment proof received for \${$tx['amount']} ({$obl_title} via {$method}). Pending Financial Secretary verification.";
        $reminders[] = [
            'id' => 'CONF-' . time() . '-' . mt_rand(100, 999),
            'member_id' => $member_id,
            'type' => 'confirmation',
            'title' => ($status === 'Paid') ? "Payment Confirmed ({$receipt_no})" : "Payment Submitted for Verification",
            'message' => $conf_msg,
            'created_at' => date('Y-m-d H:i')
        ];
        save_json_array($reminders_file, $reminders);

        if ($member_email) {
            try_send_portal_email($member_email, "Imolites USA — {$obl_title} Payment Confirmation ({$receipt_no})", "Dear {$member_name},\n\n{$conf_msg}\n\nThank you for supporting Imolites in Diaspora Social Club USA.");
        }

        $is_exec = is_exec_role($sess_role);
        echo json_encode([
            'success' => true,
            'transaction' => $tx,
            'transactions' => $is_exec ? $transactions : array_values(array_filter($transactions, function($t) use ($member_id) { return ($t['member_id'] ?? '') === $member_id; })),
            'reminders' => $is_exec ? $reminders : array_values(array_filter($reminders, function($r) use ($member_id) { return ($r['member_id'] ?? '') === $member_id || ($r['member_id'] ?? '') === 'ALL'; }))
        ]);
        exit;
    }

    // ======================================================
    // ROLE-BASED EXECUTIVE / ADMIN ENDPOINTS
    // ======================================================
    if (strpos($action, 'admin_') === 0) {
        if (!is_exec_role($sess_role)) {
            echo json_encode(['success' => false, 'message' => 'Access denied: Authorized Executives only.']);
            exit;
        }

        if ($action === 'admin_verify_tx') {
            $tx_id = $_POST['tx_id'] ?? '';
            $decision = ($_POST['decision'] ?? 'Paid') === 'Rejected' ? 'Rejected' : 'Paid';
            $target_tx = null;

            for ($i = 0; $i < count($transactions); $i++) {
                if (($transactions[$i]['tx_id'] ?? '') === $tx_id) {
                    $transactions[$i]['status'] = $decision;
                    $transactions[$i]['verified_by'] = $sess_id;
                    $transactions[$i]['verified_at'] = date('Y-m-d H:i:s');
                    $target_tx = $transactions[$i];
                    break;
                }
            }

            if ($target_tx) {
                save_json_array($tx_file, $transactions);
                $msg = ($decision === 'Paid')
                    ? "Verified & Approved! Your \${$target_tx['amount']} payment for {$target_tx['obligation_title']} ({$target_tx['method']}) has been credited. Receipt: {$target_tx['receipt_no']}."
                    : "Payment submission ({$target_tx['receipt_no']}) for {$target_tx['obligation_title']} could not be verified. Please contact the Financial Secretary.";
                $reminders[] = [
                    'id' => 'VER-' . time() . '-' . mt_rand(100, 999),
                    'member_id' => $target_tx['member_id'],
                    'type' => 'confirmation',
                    'title' => ($decision === 'Paid') ? "Payment Verified ({$target_tx['receipt_no']})" : "Payment Review Notice",
                    'message' => $msg,
                    'created_at' => date('Y-m-d H:i')
                ];
                save_json_array($reminders_file, $reminders);
                if (!empty($target_tx['member_email'])) {
                    try_send_portal_email($target_tx['member_email'], "Imolites USA — {$target_tx['obligation_title']} Update", $msg);
                }
                echo json_encode(['success' => true, 'transactions' => $transactions, 'reminders' => $reminders]);
                exit;
            }
            echo json_encode(['success' => false, 'message' => 'Transaction not found.']);
            exit;
        }

        if ($action === 'admin_record_manual') {
            $target_id   = trim($_POST['member_id'] ?? '');
            $obl_id      = trim($_POST['obligation_id'] ?? 'CUSTOM');
            $obl_title   = trim($_POST['obligation_title'] ?? 'Manual Payment');
            $category    = trim($_POST['category'] ?? 'Dues');
            $amount      = floatval($_POST['amount'] ?? 0);
            $method      = trim($_POST['method'] ?? 'Cash');
            $reference   = trim($_POST['reference'] ?? 'Executive Desk Entry');
            $notes       = trim($_POST['notes'] ?? '');

            $target_mem = null;
            foreach ($members as $m) {
                if (($m['id'] ?? '') === $target_id) { $target_mem = $m; break; }
            }
            if (!$target_mem || $amount <= 0) {
                echo json_encode(['success' => false, 'message' => 'Select a valid registered member and enter amount > $0.']);
                exit;
            }

            $receipt_no = 'IMO-REC-' . date('Y') . '-' . str_pad(count($transactions) + 1, 4, '0', STR_PAD_LEFT);
            $tx = [
                'tx_id' => 'TXN-' . date('Ymd') . '-' . mt_rand(1000, 9999),
                'receipt_no' => $receipt_no,
                'member_id' => $target_mem['id'],
                'member_name' => $target_mem['name'],
                'member_email' => $target_mem['email'],
                'obligation_id' => $obl_id,
                'obligation_title' => $obl_title,
                'category' => $category,
                'amount' => round($amount, 2),
                'method' => $method,
                'reference' => $reference,
                'proof_image' => null,
                'status' => 'Paid',
                'recorded_by' => $sess_id,
                'notes' => $notes,
                'created_at' => date('Y-m-d H:i:s')
            ];

            array_unshift($transactions, $tx);
            save_json_array($tx_file, $transactions);

            $msg = "Official payment recorded by Executive Treasury: \${$tx['amount']} for {$obl_title} via {$method} (Ref: {$reference}). Receipt: {$receipt_no}.";
            $reminders[] = [
                'id' => 'MAN-' . time() . '-' . mt_rand(100, 999),
                'member_id' => $target_mem['id'],
                'type' => 'confirmation',
                'title' => "Manual Payment Credited ({$receipt_no})",
                'message' => $msg,
                'created_at' => date('Y-m-d H:i')
            ];
            save_json_array($reminders_file, $reminders);

            if (!empty($target_mem['email'])) {
                try_send_portal_email($target_mem['email'], "Imolites USA Receipt ({$receipt_no})", $msg);
            }

            echo json_encode(['success' => true, 'transaction' => $tx, 'transactions' => $transactions, 'reminders' => $reminders]);
            exit;
        }

        if ($action === 'admin_add_obligation') {
            $title    = trim($_POST['title'] ?? '');
            $type     = trim($_POST['type'] ?? 'Levy');
            $period   = trim($_POST['period'] ?? '2026');
            $amount   = floatval($_POST['amount'] ?? 0);
            $due_date = trim($_POST['due_date'] ?? date('Y-12-31'));
            $desc     = trim($_POST['desc'] ?? '');

            if (empty($title) || $amount <= 0) {
                echo json_encode(['success' => false, 'message' => 'Provide an obligation title and valid amount.']);
                exit;
            }
            $obligations[] = [
                'id' => 'OBL-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $type), 0, 5)) . '-' . mt_rand(100, 999),
                'title' => $title,
                'type' => $type,
                'period' => $period,
                'amount' => round($amount, 2),
                'due_date' => $due_date,
                'desc' => $desc
            ];
            save_json_array($obligations_file, $obligations);
            echo json_encode(['success' => true, 'obligations' => $obligations]);
            exit;
        }

        if ($action === 'admin_set_role') {
            if (!in_array($sess_role, ['admin', 'president'], true)) {
                echo json_encode(['success' => false, 'message' => 'Only President or System Admin can change member roles.']);
                exit;
            }
            $target_id = $_POST['member_id'] ?? '';
            $new_role  = strtolower(trim($_POST['role'] ?? 'member'));
            if (!in_array($new_role, ['member', 'secretary', 'treasurer', 'financial_secretary', 'president', 'admin'], true)) {
                $new_role = 'member';
            }
            for ($i = 0; $i < count($members); $i++) {
                if (($members[$i]['id'] ?? '') === $target_id) {
                    $members[$i]['role'] = $new_role;
                    $members[$i]['role_label'] = role_label_for($new_role);
                    save_json_array($members_file, $members);
                    echo json_encode(['success' => true, 'all_members' => array_values(array_map('sanitize_member', $members))]);
                    exit;
                }
            }
            echo json_encode(['success' => false, 'message' => 'Member not found.']);
            exit;
        }

        if ($action === 'admin_send_reminder') {
            $target_id = $_POST['member_id'] ?? 'ALL';
            $custom_msg = trim($_POST['message'] ?? 'Reminder: You have an outstanding balance in your Imolites Club account. Please review your Dues & Levies tab to pay online or upload your transfer slip.');

            $count = 0;
            foreach ($members as $m) {
                if ($target_id !== 'ALL' && ($m['id'] ?? '') !== $target_id) continue;
                $reminders[] = [
                    'id' => 'REM-' . time() . '-' . mt_rand(100, 999),
                    'member_id' => $m['id'],
                    'type' => 'reminder',
                    'title' => 'Outstanding Balance Reminder',
                    'message' => $custom_msg,
                    'created_at' => date('Y-m-d H:i')
                ];
                if (!empty($m['email'])) {
                    try_send_portal_email($m['email'], 'Imolites in Diaspora — Outstanding Balance Reminder', "Dear {$m['name']},\n\n{$custom_msg}\n\nLog in at https://imolites.org/members.php");
                }
                $count++;
            }
            save_json_array($reminders_file, $reminders);
            echo json_encode(['success' => true, 'sent_count' => $count, 'reminders' => $reminders]);
            exit;
        }
    }

    echo json_encode(['success' => false, 'message' => 'Unknown API action.']);
    exit;
}

$page_title = "Members Back Office & Portal | Imolites in Diaspora Social Club USA";
$meta_description = "Secure Members-Only Back Office Portal for Imolites in Diaspora Social Club USA — profiles, searchable business directory, multi-platform payments, balances, receipts, and executive management.";
$active_page = 'members';
$ext = (!isset($static_export) || !$static_export) ? '.php' : '.html';

$members_data     = load_json_array($members_file, []);
$obligations_data = load_json_array($obligations_file, default_obligations_list());
$tx_data          = load_json_array($tx_file, []);
$reminders_data   = load_json_array($reminders_file, []);

$clean_members = array_values(array_filter(array_map('sanitize_member', $members_data)));

// Only expose all transactions/reminders initially if valid server executive session is active
$sess_member = null;
$sess_id = $_SESSION['imolites_member_id'] ?? '';
if ($sess_id === 'IMO-ADMIN') {
    $stored_admin = null;
    foreach ($clean_members as $cm) {
        if (($cm['id'] ?? '') === 'IMO-ADMIN' || is_reserved_admin_email($cm['email'] ?? '')) {
            $stored_admin = $cm;
            break;
        }
    }
    $sess_member = array_merge([
        'id' => 'IMO-ADMIN',
        'name' => 'Imolites Admin',
        'email' => 'imolitesusa2@gmail.com',
        'role' => 'admin',
        'role_label' => 'Club Administrator',
        'title' => 'Imolites Admin • Imolites in Diaspora Social Club USA',
        'phone' => '',
        'hometown' => '',
        'lga' => 'Imo State',
        'occupation' => 'Executive Leadership',
        'chapter' => 'USA Chapter',
        'address' => '',
        'photo' => 'assets/crest-logo.png',
        'business' => null
    ], is_array($stored_admin) ? $stored_admin : []);
    $sess_member['id'] = 'IMO-ADMIN';
    $sess_member['role'] = 'admin';
    $sess_member['role_label'] = 'Club Administrator';
    $sess_member['is_admin'] = true;
} elseif ($sess_id) {
    foreach ($clean_members as $cm) {
        if (($cm['id'] ?? '') === $sess_id) { $sess_member = $cm; break; }
    }
}

$sess_is_exec = $sess_member && is_exec_role($sess_member['role'] ?? 'member');
$initial_tx = $sess_is_exec ? $tx_data : ($sess_member ? array_values(array_filter($tx_data, function($t) use ($sess_id) { return ($t['member_id'] ?? '') === $sess_id; })) : []);
$initial_rem = $sess_is_exec ? $reminders_data : ($sess_member ? array_values(array_filter($reminders_data, function($r) use ($sess_id) { return ($r['member_id'] ?? '') === $sess_id || ($r['member_id'] ?? '') === 'ALL'; })) : []);

require __DIR__ . '/includes/header.php';
?>

<main style="background:#f7f5ed; min-height:85vh; padding-bottom:60px;">
  <!-- ==========================================
       1. SECURE MEMBERS-ONLY AUTHENTICATION GATE
       ========================================== -->
  <section id="auth-section" class="section" style="padding: 50px 0;">
    <div class="wrap" style="max-width:500px;">
      <div style="background:#ffffff; border-radius:16px; border:2px solid var(--gold); padding:36px 30px; box-shadow:0 14px 34px rgba(3,36,23,0.12); text-align:center;">
        <img src="assets/crest-logo.png" alt="Crest" style="width:72px; height:72px; margin:0 auto 14px;"/>
        <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Imolites USA · Members-Only Portal</div>
        <h1 style="font-family:'Playfair Display',serif; color:var(--green); font-size:26px; margin:0 0 16px;">Members Back Office</h1>

        <!-- Auth Tabs (Sign In / Create Account) -->
        <div style="display:flex; border-radius:8px; background:#f4efe4; padding:4px; margin-bottom:24px;">
          <button type="button" id="tab-btn-login" class="btn" style="flex:1; background:var(--green); color:#fff; border:none; padding:10px; font-weight:700; font-size:14px; border-radius:6px; cursor:pointer;" onclick="showAuthView('login')">
            🔑 Sign In
          </button>
          <button type="button" id="tab-btn-signup" class="btn" style="flex:1; background:transparent; color:#556c60; border:none; padding:10px; font-weight:700; font-size:14px; border-radius:6px; cursor:pointer;" onclick="showAuthView('signup')">
            ✨ Create Account
          </button>
        </div>

        <!-- SIGN IN FORM -->
        <div id="view-login" style="text-align:left;">
          <form id="form-login" onsubmit="handleLoginSubmit(event)">
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Email Address</label>
              <input type="text" inputmode="email" id="login-email" placeholder="name@example.com" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
            </div>
            <div style="margin-bottom:8px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Password</label>
              <div class="pass-wrap">
                <input type="password" id="login-pass" placeholder="Enter your password" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
                <button type="button" class="pass-toggle-btn" onclick="togglePasswordVisibility('login-pass', this)" aria-label="Show password" title="Show / Hide Password">👁️</button>
              </div>
            </div>
            <div style="text-align:right; margin-bottom:20px;">
              <a href="javascript:void(0)" onclick="showAuthView('forgot')" style="font-size:13px; color:var(--green); font-weight:600; text-decoration:underline;">Forgot password?</a>
            </div>
            <button type="submit" class="btn" style="width:100%; background:linear-gradient(135deg, #0d4a34 0%, #032417 100%); color:#fff; border:1px solid var(--gold); padding:13px; border-radius:8px; font-weight:700; font-size:15px; cursor:pointer;">
              🔒 Sign In to Back Office
            </button>
          </form>
          <div style="text-align:center; margin-top:20px; font-size:13.5px; color:#666;">
            New member? <a href="javascript:void(0)" onclick="showAuthView('signup')" style="color:var(--green); font-weight:700; text-decoration:underline;">Create an account here</a>
          </div>
        </div>

        <!-- CREATE ACCOUNT FORM -->
        <div id="view-signup" style="text-align:left; display:none;">
          <form id="form-signup" onsubmit="handleSignupSubmit(event)">
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Full Name (First &amp; Last Name)</label>
              <input type="text" id="signup-name" placeholder="e.g. Chief Emeka Okoro" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
            </div>
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Email Address</label>
              <input type="email" id="signup-email" placeholder="name@example.com" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
              <small style="color:#777; font-size:11.5px;">One unique account per member email address.</small>
            </div>
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Create Password</label>
              <div class="pass-wrap">
                <input type="password" id="signup-pass" placeholder="At least 6 characters" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
                <button type="button" class="pass-toggle-btn" onclick="togglePasswordVisibility('signup-pass', this)" aria-label="Show password" title="Show / Hide Password">👁️</button>
              </div>
            </div>
            <div style="margin-bottom:20px;">
              <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Confirm Password</label>
              <div class="pass-wrap">
                <input type="password" id="signup-pass-confirm" placeholder="Re-enter password" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
                <button type="button" class="pass-toggle-btn" onclick="togglePasswordVisibility('signup-pass-confirm', this)" aria-label="Show password" title="Show / Hide Password">👁️</button>
              </div>
            </div>
            <button type="submit" class="btn" style="width:100%; background:linear-gradient(135deg, #0d4a34 0%, #032417 100%); color:#fff; border:1px solid var(--gold); padding:13px; border-radius:8px; font-weight:700; font-size:15px; cursor:pointer;">
              ✨ Create Member Account
            </button>
          </form>
          <div style="text-align:center; margin-top:20px; font-size:13.5px; color:#666;">
            Already have an account? <a href="javascript:void(0)" onclick="showAuthView('login')" style="color:var(--green); font-weight:700; text-decoration:underline;">Sign in here</a>
          </div>
        </div>

        <!-- FORGOT PASSWORD FLOW (6-Digit Code) -->
        <div id="view-forgot" style="text-align:left; display:none;">
          <div id="forgot-step-1">
            <p style="font-size:13.5px; color:#556c60; margin-bottom:16px;">
              Enter your registered email address and we will generate a 6-digit security verification code to reset your password.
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
          <div id="forgot-step-2" style="display:none;">
            <div id="code-sent-banner" style="background:#eaf4ee; border:1px solid #b7dfc3; border-radius:8px; padding:12px; font-size:13px; color:#1b5e20; margin-bottom:10px;"></div>
            <div style="text-align:right; margin-bottom:14px;">
              <button type="button" id="resend-code-btn" onclick="resendForgotCode()" style="background:none; border:none; color:var(--green); font-size:12.5px; font-weight:700; text-decoration:underline; cursor:pointer;">🔄 Resend 6-Digit Code</button>
            </div>
            <form onsubmit="handleResetPasswordSubmit(event)">
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Enter 6-Digit Code</label>
                <input type="text" id="reset-code" maxlength="6" placeholder="000000" style="width:100%; padding:11px; border-radius:8px; border:2px solid var(--gold); font-size:18px; font-weight:800; letter-spacing:0.2em; text-align:center;" required/>
              </div>
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">New Password</label>
                <div class="pass-wrap">
                  <input type="password" id="reset-new-pass" placeholder="At least 6 characters" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
                  <button type="button" class="pass-toggle-btn" onclick="togglePasswordVisibility('reset-new-pass', this)" aria-label="Show password" title="Show / Hide Password">👁️</button>
                </div>
              </div>
              <div style="margin-bottom:18px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Confirm New Password</label>
                <div class="pass-wrap">
                  <input type="password" id="reset-new-pass-confirm" placeholder="Re-enter new password" minlength="6" style="width:100%; padding:11px; border-radius:8px; border:1px solid #ccc; font-size:14px;" required/>
                  <button type="button" class="pass-toggle-btn" onclick="togglePasswordVisibility('reset-new-pass-confirm', this)" aria-label="Show password" title="Show / Hide Password">👁️</button>
                </div>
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
       2. SECURE MEMBERS BACK OFFICE DASHBOARD
       ========================================== -->
  <section id="portal-dashboard" style="display:none; padding:26px 0 60px;">
    <div class="wrap portal-wrap">
      <!-- Member Header Card -->
      <div class="portal-header">
        <div class="portal-user-badge">
          <img id="user-avatar" src="assets/crest-logo.png" alt="Member Portrait" class="portal-avatar"/>
          <div>
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
              <h2 id="user-name" style="font-family:'Playfair Display',serif; color:#ffffff; margin:0; font-size:23px;">Member Name</h2>
              <span id="user-role-pill" class="role-pill">Club Member</span>
              <span id="user-dues-status" class="dues-status-due" style="font-size:11px;">Balance Due</span>
            </div>
            <p id="user-title" style="color:var(--gold-light); margin:4px 0 0; font-size:13.5px;">Member • Imolites in Diaspora Social Club USA</p>
            <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:6px; font-size:12.5px; color:#c8d4cc;">
              <span>🛡️ <strong id="user-id">Verified Account</strong></span>
              <span>✉️ <span id="user-email">email@example.com</span></span>
              <span>🏠 <span id="user-hometown-lga">Imo State</span></span>
              <span>💼 <span id="user-occupation">Member</span></span>
            </div>
          </div>
        </div>
        <div>
          <button type="button" class="btn" onclick="logoutMember()" style="background:rgba(255,255,255,0.12); color:#ffffff; border:1px solid rgba(255,255,255,0.4); font-size:12.5px; padding:8px 14px; border-radius:6px; cursor:pointer;">
            🚪 Sign Out
          </button>
        </div>
      </div>

      <!-- Automated Outstanding Balance Reminder Banner -->
      <div id="outstanding-reminder-banner" class="reminder-banner" style="display:none;">
        <div>
          <strong style="display:block; font-size:14.5px;">🔔 Outstanding Balance Reminder</strong>
          <span id="reminder-banner-text" style="font-size:13px;">You currently have unpaid club dues/levies.</span>
        </div>
        <button type="button" class="btn" style="background:#92400e; color:#ffffff; border:none; padding:9px 16px; font-size:13px; border-radius:8px; cursor:pointer;" onclick="jumpToDuesPayment()">
          💳 Pay Balance Now
        </button>
      </div>

      <!-- Portal Tab Bar -->
      <div class="filterbar" style="margin-bottom:24px;">
        <button type="button" class="filter active" id="tab-btn-profile" onclick="switchPortalTab('profile', this)">🪪 Profile &amp; Digital ID</button>
        <button type="button" class="filter" id="tab-btn-business" onclick="switchPortalTab('business', this)">💼 My Business Showcase</button>
        <button type="button" class="filter" id="tab-btn-dues" onclick="switchPortalTab('dues', this)">💳 Balances, Payments &amp; Receipts</button>
        <button type="button" class="filter" id="tab-btn-directory" onclick="switchPortalTab('directory', this)">👥 Member &amp; Business Directory (<span id="tab-dir-count">0</span>)</button>
        <button type="button" class="filter" id="tab-btn-exec" style="display:none; border-color:var(--gold); background:#fffbeb; color:#78350f;" onclick="switchPortalTab('exec', this)">⚙️ Executive &amp; Financial Admin</button>
      </div>

      <!-- ==========================================
           TAB 1: PROFILE (PHOTO, CONTACT, HOMETOWN, LGA, OCCUPATION) & DIGITAL ID
           ========================================== -->
      <div id="tab-profile" class="portal-tab-content active">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap:26px;">
          <!-- Digital Member ID Card -->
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
                <span class="id-card-badge" id="card-status-badge">ACTIVE</span>
              </div>
              <div class="id-card-body">
                <img id="card-photo" src="assets/crest-logo.png" alt="Member Portrait" class="id-card-photo"/>
                <div class="id-card-info">
                  <h3 id="card-name">Member Name</h3>
                  <p id="card-title">Club Member</p>
                  <div style="font-size:12px; color:#c8d4cc;">Hometown / LGA: <strong id="card-lga" style="color:#ffffff;">Imo State</strong></div>
                  <div style="font-size:12px; color:#c8d4cc;">Occupation: <strong id="card-occupation" style="color:#ffffff;">—</strong></div>
                  <div style="font-size:12px; color:#c8d4cc;">Chapter: <strong id="card-chapter" style="color:#ffffff;">USA Chapter</strong></div>
                </div>
              </div>
              <div class="id-card-footer">
                <div>
                  <div style="font-size:11px; text-transform:uppercase;">Membership Standing</div>
                  <strong id="card-status-text" style="font-size:14.5px; color:var(--gold); letter-spacing:0.03em;">Verified Club Member</strong>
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

          <!-- Profile Edit Form -->
          <div class="portal-panel">
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 14px;">Edit My Profile &amp; Portrait</h3>
            <form id="profile-edit-form" onsubmit="saveProfile(event)">
              <!-- Photograph Upload -->
              <div style="display:flex; align-items:center; gap:14px; background:#faf7ee; border:1px dashed var(--gold); border-radius:10px; padding:12px; margin-bottom:14px;">
                <img id="edit-photo-preview" src="assets/crest-logo.png" alt="Portrait" style="width:58px; height:58px; border-radius:50%; object-fit:cover; border:2px solid var(--gold); flex-shrink:0;"/>
                <div style="flex:1;">
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:4px;">Profile Photograph (JPG / PNG / WEBP)</label>
                  <input type="file" id="edit-photo-input" accept="image/*" style="font-size:12px; width:100%;" onchange="handleProfilePhotoSelect(this)"/>
                </div>
              </div>

              <div class="portal-form-row" style="margin-bottom:12px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Full Name</label>
                  <input type="text" id="edit-name" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Occupation / Profession</label>
                  <input type="text" id="edit-occupation" placeholder="e.g. Civil Engineer, Nurse, Attorney" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>

              <div class="portal-form-row" style="margin-bottom:12px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Email Address</label>
                  <input type="email" id="edit-email" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px; background:#f4f4f4;" readonly/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Phone Number</label>
                  <input type="tel" id="edit-phone" placeholder="+1 (214) 000-0000" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>

              <div class="portal-form-row" style="margin-bottom:12px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Hometown / Community in Imo</label>
                  <input type="text" id="edit-hometown" placeholder="e.g. Orodo, Nekede, Eziome" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Imo State LGA</label>
                  <input type="text" id="edit-lga" placeholder="e.g. Mbaitoli, Owerri North, Orlu" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>

              <div class="portal-form-row" style="margin-bottom:16px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Diaspora Chapter</label>
                  <input type="text" id="edit-chapter" placeholder="e.g. Dallas-Fort Worth, TX" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Current Residential City &amp; State</label>
                  <input type="text" id="edit-address" placeholder="e.g. Garland, TX" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>

              <button type="submit" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:10px 18px; border-radius:6px; font-weight:700; font-size:13.5px; cursor:pointer;">
                💾 Save Profile Changes
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- ==========================================
           TAB 2: BUSINESS SHOWCASE (MAX 2 PER MEMBER + BUSINESS PICTURE UPLOAD)
           ========================================== -->
      <div id="tab-business" class="portal-tab-content">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap:26px;">
          <div class="portal-panel">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px;">
              <div class="eyebrow" style="color:var(--gold); margin:0;">Member-to-Member Commerce</div>
              <span id="biz-limit-pill" class="biz-slot-pill">Listings Used: 0 / 2</span>
            </div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 10px;">Upload &amp; Publish Your Business Details</h3>
            <p style="font-size:13.5px; color:#556c60; margin-bottom:14px;">Share up to <strong>2 businesses or professional services</strong> with members across the diaspora, complete with your business logo or storefront picture.</p>

            <div id="biz-limit-banner" style="display:none; background:#fffbeb; border:1.5px solid #fcd34d; color:#92400e; border-radius:10px; padding:12px 14px; font-size:13px; margin-bottom:14px;">
              ⚠️ <strong>Maximum 2 businesses reached (2 / 2).</strong> To add another business, please click <strong>✏️ Edit</strong> or <strong>🗑️ Delete</strong> on one of your listings first.
            </div>

            <form id="business-upload-form" onsubmit="saveBusinessInfo(event)">
              <input type="hidden" id="biz-edit-id" value=""/>

              <!-- Business Picture Upload -->
              <div class="biz-upload-box">
                <img id="biz-photo-preview" src="assets/crest-logo.png" alt="Business Picture" class="biz-upload-thumb"/>
                <div style="flex:1;">
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:4px;">Business Picture / Flyer / Logo (JPG, PNG, WEBP)</label>
                  <input type="file" id="biz-photo-input" accept="image/*" style="font-size:12px; width:100%;" onchange="handleBusinessPhotoSelect(this)"/>
                  <div style="margin-top:5px;">
                    <button type="button" id="biz-remove-photo-btn" onclick="clearSelectedBizPhoto()" style="display:none; background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; border-radius:6px; padding:3px 9px; font-size:11.5px; font-weight:700; cursor:pointer;">✕ Remove Picture</button>
                  </div>
                </div>
              </div>

              <div style="margin-bottom:12px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business / Enterprise Name</label>
                <input type="text" id="biz-name" placeholder="Enter your business name" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required/>
              </div>
              <div class="portal-form-row" style="margin-bottom:12px;">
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
              <div class="portal-form-row" style="margin-bottom:12px;">
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Business Email</label>
                  <input type="email" id="biz-email" placeholder="contact@company.com" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Website URL</label>
                  <input type="text" id="biz-website" placeholder="https://yourcompany.com" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
                </div>
              </div>
              <div style="margin-bottom:12px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Address / Service Area</label>
                <input type="text" id="biz-address" placeholder="e.g. DFW Metroplex / Nationwide" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"/>
              </div>
              <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Description of Services</label>
                <textarea id="biz-desc" rows="3" placeholder="Briefly describe what your business offers..." style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;" required></textarea>
              </div>
              <div style="display:flex; flex-wrap:wrap; gap:10px;">
                <button type="submit" id="biz-submit-btn" class="btn" style="background:var(--green); color:#fff; border:1px solid var(--gold); padding:11px 20px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">
                  🚀 Publish Business Listing
                </button>
                <button type="button" id="biz-cancel-edit-btn" onclick="cancelBusinessEdit()" class="btn" style="display:none; background:#f4efe4; color:var(--green); border:1px solid #ccc; padding:11px 16px; border-radius:8px; font-weight:700; font-size:13.5px; cursor:pointer;">
                  Cancel Edit
                </button>
              </div>
            </form>
          </div>

          <!-- Business Live Preview (Up to 2 Businesses) -->
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Your Published Businesses (<span id="biz-preview-count">0</span> / 2)</h3>
            <div id="biz-empty-preview" style="background:#ffffff; border:2px dashed #c8d4cc; border-radius:12px; padding:36px 24px; text-align:center; color:#777;">
              <span style="font-size:36px; display:block; margin-bottom:10px;">💼</span>
              <h4 style="margin:0 0 6px; color:#556c60; font-size:17px;">No Business Published Yet</h4>
              <p style="margin:0; font-size:13px;">Upload your business picture, fill out the form, and click <strong>'Publish Business Listing'</strong> (limit 2 businesses per member).</p>
            </div>
            <div id="biz-active-preview" style="display:none;">
              <div id="biz-slots-container"></div>
              <div style="margin-top:8px;">
                <button type="button" class="btn" style="width:100%; background:#f4efe4; color:var(--green); border:1px solid var(--gold); padding:10px 14px; border-radius:8px; font-weight:700; font-size:13px; cursor:pointer;" onclick="switchPortalTab('directory', document.getElementById('tab-btn-directory'))">👥 View Member &amp; Business Directory →</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ==========================================
           TAB 3: BALANCES, MULTI-PLATFORM PAYMENTS, HISTORY & RECEIPTS
           ========================================== -->
      <div id="tab-dues" class="portal-tab-content">
        <!-- Financial Summary KPIs -->
        <div class="portal-kpi-grid">
          <div class="portal-kpi-card">
            <div class="portal-kpi-label">Total Obligations</div>
            <div class="portal-kpi-value" id="kpi-total-obligations">$0.00</div>
            <div class="portal-kpi-sub">Club dues, levies, gala &amp; outreach</div>
          </div>
          <div class="portal-kpi-card" style="border-left-color:#107e3e;">
            <div class="portal-kpi-label">Total Paid (Verified)</div>
            <div class="portal-kpi-value" style="color:#107e3e;" id="kpi-total-paid">$0.00</div>
            <div class="portal-kpi-sub">Official cleared payments</div>
          </div>
          <div class="portal-kpi-card" style="border-left-color:#d97706;">
            <div class="portal-kpi-label">Pending Verification</div>
            <div class="portal-kpi-value" style="color:#b78103;" id="kpi-total-pending">$0.00</div>
            <div class="portal-kpi-sub">Submitted slips &amp; offline transfers</div>
          </div>
          <div class="portal-kpi-card" style="border-left-color:#c92a2a;">
            <div class="portal-kpi-label">Outstanding Balance Due</div>
            <div class="portal-kpi-value" style="color:#c92a2a;" id="kpi-balance-due">$0.00</div>
            <div class="portal-kpi-sub" id="kpi-balance-note">Action required</div>
          </div>
        </div>

        <div class="portal-two-col">
          <!-- Left Column: Obligations Schedule + Payment History -->
          <div>
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; margin-bottom:12px;">
              <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0;">Dues, Levies, Event Fees &amp; Donations</h3>
              <button type="button" class="btn" style="background:var(--gold); color:#032417; font-weight:800; font-size:12.5px; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="openPaymentModal(null)">
                ➕ Make Custom Donation / Payment
              </button>
            </div>

            <div class="dues-table-wrap" style="margin-bottom:24px;">
              <table class="dues-table">
                <thead>
                  <tr>
                    <th>Obligation</th>
                    <th>Period</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody id="obligations-tbody">
                  <!-- Rendered dynamically by JS from OBLIGATIONS + TRANSACTIONS -->
                </tbody>
              </table>
            </div>

            <!-- Member Payment History & Receipts -->
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">My Payment History &amp; Receipts</h3>
            <div class="dues-table-wrap">
              <table class="dues-table">
                <thead>
                  <tr>
                    <th>Date &amp; Receipt #</th>
                    <th>Purpose</th>
                    <th>Platform / Method</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Receipt</th>
                  </tr>
                </thead>
                <tbody id="member-history-tbody">
                  <!-- Rendered dynamically -->
                </tbody>
              </table>
            </div>
          </div>

          <!-- Right Column: Notifications + Supported Payment Platforms -->
          <div>
            <!-- Automated Confirmations & Balance Reminders Inbox -->
            <div class="portal-panel">
              <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Automated Alerts</div>
              <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Confirmations &amp; Balance Reminders</h4>
              <div id="member-notifications-list">
                <p style="font-size:13px; color:#777;">No notifications yet.</p>
              </div>
            </div>

            <!-- Supported Payment Channels -->
            <div class="portal-panel">
              <div class="eyebrow" style="color:var(--gold); margin-bottom:4px;">Digital &amp; Offline Methods</div>
              <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">Supported Payment Platforms</h4>

              <div style="margin-bottom:10px; padding:10px; background:#f4efe4; border-radius:8px; font-size:12.5px;">
                <strong style="color:var(--green);">💳 Credit / Debit Cards</strong>
                <div style="color:#555;">Visa, Mastercard, Amex — instant online checkout with automated receipt.</div>
              </div>
              <div style="margin-bottom:10px; padding:10px; background:#f4efe4; border-radius:8px; font-size:12.5px;">
                <strong style="color:var(--green);">🅿️ PayPal</strong>
                <div>Handle: <strong>treasurer@imolites.org</strong> · <a href="https://paypal.me/ImolitesUSA" target="_blank" rel="noopener" style="text-decoration:underline; color:var(--green);">paypal.me/ImolitesUSA ↗</a></div>
              </div>
              <div style="margin-bottom:10px; padding:10px; background:#f4efe4; border-radius:8px; font-size:12.5px;">
                <strong style="color:var(--green);">📱 Venmo</strong>
                <div>Handle: <strong>@ImolitesUSA</strong> · <a href="https://venmo.com/ImolitesUSA" target="_blank" rel="noopener" style="text-decoration:underline; color:var(--green);">venmo.com/ImolitesUSA ↗</a></div>
              </div>
              <div style="margin-bottom:10px; padding:10px; background:#f4efe4; border-radius:8px; font-size:12.5px;">
                <strong style="color:var(--green);">🔹 Zelle &amp; CashApp</strong>
                <div>Zelle: <strong>payments@imolites.org</strong> | CashApp: <strong>$ImolitesUSA</strong></div>
              </div>
              <div style="padding:10px; background:#f4efe4; border-radius:8px; font-size:12.5px;">
                <strong style="color:var(--green);">🏦 Cash / Check / Bank Transfer</strong>
                <div>Payable to <strong>Imolites in Diaspora Social Club USA</strong> (Chase Routing: 111000614). Submit slip in Pay modal or give to Financial Secretary.</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ==========================================
           TAB 4: SEARCHABLE MEMBER & BUSINESS DIRECTORY
           ========================================== -->
      <div id="tab-directory" class="portal-tab-content">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px; margin-bottom:16px;">
          <div>
            <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:0;">Searchable Membership &amp; Business Directory</h3>
            <p style="font-size:13.5px; color:#556c60; margin:4px 0 0;">Find members by name, occupation, hometown, LGA, or search member-owned businesses.</p>
          </div>
          <div style="flex:1; max-width:340px;">
            <input type="text" id="directory-search" oninput="filterDirectory()" placeholder="🔍 Search name, occupation, hometown, LGA, business..." style="width:100%; padding:10px 16px; border-radius:20px; border:1px solid #ccc; font-size:13.5px;"/>
          </div>
        </div>

        <div class="filterbar" style="margin-bottom:20px;">
          <button type="button" class="filter active" onclick="filterDirectoryCategory('all', this)">All Members (<span id="btn-count-all">0</span>)</button>
          <button type="button" class="filter" onclick="filterDirectoryCategory('business', this)">💼 Business Directory (<span id="btn-count-biz">0</span>)</button>
          <button type="button" class="filter" onclick="filterDirectoryCategory('executive', this)">👔 Executive Officers (<span id="btn-count-exec">0</span>)</button>
        </div>

        <div class="directory-grid" id="directory-container"></div>
      </div>

      <!-- ==========================================
           TAB 5: EXECUTIVE & FINANCIAL MANAGEMENT DASHBOARD (ROLE-BASED ACCESS)
           ========================================== -->
      <div id="tab-exec" class="portal-tab-content">
        <div style="background:linear-gradient(135deg, #032417 0%, #0d4a34 100%); color:#fff; border-radius:14px; padding:22px 24px; margin-bottom:24px; border:1px solid var(--gold); display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:14px;">
          <div>
            <div class="eyebrow" style="color:var(--gold-light); margin-bottom:2px;">Authorized Executive Access Only</div>
            <h3 style="font-family:'Playfair Display',serif; color:#ffffff; margin:0; font-size:22px;">Membership, Treasury &amp; Financial Reporting</h3>
            <p style="margin:4px 0 0; font-size:13px; color:#c8d4cc;">Verify member payments, manually log cash/check/wire deposits, manage club levies, assign roles, and export CSV reports.</p>
          </div>
          <button type="button" class="btn" onclick="exportFinancialCsv()" style="background:var(--gold); color:#032417; font-weight:800; font-size:13px; padding:10px 18px; border:none; border-radius:8px; cursor:pointer;">
            📥 Export CSV Financial Report
          </button>
        </div>

        <!-- Club-Wide Financial KPIs -->
        <div class="portal-kpi-grid">
          <div class="portal-kpi-card" style="border-left-color:#107e3e;">
            <div class="portal-kpi-label">Total Verified Collections</div>
            <div class="portal-kpi-value" style="color:#107e3e;" id="exec-kpi-collected">$0.00</div>
            <div class="portal-kpi-sub">Cleared across all payment platforms</div>
          </div>
          <div class="portal-kpi-card" style="border-left-color:#d97706;">
            <div class="portal-kpi-label">Pending Slip Verifications</div>
            <div class="portal-kpi-value" style="color:#b78103;" id="exec-kpi-pending">$0.00</div>
            <div class="portal-kpi-sub" id="exec-kpi-pending-cnt">0 awaiting review</div>
          </div>
          <div class="portal-kpi-card">
            <div class="portal-kpi-label">Total Active Members</div>
            <div class="portal-kpi-value" id="exec-kpi-members">0</div>
            <div class="portal-kpi-sub">Registered back office accounts</div>
          </div>
          <div class="portal-kpi-card" style="border-left-color:#c92a2a;">
            <div class="portal-kpi-label">Outstanding Member Balances</div>
            <div class="portal-kpi-value" style="color:#c92a2a;" id="exec-kpi-outstanding">$0.00</div>
            <div class="portal-kpi-sub">Unpaid dues &amp; levies total</div>
          </div>
        </div>

        <!-- Executive Controls: Manual Cash/Check Recording + Add Obligation -->
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap:22px; margin-bottom:24px;">
          <!-- Manual Cash / Check / Bank Transfer Recorder -->
          <div class="portal-panel" style="margin-bottom:0;">
            <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 10px;">🧾 Record Cash, Check or Bank Transfer</h4>
            <p style="font-size:12.5px; color:#556c60; margin-bottom:14px;">Log offline cash, check, or wire payments received on behalf of any registered member.</p>
            <form onsubmit="handleAdminManualPayment(event)">
              <div style="margin-bottom:10px;">
                <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Select Registered Member</label>
                <select id="admin-pay-member" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;" required></select>
              </div>
              <div style="margin-bottom:10px;">
                <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Obligation / Category</label>
                <select id="admin-pay-obligation" onchange="syncAdminPayAmount()" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;"></select>
              </div>
              <div class="portal-form-row" style="margin-bottom:10px;">
                <div>
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Amount ($ USD)</label>
                  <input type="number" step="0.01" min="1" id="admin-pay-amount" placeholder="0.00" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;" required/>
                </div>
                <div>
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Payment Method</label>
                  <select id="admin-pay-method" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;">
                    <option value="Cash">Cash (In-Person)</option>
                    <option value="Check">Check</option>
                    <option value="Bank Transfer">Bank Transfer / Wire / ACH</option>
                    <option value="Zelle">Zelle</option>
                    <option value="CashApp">CashApp</option>
                    <option value="PayPal">PayPal</option>
                    <option value="Venmo">Venmo</option>
                  </select>
                </div>
              </div>
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Check # / Transfer Ref / Receipt Memo</label>
                <input type="text" id="admin-pay-ref" placeholder="e.g. Check #1042 / Meeting Cash Desk" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;" required/>
              </div>
              <button type="submit" class="btn" style="width:100%; background:var(--green); color:#fff; border:1px solid var(--gold); padding:10px; font-size:13.5px; font-weight:700; cursor:pointer;">
                ✅ Record Payment &amp; Issue Receipt
              </button>
            </form>
          </div>

          <!-- Add New Club Levy / Event Fee / Donation Obligation -->
          <div class="portal-panel" style="margin-bottom:0;">
            <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 10px;">📋 Add Financial Obligation / Levy</h4>
            <p style="font-size:12.5px; color:#556c60; margin-bottom:14px;">Publish new club dues, event fees, or project levies to every member's dashboard.</p>
            <form onsubmit="handleAdminAddObligation(event)">
              <div style="margin-bottom:10px;">
                <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Obligation Title</label>
                <input type="text" id="new-obl-title" placeholder="e.g. 2027 Annual Cultural Gala Ticket" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;" required/>
              </div>
              <div class="portal-form-row" style="margin-bottom:10px;">
                <div>
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Category Type</label>
                  <select id="new-obl-type" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;">
                    <option value="Dues">Dues</option>
                    <option value="Levy">Levy</option>
                    <option value="Event Fee">Event Fee</option>
                    <option value="Donation">Donation</option>
                  </select>
                </div>
                <div>
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Amount ($ USD)</label>
                  <input type="number" step="0.01" min="1" id="new-obl-amount" placeholder="0.00" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;" required/>
                </div>
              </div>
              <div class="portal-form-row" style="margin-bottom:10px;">
                <div>
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Period / Label</label>
                  <input type="text" id="new-obl-period" placeholder="e.g. Q1 2027" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;" required/>
                </div>
                <div>
                  <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Due Date</label>
                  <input type="date" id="new-obl-due" value="2026-12-31" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;"/>
                </div>
              </div>
              <div style="margin-bottom:14px;">
                <label style="display:block; font-size:12.5px; font-weight:700; color:var(--green); margin-bottom:3px;">Brief Description</label>
                <input type="text" id="new-obl-desc" placeholder="Optional details for members" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;"/>
              </div>
              <button type="submit" class="btn" style="width:100%; background:#0d4a34; color:#fff; border:1px solid var(--gold); padding:10px; font-size:13.5px; font-weight:700; cursor:pointer;">
                ➕ Publish Club Obligation
              </button>
            </form>
          </div>
        </div>

        <!-- Pending Payment Verification Queue -->
        <div class="portal-panel">
          <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 12px;">⏳ Pending Payment Verification Queue</h4>
          <div class="dues-table-wrap">
            <table class="dues-table">
              <thead>
                <tr>
                  <th>Date &amp; Ref</th>
                  <th>Member</th>
                  <th>Obligation</th>
                  <th>Method &amp; Slip</th>
                  <th>Amount</th>
                  <th>Approve / Reject</th>
                </tr>
              </thead>
              <tbody id="exec-pending-tbody"></tbody>
            </table>
          </div>
        </div>

        <!-- Club Transaction Ledger -->
        <div class="portal-panel">
          <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; margin-bottom:12px;">
            <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0;">📊 Full Club Transaction Ledger</h4>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <input type="text" id="exec-tx-search" oninput="renderExecutiveDashboard()" placeholder="🔍 Search member, receipt, method..." style="padding:7px 12px; border-radius:8px; border:1px solid #ccc; font-size:13px;"/>
              <select id="exec-tx-status-filter" onchange="renderExecutiveDashboard()" style="padding:7px 10px; border-radius:8px; border:1px solid #ccc; font-size:13px;">
                <option value="ALL">All Statuses</option>
                <option value="Paid">Verified Paid</option>
                <option value="Pending Verification">Pending Verification</option>
                <option value="Rejected">Rejected</option>
              </select>
            </div>
          </div>
          <div class="dues-table-wrap">
            <table class="dues-table">
              <thead>
                <tr>
                  <th>Date &amp; Receipt</th>
                  <th>Member</th>
                  <th>Obligation</th>
                  <th>Platform</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="exec-ledger-tbody"></tbody>
            </table>
          </div>
        </div>

        <!-- Membership Management & Role-Based Access -->
        <div class="portal-panel">
          <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; margin-bottom:12px;">
            <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0;">🛡️ Membership Roster, Balances &amp; Role-Based Access</h4>
            <button type="button" class="btn" onclick="sendReminderToMember('ALL')" style="background:#d97706; color:#fff; border:none; padding:8px 14px; font-size:12.5px; border-radius:6px; cursor:pointer;">
              🔔 Send Balance Reminder to All Owing Members
            </button>
          </div>
          <div class="dues-table-wrap">
            <table class="dues-table">
              <thead>
                <tr>
                  <th>Member</th>
                  <th>Contact &amp; Origin</th>
                  <th>Paid / Balance</th>
                  <th>Role Access</th>
                  <th>Reminder</th>
                </tr>
              </thead>
              <tbody id="exec-members-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<!-- ==========================================
     MULTI-PLATFORM PAYMENT & SLIP CHECKOUT MODAL
     ========================================== -->
<div class="modal-overlay" id="payment-modal">
  <div class="modal-card" style="max-width:560px;">
    <button type="button" class="modal-close-btn" onclick="closePaymentModal()">&times;</button>
    <div style="text-align:center; margin-bottom:16px;">
      <span style="font-size:32px;">💳</span>
      <h3 style="font-family:'Playfair Display',serif; color:var(--green); margin:4px 0;">Club Payment &amp; Contribution</h3>
      <p style="font-size:13px; color:#556c60; margin:0;">Select your payment obligation and preferred digital or offline method.</p>
    </div>

    <form id="member-payment-form" onsubmit="submitMemberPayment(event)">
      <div style="margin-bottom:12px;">
        <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Payment Obligation / Purpose</label>
        <select id="pay-obligation-select" onchange="onPayObligationChange()" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px;"></select>
      </div>

      <div id="custom-pay-fields" class="portal-form-row" style="display:none; margin-bottom:12px;">
        <div>
          <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:3px; color:var(--green);">Custom Purpose Title</label>
          <input type="text" id="pay-custom-title" placeholder="e.g. Humanitarian Donation" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;"/>
        </div>
        <div>
          <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:3px; color:var(--green);">Category</label>
          <select id="pay-custom-cat" style="width:100%; padding:9px; border-radius:6px; border:1px solid #ccc; font-size:13.5px;">
            <option value="Donation">Donation</option>
            <option value="Event Fee">Event Fee</option>
            <option value="Levy">Special Levy</option>
            <option value="Dues">Membership Dues</option>
          </select>
        </div>
      </div>

      <div style="margin-bottom:14px;">
        <label style="display:block; font-size:13px; font-weight:700; margin-bottom:4px; color:var(--green);">Amount ($ USD)</label>
        <input type="number" step="0.01" min="1" id="pay-amount" value="" placeholder="0.00" style="width:100%; padding:10px; border-radius:8px; border:1.5px solid var(--gold); font-size:17px; font-weight:800; color:var(--green);" required/>
      </div>

      <label style="display:block; font-size:13px; font-weight:700; margin-bottom:6px; color:var(--green);">Select Payment Platform</label>
      <div class="pay-methods-grid">
        <div class="pay-method-opt active" data-method="Credit / Debit Card" onclick="selectPaymentMethod(this)"><span>💳</span>Card</div>
        <div class="pay-method-opt" data-method="PayPal" onclick="selectPaymentMethod(this)"><span>🅿️</span>PayPal</div>
        <div class="pay-method-opt" data-method="Venmo" onclick="selectPaymentMethod(this)"><span>📱</span>Venmo</div>
        <div class="pay-method-opt" data-method="Zelle" onclick="selectPaymentMethod(this)"><span>🔹</span>Zelle</div>
        <div class="pay-method-opt" data-method="CashApp" onclick="selectPaymentMethod(this)"><span>💵</span>CashApp</div>
        <div class="pay-method-opt" data-method="Bank Transfer" onclick="selectPaymentMethod(this)"><span>🏦</span>Bank Wire</div>
        <div class="pay-method-opt" data-method="Check" onclick="selectPaymentMethod(this)"><span>🧾</span>Check</div>
        <div class="pay-method-opt" data-method="Cash" onclick="selectPaymentMethod(this)"><span>💶</span>Cash</div>
      </div>

      <!-- Dynamic Payment Method Instructions / Card Form -->
      <div id="pay-method-details" style="background:#faf7ee; border:1px solid #e2ddd3; border-radius:10px; padding:14px; margin-bottom:14px;">
        <!-- Rendered by JS -->
      </div>

      <div style="margin-bottom:14px;" id="pay-proof-wrap">
        <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:4px; color:var(--green);">Upload Payment Receipt / Transfer Slip (Optional for Card/PayPal)</label>
        <input type="file" id="pay-proof-input" accept="image/*" style="font-size:13px; width:100%;"/>
      </div>

      <button type="submit" class="btn" id="pay-submit-btn" style="width:100%; background:linear-gradient(135deg, #0d4a34 0%, #032417 100%); color:#fff; border:1px solid var(--gold); padding:13px; border-radius:8px; font-weight:700; font-size:15px; cursor:pointer;">
        ✅ Complete Payment &amp; Generate Receipt
      </button>
    </form>
  </div>
</div>

<!-- ==========================================
     OFFICIAL DIGITAL RECEIPT MODAL
     ========================================== -->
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
        <span>Receipt No: <strong id="receipt-no" style="color:var(--green);"></strong></span>
        <span>Date: <strong id="receipt-date"></strong></span>
      </div>
      <div style="font-size:13px; margin-bottom:5px;">Received From: <strong id="receipt-member"></strong> (<span id="receipt-member-id"></span>)</div>
      <div style="font-size:13px; margin-bottom:5px;">Payment Method: <strong id="receipt-method"></strong></div>
      <div style="font-size:13px; margin-bottom:5px;">Reference #: <strong id="receipt-ref"></strong></div>
      <div style="font-size:13px; margin-bottom:12px;">Purpose / Levy: <strong id="receipt-purpose"></strong></div>

      <div id="receipt-status-box" style="background:#eaf4ee; border:1px solid #b7dfc3; border-radius:8px; padding:12px; text-align:center; margin-bottom:16px;">
        <div style="font-size:12px; color:#1b5e20;">AMOUNT</div>
        <div id="receipt-amount" style="font-size:26px; font-weight:800; color:var(--green);"></div>
        <div id="receipt-status-label" style="font-size:11px; color:#1b5e20; font-weight:700;"></div>
      </div>

      <div style="display:flex; justify-content:space-between; align-items:center; font-size:11px; color:#888;">
        <div>
          <div>Office of the Financial Secretary</div>
          <div>Imolites in Diaspora Social Club USA</div>
        </div>
        <img src="assets/imolites-official-qr-code.png" alt="QR" style="width:40px; height:40px;"/>
      </div>
    </div>

    <div style="display:flex; gap:10px; margin-top:18px;">
      <button type="button" class="btn" onclick="window.print()" style="flex:1; background:var(--green); color:#fff; border:1px solid var(--gold); padding:10px; font-weight:700; font-size:13px;">
        🖨️ Print / Save PDF Receipt
      </button>
      <button type="button" class="btn" onclick="closeReceiptModal()" style="background:#eee; color:#333; padding:10px 16px; font-size:13px;">
        Close
      </button>
    </div>
  </div>
</div>

<script>
// Initial server state (empty lists for public static fallback, loaded safely from PHP on live server)
let ALL_MEMBERS   = <?= json_encode($clean_members, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
let OBLIGATIONS   = <?= json_encode($obligations_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
let TRANSACTIONS  = <?= json_encode($initial_tx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
let REMINDERS     = <?= json_encode($initial_rem, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

const DEFAULT_OBLIGATIONS = [];
const IS_STATIC_FALLBACK = (window.location.protocol === 'file:' || window.location.hostname.includes('github.io') || /\.html?$/i.test(window.location.pathname));

if (!Array.isArray(ALL_MEMBERS)) ALL_MEMBERS = [];
if (!Array.isArray(OBLIGATIONS)) OBLIGATIONS = [];
if (!Array.isArray(TRANSACTIONS)) TRANSACTIONS = [];
if (!Array.isArray(REMINDERS)) REMINDERS = [];

// Merge static localStorage caches when running on static HTML / GitHub Pages
(function syncLocalFallbackCaches() {
  try { localStorage.removeItem('imolites_obligations_v1'); } catch(e) {}
  if (!IS_STATIC_FALLBACK) return;
  try {
    const lsMem = JSON.parse(localStorage.getItem('imolites_registered_members') || 'null');
    if (Array.isArray(lsMem) && lsMem.length > ALL_MEMBERS.length) ALL_MEMBERS = lsMem;

    const lsObl = JSON.parse(localStorage.getItem('imolites_obligations_v2') || 'null');
    if (Array.isArray(lsObl) && lsObl.length > OBLIGATIONS.length) OBLIGATIONS = lsObl;

    const lsTx = JSON.parse(localStorage.getItem('imolites_transactions_v1') || 'null');
    if (Array.isArray(lsTx) && lsTx.length > TRANSACTIONS.length) TRANSACTIONS = lsTx;

    const lsRem = JSON.parse(localStorage.getItem('imolites_reminders_v1') || 'null');
    if (Array.isArray(lsRem) && lsRem.length > REMINDERS.length) REMINDERS = lsRem;
  } catch(e) {}
})();

let currentMember = <?= json_encode($sess_member ? sanitize_member($sess_member) : null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
let selectedProfilePhotoData = '';
let selectedBizPhotoData = '';
let removeBizPhotoFlag = false;
let selectedPayMethod = 'Credit / Debit Card';

function togglePasswordVisibility(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  const showing = input.type === 'text';
  input.type = showing ? 'password' : 'text';
  if (btn) {
    btn.textContent = showing ? '👁️' : '🙈';
    btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
  }
}

function generateUniqueMemberRef() {
  const existing = new Set(ALL_MEMBERS.map(m => m.id));
  for (let i = 0; i < 40; i++) {
    const num = Math.floor(200000 + Math.random() * 800000);
    if (num % 1000 === 1) continue;
    const cand = 'IMO-' + num;
    if (!existing.has(cand)) return cand;
  }
  return 'IMO-' + String(Date.now()).slice(-6);
}

function getMemberBusinesses(m) {
  if (!m) return [];
  let list = [];
  if (Array.isArray(m.businesses)) {
    list = m.businesses.filter(b => b && b.name).map(b => Object.assign({ biz_id: b.biz_id || ('BIZ-' + Math.random().toString(36).slice(2, 8)), photo: b.photo || '' }, b));
  } else if (m.business && m.business.name) {
    list = [Object.assign({ biz_id: m.business.biz_id || 'BIZ-LEGACY-1', photo: m.business.photo || '' }, m.business)];
  }
  return list.slice(0, 2);
}

function escapeHtml(str) {
  return String(str || '').replace(/[&<>"']/g, function(ch) {
    return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' })[ch];
  });
}

function safeUrl(url) {
  const s = String(url || '').trim();
  return (/^https?:\/\//i.test(s)) ? s : '';
}

function isExecRole(role) {
  return ['admin', 'president', 'financial_secretary', 'treasurer', 'secretary'].includes(String(role || '').toLowerCase());
}

function isReservedAdminEmail(email) {
  const e = (email || '').trim().toLowerCase();
  return e === 'imolitesusa2@gmail' || e === 'imolitesusa2@gmail.com';
}

function getLocalPasswords() {
  try { return JSON.parse(localStorage.getItem('imolites_local_passwords') || '{}'); } catch (e) { return {}; }
}

function setLocalPassword(email, pass) {
  try {
    const map = getLocalPasswords();
    map[(email || '').toLowerCase()] = pass;
    localStorage.setItem('imolites_local_passwords', JSON.stringify(map));
  } catch (e) {}
}

function saveLocalCaches() {
  try {
    localStorage.setItem('imolites_registered_members', JSON.stringify(ALL_MEMBERS));
    localStorage.setItem('imolites_obligations_v2', JSON.stringify(OBLIGATIONS));
    localStorage.setItem('imolites_transactions_v1', JSON.stringify(TRANSACTIONS));
    localStorage.setItem('imolites_reminders_v1', JSON.stringify(REMINDERS));
    if (currentMember) {
      localStorage.setItem('imolites_logged_in_member', JSON.stringify(currentMember));
    }
  } catch(e) {}
}

async function postMembersApi(formData) {
  if (window.location.protocol === 'file:' || window.location.hostname.includes('github.io')) {
    return null;
  }
  if (currentMember && currentMember.id) {
    formData.append('session_id', currentMember.id);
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

function compressMemberPhoto(file, maxSize = 600, quality = 0.82) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onerror = reject;
    reader.onload = function(ev) {
      const img = new Image();
      img.onerror = reject;
      img.onload = function() {
        let w = img.width, h = img.height;
        if (w > maxSize || h > maxSize) {
          if (w > h) { h = Math.round((h * maxSize) / w); w = maxSize; }
          else { w = Math.round((w * maxSize) / h); h = maxSize; }
        }
        const canvas = document.createElement('canvas');
        canvas.width = w; canvas.height = h;
        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
        resolve(canvas.toDataURL('image/jpeg', quality));
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  });
}

// Check Session on Load
document.addEventListener('DOMContentLoaded', () => {
  if (!currentMember && IS_STATIC_FALLBACK) {
    try {
      const saved = localStorage.getItem('imolites_logged_in_member') || sessionStorage.getItem('imolites_logged_in_member');
      if (saved) currentMember = JSON.parse(saved);
    } catch(e) {}
  }
  if (currentMember && currentMember.id) {
    showDashboard();
  } else {
    showAuthView('login');
  }
});

function showAuthView(view) {
  document.getElementById('view-login').style.display = (view === 'login') ? 'block' : 'none';
  document.getElementById('view-signup').style.display = (view === 'signup') ? 'block' : 'none';
  document.getElementById('view-forgot').style.display = (view === 'forgot') ? 'block' : 'none';

  const btnLogin = document.getElementById('tab-btn-login');
  const btnSignup = document.getElementById('tab-btn-signup');
  btnLogin.style.background = (view === 'login') ? 'var(--green)' : 'transparent';
  btnLogin.style.color = (view === 'login') ? '#fff' : '#556c60';
  btnSignup.style.background = (view === 'signup') ? 'var(--green)' : 'transparent';
  btnSignup.style.color = (view === 'signup') ? '#fff' : '#556c60';
}

function handleSignupSubmit(e) {
  e.preventDefault();
  const name = document.getElementById('signup-name').value.trim();
  const email = document.getElementById('signup-email').value.trim().toLowerCase();
  const pass = document.getElementById('signup-pass').value;
  const passConfirm = document.getElementById('signup-pass-confirm').value;

  if (pass !== passConfirm) { alert('Passwords do not match.'); return; }
  if (isReservedAdminEmail(email)) {
    alert('This email is reserved for Club Administration. Please Sign In.');
    showAuthView('login');
    document.getElementById('login-email').value = email;
    return;
  }
  if (ALL_MEMBERS.some(m => (m.email || '').toLowerCase() === email)) {
    alert('An account with this email already exists! Please Sign In.');
    showAuthView('login');
    document.getElementById('login-email').value = email;
    return;
  }

  const fd = new FormData();
  fd.append('api_action', 'signup');
  fd.append('name', name);
  fd.append('email', email);
  fd.append('password', pass);

  postMembersApi(fd).then(res => {
    if (res && !res.success) { alert(res.message); return; }
    if (res && res.success && res.member) {
      currentMember = res.member;
      ALL_MEMBERS = res.all_members || ALL_MEMBERS;
      OBLIGATIONS = res.obligations || OBLIGATIONS;
      TRANSACTIONS = res.transactions || TRANSACTIONS;
      REMINDERS = res.reminders || REMINDERS;
    } else {
      currentMember = {
        id: generateUniqueMemberRef(),
        name, email, role: 'member', role_label: 'Club Member',
        title: 'Member • Imolites in Diaspora Social Club USA',
        phone: '', hometown: '', lga: 'Imo State', occupation: '', chapter: 'USA Chapter', address: '',
        photo: 'assets/crest-logo.png', join_date: new Date().toISOString().split('T')[0],
        status: 'Active', businesses: [], business: null
      };
      ALL_MEMBERS.push(currentMember);
      REMINDERS.push({
        id: 'REM-' + Date.now(), member_id: currentMember.id, type: 'welcome',
        title: 'Welcome to Imolites in Diaspora Back Office!',
        message: 'Complete your member profile (photo, hometown, LGA & occupation), showcase your business in the directory, and manage dues or donations anytime.',
        created_at: new Date().toLocaleDateString()
      });
      setLocalPassword(email, pass);
    }
    saveLocalCaches();
    alert(`Welcome to Imolites in Diaspora Social Club USA, ${name}!\nYour Back Office account is now active.`);
    showDashboard();
  });
}

function handleLoginSubmit(e) {
  e.preventDefault();
  const email = document.getElementById('login-email').value.trim().toLowerCase();
  const pass = document.getElementById('login-pass').value;

  const fd = new FormData();
  fd.append('api_action', 'login');
  fd.append('email', email);
  fd.append('password', pass);

  postMembersApi(fd).then(res => {
    if (res && res.success && res.member) {
      currentMember = res.member;
      if (res.all_members) ALL_MEMBERS = res.all_members;
      if (res.obligations) OBLIGATIONS = res.obligations;
      if (res.transactions) TRANSACTIONS = res.transactions;
      if (res.reminders) REMINDERS = res.reminders;
      saveLocalCaches();
      showDashboard();
    } else if (res && !res.success) {
      alert(res.message);
    } else {
      if (isReservedAdminEmail(email) && pass === 'imolitesusa450') {
        const ex = ALL_MEMBERS.find(m => m.id === 'IMO-ADMIN' || isReservedAdminEmail(m.email));
        currentMember = ex ? Object.assign({}, ex, { role: 'admin', role_label: 'Club Administrator', is_admin: true }) : {
          id: 'IMO-ADMIN', name: 'Imolites Admin', email, role: 'admin', role_label: 'Club Administrator',
          title: 'Imolites Admin • Imolites in Diaspora Social Club USA',
          phone: '', hometown: '', lga: 'Imo State', occupation: 'Executive Leadership', chapter: 'USA Chapter', address: '',
          photo: 'assets/crest-logo.png', status: 'Verified Executive', business: null, is_admin: true
        };
        saveLocalCaches();
        showDashboard();
        return;
      }
      if (isReservedAdminEmail(email)) { alert('Incorrect Administrator password.'); return; }
      const found = ALL_MEMBERS.find(m => (m.email || '').toLowerCase() === email);
      if (!found) { alert('No account found with this email. Please Create Account first.'); return; }
      const map = getLocalPasswords();
      if (map[email] && map[email] !== pass) { alert('Incorrect password. Use Forgot Password to reset.'); return; }
      currentMember = found;
      saveLocalCaches();
      showDashboard();
    }
  });
}

let resetTargetEmail = '';
let activeResetCode = '';

function handleForgotEmailSubmit(e) {
  if (e && e.preventDefault) e.preventDefault();
  resetTargetEmail = document.getElementById('forgot-email').value.trim().toLowerCase();
  if (isReservedAdminEmail(resetTargetEmail)) { alert('Administrator credentials cannot be reset via member self-service.'); return; }

  const fd = new FormData();
  fd.append('api_action', 'forgot_password');
  fd.append('email', resetTargetEmail);

  postMembersApi(fd).then(res => {
    const banner = document.getElementById('code-sent-banner');
    if (res && !res.success) { alert(res.message || 'Unable to send verification code.'); return; }

    if (res && res.success) {
      if (res.mail_sent) {
        activeResetCode = '';
        banner.innerHTML = `📧 <strong>6-Digit Code Sent to Your Email!</strong><br/>Check the Inbox (and Spam/Junk folder) for <strong>${escapeHtml(resetTargetEmail)}</strong> and enter the 6-digit code below (expires in 15 minutes).`;
      } else {
        activeResetCode = res.code || '';
        banner.innerHTML = `⚠️ <strong>Server Email Transport Unavailable:</strong><br/>Verification code for ${escapeHtml(resetTargetEmail)}: <strong style="font-size:18px;color:#032417;letter-spacing:0.1em;">${escapeHtml(activeResetCode)}</strong>`;
      }
    } else {
      if (!ALL_MEMBERS.some(m => (m.email || '').toLowerCase() === resetTargetEmail)) {
        alert('No account registered with this email address.');
        return;
      }
      activeResetCode = String(Math.floor(100000 + Math.random() * 900000));
      banner.innerHTML = `✉️ <strong>6-Digit Verification Code Ready (Static Preview)</strong><br/>Code for ${escapeHtml(resetTargetEmail)}: <strong style="font-size:18px;color:#032417;letter-spacing:0.1em;">${escapeHtml(activeResetCode)}</strong><br/><small style="color:#444;">(Live host <strong>imolites.org</strong> dispatches this 6-digit code straight to your email inbox.)</small>`;
    }

    document.getElementById('forgot-step-1').style.display = 'none';
    document.getElementById('forgot-step-2').style.display = 'block';
  });
}

function resendForgotCode() {
  if (!resetTargetEmail) return;
  document.getElementById('forgot-email').value = resetTargetEmail;
  handleForgotEmailSubmit(null);
}

function handleResetPasswordSubmit(e) {
  e.preventDefault();
  const code = document.getElementById('reset-code').value.trim();
  const np = document.getElementById('reset-new-pass').value;
  const npc = document.getElementById('reset-new-pass-confirm').value;
  if (!/^\d{6}$/.test(code)) { alert('Please enter the valid 6-digit numeric verification code.'); return; }
  if (np !== npc) { alert('Passwords do not match.'); return; }
  if (activeResetCode && code !== activeResetCode) { alert('Invalid 6-digit verification code.'); return; }

  const fd = new FormData();
  fd.append('api_action', 'reset_password');
  fd.append('email', resetTargetEmail);
  fd.append('code', code);
  fd.append('new_password', np);

  postMembersApi(fd).then((res) => {
    if (res && !res.success) { alert(res.message || 'Unable to reset password.'); return; }
    setLocalPassword(resetTargetEmail, np);
    activeResetCode = '';
    alert('✅ Password reset successfully! You can now sign in with your new password.');
    showAuthView('login');
    document.getElementById('login-email').value = resetTargetEmail;
    document.getElementById('reset-code').value = '';
    document.getElementById('reset-new-pass').value = '';
    document.getElementById('reset-new-pass-confirm').value = '';
    document.getElementById('forgot-step-1').style.display = 'block';
    document.getElementById('forgot-step-2').style.display = 'none';
  });
}

function logoutMember() {
  const fd = new FormData();
  fd.append('api_action', 'logout');
  postMembersApi(fd);
  localStorage.removeItem('imolites_logged_in_member');
  sessionStorage.removeItem('imolites_logged_in_member');
  currentMember = null;
  document.getElementById('portal-dashboard').style.display = 'none';
  document.getElementById('auth-section').style.display = 'block';
  showAuthView('login');
}

function handleProfilePhotoSelect(input) {
  const file = input.files && input.files[0];
  if (!file) return;
  compressMemberPhoto(file).then(dataUrl => {
    selectedProfilePhotoData = dataUrl;
    document.getElementById('edit-photo-preview').src = dataUrl;
  }).catch(() => alert('Unable to load image file.'));
}

function calculateMemberFinancials(memberId) {
  const memTxs = TRANSACTIONS.filter(t => t.member_id === memberId && t.status !== 'Rejected');
  const paidTxs = memTxs.filter(t => t.status === 'Paid');
  const pendTxs = memTxs.filter(t => t.status === 'Pending Verification');

  const totalObl = OBLIGATIONS.reduce((s, o) => s + Number(o.amount || 0), 0);
  // Sum paid applied toward listed obligations + overall paid
  let obligPaidMap = {};
  paidTxs.forEach(t => {
    const k = t.obligation_id || '';
    obligPaidMap[k] = (obligPaidMap[k] || 0) + Number(t.amount || 0);
  });
  let obligPendMap = {};
  pendTxs.forEach(t => {
    const k = t.obligation_id || '';
    obligPendMap[k] = (obligPendMap[k] || 0) + Number(t.amount || 0);
  });

  let remainingObl = 0;
  OBLIGATIONS.forEach(o => {
    const paidForO = obligPaidMap[o.id] || 0;
    remainingObl += Math.max(0, Number(o.amount || 0) - paidForO);
  });

  return {
    totalObligations: totalObl,
    totalPaid: paidTxs.reduce((s, t) => s + Number(t.amount || 0), 0),
    totalPending: pendTxs.reduce((s, t) => s + Number(t.amount || 0), 0),
    balanceDue: Math.max(0, remainingObl),
    obligPaidMap,
    obligPendMap,
    memTxs
  };
}

function showDashboard() {
  document.getElementById('auth-section').style.display = 'none';
  document.getElementById('portal-dashboard').style.display = 'block';
  populateUserData();
  renderFinancialTab();
  populateDirectory(ALL_MEMBERS);

  const execTabBtn = document.getElementById('tab-btn-exec');
  if (isExecRole(currentMember.role)) {
    execTabBtn.style.display = 'inline-flex';
    renderExecutiveDashboard();
  } else {
    execTabBtn.style.display = 'none';
  }
}

function populateUserData() {
  if (!currentMember) return;
  const fin = calculateMemberFinancials(currentMember.id);

  document.getElementById('user-name').textContent = currentMember.name;
  document.getElementById('user-role-pill').textContent = currentMember.role_label || 'Club Member';
  document.getElementById('user-title').textContent = (currentMember.id === 'IMO-ADMIN')
    ? 'Imolites Admin • Imolites in Diaspora Social Club USA'
    : (currentMember.title || 'Member • Imolites in Diaspora Social Club USA');
  document.getElementById('user-id').textContent = (currentMember.id === 'IMO-ADMIN')
    ? 'Imolites Admin'
    : ('Acct ' + String(currentMember.id || '').replace(/^IMO-/, ''));
  document.getElementById('user-email').textContent = currentMember.email;

  const originText = [currentMember.hometown, currentMember.lga].filter(Boolean).join(', ') || 'Imo State';
  document.getElementById('user-hometown-lga').textContent = originText;
  document.getElementById('user-occupation').textContent = currentMember.occupation || 'Member';

  const statusPill = document.getElementById('user-dues-status');
  const remBanner = document.getElementById('outstanding-reminder-banner');
  if (fin.balanceDue <= 0) {
    statusPill.className = 'dues-status-paid';
    statusPill.textContent = (fin.totalObligations <= 0 && fin.totalPaid <= 0)
      ? 'Active Member · Balance Due: $0.00'
      : 'Paid in Full · $0.00 Balance';
    remBanner.style.display = 'none';
  } else {
    statusPill.className = 'dues-status-due';
    statusPill.textContent = `Balance Due: $${fin.balanceDue.toFixed(2)}`;
    remBanner.style.display = 'flex';
    document.getElementById('reminder-banner-text').textContent = `You have an outstanding club balance of $${fin.balanceDue.toFixed(2)} across your active club dues, levies & outreach obligations.`;
  }

  const photo = currentMember.photo || 'assets/crest-logo.png';
  document.getElementById('user-avatar').src = photo;
  document.getElementById('card-photo').src = photo;
  document.getElementById('edit-photo-preview').src = photo;

  document.getElementById('card-name').textContent = currentMember.name;
  document.getElementById('card-title').textContent = currentMember.role_label || 'Club Member';
  document.getElementById('card-lga').textContent = originText;
  document.getElementById('card-occupation').textContent = currentMember.occupation || '—';
  document.getElementById('card-chapter').textContent = currentMember.chapter || 'USA Chapter';
  const cardStatusText = document.getElementById('card-status-text');
  if (cardStatusText) cardStatusText.textContent = currentMember.status || 'Verified Club Member';

  document.getElementById('edit-name').value = currentMember.name || '';
  document.getElementById('edit-email').value = currentMember.email || '';
  document.getElementById('edit-phone').value = currentMember.phone || '';
  document.getElementById('edit-hometown').value = currentMember.hometown || '';
  document.getElementById('edit-lga').value = currentMember.lga || '';
  document.getElementById('edit-occupation').value = currentMember.occupation || '';
  document.getElementById('edit-chapter').value = currentMember.chapter || '';
  document.getElementById('edit-address').value = currentMember.address || '';

  cancelBusinessEdit();
  renderMyBusinessesPreview();
}

function saveProfile(e) {
  e.preventDefault();
  if (!currentMember) return;

  currentMember.name = document.getElementById('edit-name').value.trim();
  currentMember.occupation = document.getElementById('edit-occupation').value.trim();
  currentMember.phone = document.getElementById('edit-phone').value.trim();
  currentMember.hometown = document.getElementById('edit-hometown').value.trim();
  currentMember.lga = document.getElementById('edit-lga').value.trim();
  currentMember.chapter = document.getElementById('edit-chapter').value.trim();
  currentMember.address = document.getElementById('edit-address').value.trim();
  if (selectedProfilePhotoData) currentMember.photo = selectedProfilePhotoData;

  const idx = ALL_MEMBERS.findIndex(m => m.id === currentMember.id);
  if (idx >= 0) ALL_MEMBERS[idx] = Object.assign({}, ALL_MEMBERS[idx], currentMember);
  else ALL_MEMBERS.push(currentMember);

  const fd = new FormData();
  fd.append('api_action', 'update_profile');
  fd.append('id', currentMember.id);
  fd.append('name', currentMember.name);
  fd.append('occupation', currentMember.occupation);
  fd.append('phone', currentMember.phone);
  fd.append('hometown', currentMember.hometown);
  fd.append('lga', currentMember.lga);
  fd.append('chapter', currentMember.chapter);
  fd.append('address', currentMember.address);
  if (selectedProfilePhotoData) fd.append('photo_data', selectedProfilePhotoData);

  postMembersApi(fd).then(res => {
    if (res && res.success && res.member) {
      currentMember = res.member;
      if (res.all_members) ALL_MEMBERS = res.all_members;
    }
    selectedProfilePhotoData = '';
    saveLocalCaches();
    populateUserData();
    populateDirectory(ALL_MEMBERS);
    alert('✅ Profile and photograph updated!');
  });
}

function handleBusinessPhotoSelect(input) {
  const file = input.files && input.files[0];
  if (!file) return;
  compressMemberPhoto(file, 720, 0.84).then(dataUrl => {
    selectedBizPhotoData = dataUrl;
    removeBizPhotoFlag = false;
    document.getElementById('biz-photo-preview').src = dataUrl;
    const rmBtn = document.getElementById('biz-remove-photo-btn');
    if (rmBtn) rmBtn.style.display = 'inline-block';
  }).catch(() => alert('Unable to load business image file.'));
}

function clearSelectedBizPhoto() {
  selectedBizPhotoData = '';
  removeBizPhotoFlag = true;
  document.getElementById('biz-photo-preview').src = 'assets/crest-logo.png';
  const fi = document.getElementById('biz-photo-input');
  if (fi) fi.value = '';
  const rmBtn = document.getElementById('biz-remove-photo-btn');
  if (rmBtn) rmBtn.style.display = 'none';
}

function renderMyBusinessesPreview() {
  if (!currentMember) return;
  const list = getMemberBusinesses(currentMember);
  const count = list.length;

  const limitPill = document.getElementById('biz-limit-pill');
  if (limitPill) {
    limitPill.textContent = `Listings Used: ${count} / 2`;
    limitPill.className = 'biz-slot-pill' + (count >= 2 ? ' limit-full' : '');
  }
  const previewCount = document.getElementById('biz-preview-count');
  if (previewCount) previewCount.textContent = String(count);

  const editId = document.getElementById('biz-edit-id')?.value || '';
  const limitBanner = document.getElementById('biz-limit-banner');
  const submitBtn = document.getElementById('biz-submit-btn');
  if (limitBanner) {
    limitBanner.style.display = (count >= 2 && !editId) ? 'block' : 'none';
  }
  if (submitBtn) {
    const blocked = count >= 2 && !editId;
    submitBtn.disabled = blocked;
    submitBtn.style.opacity = blocked ? '0.55' : '1';
    submitBtn.textContent = editId ? '💾 Update Business Listing' : '🚀 Publish Business Listing';
  }

  const emptyEl = document.getElementById('biz-empty-preview');
  const activeEl = document.getElementById('biz-active-preview');
  const container = document.getElementById('biz-slots-container');
  if (!emptyEl || !activeEl || !container) return;

  if (count === 0) {
    emptyEl.style.display = 'block';
    activeEl.style.display = 'none';
    container.innerHTML = '';
    return;
  }

  emptyEl.style.display = 'none';
  activeEl.style.display = 'block';
  container.innerHTML = '';

  list.forEach((biz, i) => {
    const cleanSite = safeUrl(biz.website);
    const card = document.createElement('div');
    card.className = 'biz-preview-card';
    card.innerHTML = `
      <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:10px;">
        <div>
          <span class="shop-pill" style="background:#eaf4ee; color:#1b5e20; font-size:11px; margin-right:6px;">Listing ${i + 1} of 2</span>
          <span class="shop-pill" style="background:#f4efe4; color:var(--green); font-size:11px;">${escapeHtml(biz.category)}</span>
          <h4 style="font-family:'Playfair Display',serif; font-size:19px; color:var(--green); margin:8px 0 3px;">${escapeHtml(biz.name)}</h4>
          <p style="font-size:12.5px; color:#666; margin:0;">Owned by: <strong style="color:var(--green);">${escapeHtml(currentMember.name)}</strong></p>
        </div>
        ${biz.photo ? `<img src="${escapeHtml(biz.photo)}" alt="${escapeHtml(biz.name)}" style="width:68px; height:68px; border-radius:10px; object-fit:cover; border:2px solid var(--gold); flex-shrink:0;"/>` : `<img src="assets/crest-logo.png" alt="Badge" style="width:40px; height:40px;"/>`}
      </div>
      <p style="font-size:13.5px; color:#444; line-height:1.5; margin-bottom:10px;">${escapeHtml(biz.desc)}</p>
      <div style="font-size:12.5px; color:#556c60; border-top:1px solid #eee; padding-top:10px; display:flex; flex-direction:column; gap:4px;">
        <span>📞 ${escapeHtml(biz.phone || 'Phone on request')}</span>
        ${biz.email ? `<span>✉️ ${escapeHtml(biz.email)}</span>` : ''}
        ${biz.address ? `<span>📍 ${escapeHtml(biz.address)}</span>` : ''}
        ${cleanSite ? `<span>🌐 <a href="${escapeHtml(cleanSite)}" target="_blank" rel="noopener" style="color:var(--green); text-decoration:underline;">Visit Website ↗</a></span>` : ''}
      </div>
      <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:12px;">
        <button type="button" onclick="startEditBusiness('${escapeHtml(biz.biz_id)}')" style="padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; border:1px solid var(--gold); background:#fffbeb; color:#78350f; cursor:pointer;">✏️ Edit</button>
        <button type="button" onclick="deleteBusinessListing('${escapeHtml(biz.biz_id)}')" style="padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; border:1px solid #fca5a5; background:#fee2e2; color:#991b1b; cursor:pointer;">🗑️ Delete</button>
      </div>
    `;
    container.appendChild(card);
  });
}

function startEditBusiness(bizId) {
  if (!currentMember) return;
  const biz = getMemberBusinesses(currentMember).find(b => b.biz_id === bizId);
  if (!biz) return;

  document.getElementById('biz-edit-id').value = biz.biz_id;
  document.getElementById('biz-name').value = biz.name || '';
  document.getElementById('biz-category').value = biz.category || 'General Services';
  document.getElementById('biz-phone').value = biz.phone || '';
  document.getElementById('biz-email').value = biz.email || '';
  document.getElementById('biz-website').value = biz.website || '';
  document.getElementById('biz-address').value = biz.address || '';
  document.getElementById('biz-desc').value = biz.desc || '';

  selectedBizPhotoData = '';
  removeBizPhotoFlag = false;
  document.getElementById('biz-photo-preview').src = biz.photo || 'assets/crest-logo.png';
  const fi = document.getElementById('biz-photo-input');
  if (fi) fi.value = '';
  const rmBtn = document.getElementById('biz-remove-photo-btn');
  if (rmBtn) rmBtn.style.display = biz.photo ? 'inline-block' : 'none';

  const cancelBtn = document.getElementById('biz-cancel-edit-btn');
  if (cancelBtn) cancelBtn.style.display = 'inline-block';
  renderMyBusinessesPreview();
}

function cancelBusinessEdit() {
  const editEl = document.getElementById('biz-edit-id');
  if (editEl) editEl.value = '';
  const form = document.getElementById('business-upload-form');
  if (form && form.reset) form.reset();
  selectedBizPhotoData = '';
  removeBizPhotoFlag = false;
  const prev = document.getElementById('biz-photo-preview');
  if (prev) prev.src = 'assets/crest-logo.png';
  const rmBtn = document.getElementById('biz-remove-photo-btn');
  if (rmBtn) rmBtn.style.display = 'none';
  const cancelBtn = document.getElementById('biz-cancel-edit-btn');
  if (cancelBtn) cancelBtn.style.display = 'none';
  renderMyBusinessesPreview();
}

function deleteBusinessListing(bizId) {
  if (!currentMember) return;
  if (!confirm('Are you sure you want to remove this business listing from the directory?')) return;

  const list = getMemberBusinesses(currentMember).filter(b => b.biz_id !== bizId);
  currentMember.businesses = list;
  currentMember.business = list[0] || null;

  const idx = ALL_MEMBERS.findIndex(m => m.id === currentMember.id);
  if (idx >= 0) ALL_MEMBERS[idx] = Object.assign({}, ALL_MEMBERS[idx], currentMember);

  const fd = new FormData();
  fd.append('api_action', 'delete_business');
  fd.append('id', currentMember.id);
  fd.append('biz_id', bizId);

  postMembersApi(fd).then(res => {
    if (res && !res.success) { alert(res.message || 'Unable to delete business.'); return; }
    if (res && res.success && res.member) currentMember = res.member;
    if (res && res.success && res.all_members) ALL_MEMBERS = res.all_members;
    saveLocalCaches();
    cancelBusinessEdit();
    populateDirectory(ALL_MEMBERS);
  });
}

function saveBusinessInfo(e) {
  e.preventDefault();
  if (!currentMember) return;

  const editBizId = (document.getElementById('biz-edit-id')?.value || '').trim();
  const currentList = getMemberBusinesses(currentMember);
  const existingIdx = editBizId ? currentList.findIndex(b => b.biz_id === editBizId) : -1;

  if (existingIdx === -1 && currentList.length >= 2) {
    alert('Limit reached: Each member can only list a maximum of 2 businesses. Please edit or delete an existing listing first.');
    return;
  }

  let rawWebsite = document.getElementById('biz-website').value.trim();
  if (rawWebsite && !/^https?:\/\//i.test(rawWebsite)) rawWebsite = 'https://' + rawWebsite;

  const prevPhoto = existingIdx >= 0 ? (currentList[existingIdx].photo || '') : '';
  const photo = selectedBizPhotoData || (removeBizPhotoFlag ? '' : prevPhoto);

  const biz = {
    biz_id: existingIdx >= 0 ? currentList[existingIdx].biz_id : ('BIZ-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6)),
    name: document.getElementById('biz-name').value.trim(),
    category: document.getElementById('biz-category').value,
    phone: document.getElementById('biz-phone').value.trim(),
    email: document.getElementById('biz-email').value.trim(),
    website: rawWebsite,
    address: document.getElementById('biz-address').value.trim(),
    desc: document.getElementById('biz-desc').value.trim(),
    photo
  };

  if (existingIdx >= 0) currentList[existingIdx] = biz;
  else currentList.push(biz);

  currentMember.businesses = currentList.slice(0, 2);
  currentMember.business = currentMember.businesses[0] || null;

  const idx = ALL_MEMBERS.findIndex(m => m.id === currentMember.id);
  if (idx >= 0) ALL_MEMBERS[idx] = Object.assign({}, ALL_MEMBERS[idx], currentMember);
  else ALL_MEMBERS.push(Object.assign({}, currentMember));

  const fd = new FormData();
  fd.append('api_action', 'publish_business');
  fd.append('id', currentMember.id);
  if (editBizId) fd.append('biz_id', editBizId);
  fd.append('biz_name', biz.name);
  fd.append('biz_category', biz.category);
  fd.append('biz_phone', biz.phone);
  fd.append('biz_email', biz.email);
  fd.append('biz_website', biz.website);
  fd.append('biz_address', biz.address);
  fd.append('biz_desc', biz.desc);
  if (selectedBizPhotoData) fd.append('biz_photo_data', selectedBizPhotoData);
  if (removeBizPhotoFlag) fd.append('remove_biz_photo', '1');

  postMembersApi(fd).then(res => {
    if (res && !res.success) { alert(res.message || 'Unable to publish business listing.'); return; }
    if (res && res.success && res.member) currentMember = res.member;
    if (res && res.success && res.all_members) ALL_MEMBERS = res.all_members;
    saveLocalCaches();
    cancelBusinessEdit();
    const dirSearch = document.getElementById('directory-search');
    if (dirSearch) dirSearch.value = '';
    const dirBtns = document.querySelectorAll('#tab-directory .filter');
    dirBtns.forEach((b, i) => b.classList.toggle('active', i === 0));
    populateDirectory(ALL_MEMBERS);
    alert('🎉 Your business listing is now live in the Club Business Directory!');
  });
}

function switchPortalTab(tabId, btn) {
  document.querySelectorAll('#portal-dashboard .filterbar .filter').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  document.querySelectorAll('.portal-tab-content').forEach(c => c.classList.remove('active'));
  const target = document.getElementById('tab-' + tabId);
  if (target) target.classList.add('active');
  if (tabId === 'exec' && isExecRole(currentMember?.role)) renderExecutiveDashboard();
}

function jumpToDuesPayment() {
  switchPortalTab('dues', document.getElementById('tab-btn-dues'));
  document.getElementById('tab-dues')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Render Tab 3: Balances, Obligations, Payment History & Notifications
function renderFinancialTab() {
  if (!currentMember) return;
  const fin = calculateMemberFinancials(currentMember.id);

  document.getElementById('kpi-total-obligations').textContent = '$' + fin.totalObligations.toFixed(2);
  document.getElementById('kpi-total-paid').textContent = '$' + fin.totalPaid.toFixed(2);
  document.getElementById('kpi-total-pending').textContent = '$' + fin.totalPending.toFixed(2);
  document.getElementById('kpi-balance-due').textContent = '$' + fin.balanceDue.toFixed(2);
  document.getElementById('kpi-balance-due').style.color = fin.balanceDue <= 0 ? '#107e3e' : '#c92a2a';
  document.getElementById('kpi-balance-note').textContent = (fin.totalObligations <= 0 && fin.balanceDue <= 0)
    ? 'No dues or levies set yet ($0.00 balance)'
    : (fin.balanceDue <= 0 ? 'All club obligations cleared!' : 'Outstanding dues / levies');

  // Obligations Schedule Table
  const tbody = document.getElementById('obligations-tbody');
  tbody.innerHTML = '';
  if (OBLIGATIONS.length === 0) {
    tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; color:#556c60; padding:26px 16px;">
      <div style="font-size:22px; margin-bottom:6px;">💵</div>
      <strong>Current Dues &amp; Levies: $0.00</strong><br/>
      <span style="font-size:12.5px;">No pre-set club dues or levies are scheduled at this time. Click <strong>Make Custom Donation / Payment</strong> above anytime you want to submit a payment.</span>
    </td></tr>`;
  } else {
  OBLIGATIONS.forEach(o => {
    const paid = fin.obligPaidMap[o.id] || 0;
    const pend = fin.obligPendMap[o.id] || 0;
    const dueRem = Math.max(0, Number(o.amount) - paid);
    let badgeHtml = `<span class="dues-status-due">Due ($${dueRem.toFixed(2)})</span>`;
    let btnLabel = '💳 Pay Now';
    if (dueRem <= 0) {
      badgeHtml = `<span class="dues-status-paid">Paid in Full</span>`;
      btnLabel = '🧾 View / Donate';
    } else if (pend > 0) {
      badgeHtml = `<span class="dues-status-pending">Slip Pending ($${pend.toFixed(2)})</span>`;
      btnLabel = '💳 Pay / Update';
    }

    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${escapeHtml(o.title)}</strong><br/><small style="color:#777;">${escapeHtml(o.type)} · ${escapeHtml(o.desc || '')}</small></td>
      <td>${escapeHtml(o.period)}</td>
      <td><strong>$${Number(o.amount).toFixed(2)}</strong></td>
      <td>${badgeHtml}</td>
      <td><button type="button" class="btn" style="padding:6px 12px; font-size:12px; background:var(--green); color:#fff; border:none; border-radius:6px; cursor:pointer;" onclick="openPaymentModal('${escapeHtml(o.id)}')">${btnLabel}</button></td>
    `;
    tbody.appendChild(tr);
  });
  }

  // Payment History Table
  const hbody = document.getElementById('member-history-tbody');
  hbody.innerHTML = '';
  if (fin.memTxs.length === 0) {
    hbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:#777; padding:24px;">No payment transactions recorded yet. Select an obligation above to make your payment.</td></tr>`;
  } else {
    fin.memTxs.forEach(tx => {
      const cls = tx.status === 'Paid' ? 'dues-status-paid' : (tx.status === 'Rejected' ? 'dues-status-due' : 'dues-status-pending');
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><strong>${escapeHtml(tx.receipt_no)}</strong><br/><small style="color:#777;">${escapeHtml((tx.created_at || '').split(' ')[0])}</small></td>
        <td>${escapeHtml(tx.obligation_title)}</td>
        <td>${escapeHtml(tx.method)}<br/><small style="color:#777;">${escapeHtml(tx.reference)}</small></td>
        <td><strong>$${Number(tx.amount).toFixed(2)}</strong></td>
        <td><span class="${cls}">${escapeHtml(tx.status)}</span></td>
        <td><button type="button" class="btn" style="padding:5px 10px; font-size:11.5px; background:#f4efe4; color:var(--green); border:1px solid var(--gold); border-radius:6px; cursor:pointer;" onclick="viewReceipt('${escapeHtml(tx.tx_id)}')">🧾 Receipt</button></td>
      `;
      hbody.appendChild(tr);
    });
  }

  // Notifications & Reminders
  const nlist = document.getElementById('member-notifications-list');
  const myRem = REMINDERS.filter(r => r.member_id === currentMember.id || r.member_id === 'ALL');
  if (myRem.length === 0) {
    nlist.innerHTML = `<p style="font-size:13px; color:#777;">No confirmations or balance reminders at this time.</p>`;
  } else {
    nlist.innerHTML = '';
    myRem.slice().reverse().slice(0, 8).forEach(r => {
      const div = document.createElement('div');
      div.className = 'notif-item' + (r.type === 'reminder' ? ' reminder' : '');
      div.innerHTML = `<strong style="color:var(--green); display:block;">${escapeHtml(r.title)}</strong><div style="margin:3px 0; color:#444;">${escapeHtml(r.message)}</div><small style="color:#888;">${escapeHtml(r.created_at)}</small>`;
      nlist.appendChild(div);
    });
  }
}

// Payment Modal & Platforms Logic
function openPaymentModal(oblId) {
  const sel = document.getElementById('pay-obligation-select');
  sel.innerHTML = '';
  OBLIGATIONS.forEach(o => {
    const opt = document.createElement('option');
    opt.value = o.id;
    opt.textContent = `${o.title} ($${Number(o.amount).toFixed(2)} — ${o.type})`;
    sel.appendChild(opt);
  });
  const custOpt = document.createElement('option');
  custOpt.value = 'CUSTOM';
  custOpt.textContent = '✨ Custom Donation / Event Fee / Other Contribution';
  sel.appendChild(custOpt);

  sel.value = oblId || 'CUSTOM';
  onPayObligationChange();
  renderPayMethodDetails();
  document.getElementById('pay-proof-input').value = '';
  document.getElementById('payment-modal').classList.add('active');
}

function closePaymentModal() {
  document.getElementById('payment-modal').classList.remove('active');
}

function onPayObligationChange() {
  const val = document.getElementById('pay-obligation-select').value;
  const customBox = document.getElementById('custom-pay-fields');
  const amtEl = document.getElementById('pay-amount');
  if (val === 'CUSTOM') {
    customBox.style.display = 'grid';
    amtEl.value = '';
    amtEl.placeholder = '0.00';
  } else {
    customBox.style.display = 'none';
    const found = OBLIGATIONS.find(o => o.id === val);
    if (found) amtEl.value = Number(found.amount).toFixed(2);
  }
}

function selectPaymentMethod(el) {
  document.querySelectorAll('.pay-method-opt').forEach(b => b.classList.remove('active'));
  el.classList.add('active');
  selectedPayMethod = el.getAttribute('data-method');
  renderPayMethodDetails();
}

function renderPayMethodDetails() {
  const box = document.getElementById('pay-method-details');
  const btn = document.getElementById('pay-submit-btn');
  const m = selectedPayMethod;
  const amt = Number(document.getElementById('pay-amount').value || 0).toFixed(2);

  if (m === 'Credit / Debit Card') {
    box.innerHTML = `
      <div style="font-weight:700; color:var(--green); font-size:13px; margin-bottom:10px;">💳 Instant Credit / Debit Card Checkout ($${amt})</div>
      <div style="margin-bottom:8px;">
        <input type="text" id="card-holder" placeholder="Cardholder Full Name" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>
      </div>
      <div style="margin-bottom:8px;">
        <input type="text" id="card-number" maxlength="19" placeholder="Card Number (e.g. 4242 •••• •••• 4242)" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>
      </div>
      <div class="portal-form-row">
        <input type="text" id="card-exp" maxlength="7" placeholder="MM / YY" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>
        <input type="text" id="card-cvc" maxlength="4" placeholder="CVC" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>
      </div>`;
    btn.textContent = '💳 Pay Now & Generate Instant Receipt';
  } else if (m === 'PayPal') {
    box.innerHTML = `
      <div style="font-weight:700; color:var(--green); font-size:13px; margin-bottom:6px;">🅿️ PayPal Digital Payment</div>
      <p style="font-size:12.5px; color:#555; margin:0 0 8px;">Send <strong>$${amt}</strong> to <strong>treasurer@imolites.org</strong> or click below to launch PayPal.me, then paste your confirmation ID:</p>
      <a href="https://paypal.me/ImolitesUSA/${amt}" target="_blank" rel="noopener" class="btn" style="display:inline-block; background:#003087; color:#fff; font-size:12px; padding:7px 14px; border-radius:6px; margin-bottom:10px;">Open PayPal ($${amt}) ↗</a>
      <input type="text" id="pay-ref-input" placeholder="Enter PayPal Transaction ID / Confirmation #" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>`;
    btn.textContent = '🅿️ Confirm PayPal Payment & Issue Receipt';
  } else if (m === 'Venmo') {
    box.innerHTML = `
      <div style="font-weight:700; color:var(--green); font-size:13px; margin-bottom:6px;">📱 Venmo Digital Payment</div>
      <p style="font-size:12.5px; color:#555; margin:0 0 8px;">Send <strong>$${amt}</strong> to Venmo <strong>@ImolitesUSA</strong>, then enter your Venmo confirmation reference:</p>
      <a href="https://venmo.com/ImolitesUSA" target="_blank" rel="noopener" class="btn" style="display:inline-block; background:#008CFF; color:#fff; font-size:12px; padding:7px 14px; border-radius:6px; margin-bottom:10px;">Open Venmo (@ImolitesUSA) ↗</a>
      <input type="text" id="pay-ref-input" placeholder="Enter Venmo Transaction Reference" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>`;
    btn.textContent = '📱 Confirm Venmo Payment & Issue Receipt';
  } else if (m === 'Zelle' || m === 'CashApp') {
    const dest = m === 'Zelle' ? 'payments@imolites.org' : '$ImolitesUSA';
    box.innerHTML = `
      <div style="font-weight:700; color:var(--green); font-size:13px; margin-bottom:6px;">Send via ${m}</div>
      <p style="font-size:12.5px; color:#555; margin:0 0 8px;">Transfer <strong>$${amt}</strong> to <strong>${dest}</strong> (Memo: your name) and enter confirmation # or upload your transfer slip below:</p>
      <input type="text" id="pay-ref-input" placeholder="Transfer Confirmation / Memo Reference" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>`;
    btn.textContent = `📤 Submit ${m} Payment for Verification`;
  } else {
    box.innerHTML = `
      <div style="font-weight:700; color:var(--green); font-size:13px; margin-bottom:6px;">Offline / Manual ${m} Payment Submission</div>
      <p style="font-size:12.5px; color:#555; margin:0 0 8px;">Enter your Check #, Bank Wire Reference, or Cash Receipt details. Treasury will verify and credit your account:</p>
      <input type="text" id="pay-ref-input" placeholder="e.g. Check #1084 / Chase Wire Ref / Cash to FinSec" style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:13px;" required/>`;
    btn.textContent = `📤 Submit ${m} Record for Verification`;
  }
}

async function submitMemberPayment(e) {
  e.preventDefault();
  if (!currentMember) return;

  const oblId = document.getElementById('pay-obligation-select').value;
  let oblTitle = '', oblCat = 'Dues';
  if (oblId === 'CUSTOM') {
    oblTitle = document.getElementById('pay-custom-title').value.trim() || 'Club Contribution';
    oblCat = document.getElementById('pay-custom-cat').value;
  } else {
    const found = OBLIGATIONS.find(o => o.id === oblId);
    oblTitle = found ? found.title : 'Club Payment';
    oblCat = found ? found.type : 'Dues';
  }

  const amount = parseFloat(document.getElementById('pay-amount').value || '0');
  if (amount <= 0) { alert('Please enter a valid payment amount.'); return; }

  let ref = '';
  if (selectedPayMethod === 'Credit / Debit Card') {
    const rawNum = (document.getElementById('card-number')?.value || '').replace(/\D/g, '');
    const last4 = rawNum.slice(-4) || '0000';
    ref = 'Card ending ' + last4;
  } else {
    ref = document.getElementById('pay-ref-input')?.value.trim() || selectedPayMethod;
  }

  let proofData = '';
  const slipFile = document.getElementById('pay-proof-input').files?.[0];
  if (slipFile) {
    try { proofData = await compressMemberPhoto(slipFile, 800, 0.8); } catch(err) {}
  }

  const fd = new FormData();
  fd.append('api_action', 'record_payment');
  fd.append('member_id', currentMember.id);
  fd.append('member_name', currentMember.name);
  fd.append('member_email', currentMember.email);
  fd.append('obligation_id', oblId);
  fd.append('obligation_title', oblTitle);
  fd.append('category', oblCat);
  fd.append('amount', amount.toFixed(2));
  fd.append('method', selectedPayMethod);
  fd.append('reference', ref);
  if (proofData) fd.append('proof_data', proofData);

  const res = await postMembersApi(fd);
  let createdTx = null;
  if (res && res.success && res.transaction) {
    createdTx = res.transaction;
    if (res.transactions) TRANSACTIONS = res.transactions;
    if (res.reminders) REMINDERS = res.reminders;
  } else if (res && !res.success) {
    alert(res.message); return;
  } else {
    const isInstant = ['Credit / Debit Card', 'PayPal', 'Venmo'].includes(selectedPayMethod) && ref;
    const status = isInstant ? 'Paid' : 'Pending Verification';
    createdTx = {
      tx_id: 'TXN-' + Date.now(),
      receipt_no: 'IMO-REC-2026-' + String(TRANSACTIONS.length + 1).padStart(4, '0'),
      member_id: currentMember.id, member_name: currentMember.name, member_email: currentMember.email,
      obligation_id: oblId, obligation_title: oblTitle, category: oblCat,
      amount: Number(amount.toFixed(2)), method: selectedPayMethod, reference: ref,
      proof_image: proofData || null, status, recorded_by: currentMember.id,
      created_at: new Date().toISOString().replace('T', ' ').slice(0, 19)
    };
    TRANSACTIONS.unshift(createdTx);
    REMINDERS.push({
      id: 'CONF-' + Date.now(), member_id: currentMember.id, type: 'confirmation',
      title: status === 'Paid' ? `Payment Confirmed (${createdTx.receipt_no})` : 'Payment Proof Received',
      message: status === 'Paid'
        ? `Payment confirmed! $${createdTx.amount.toFixed(2)} for ${oblTitle} via ${selectedPayMethod}. Official Receipt: ${createdTx.receipt_no}.`
        : `Payment slip submitted for $${createdTx.amount.toFixed(2)} (${oblTitle} via ${selectedPayMethod}). Pending Financial Secretary verification.`,
      created_at: new Date().toLocaleDateString()
    });
  }

  saveLocalCaches();
  closePaymentModal();
  populateUserData();
  renderFinancialTab();
  if (isExecRole(currentMember.role)) renderExecutiveDashboard();
  viewReceipt(createdTx.tx_id);
}

function viewReceipt(txId) {
  const tx = TRANSACTIONS.find(t => t.tx_id === txId);
  if (!tx) return;
  document.getElementById('receipt-no').textContent = tx.receipt_no;
  document.getElementById('receipt-date').textContent = (tx.created_at || '').split(' ')[0];
  document.getElementById('receipt-member').textContent = tx.member_name;
  document.getElementById('receipt-member-id').textContent = tx.member_id;
  document.getElementById('receipt-method').textContent = tx.method;
  document.getElementById('receipt-ref').textContent = tx.reference || '—';
  document.getElementById('receipt-purpose').textContent = tx.obligation_title;
  document.getElementById('receipt-amount').textContent = '$' + Number(tx.amount).toFixed(2);

  const box = document.getElementById('receipt-status-box');
  const lbl = document.getElementById('receipt-status-label');
  if (tx.status === 'Paid') {
    box.style.background = '#eaf4ee'; box.style.borderColor = '#b7dfc3';
    lbl.style.color = '#1b5e20'; lbl.textContent = 'STATUS: OFFICIAL CLEARED & CONFIRMED';
  } else {
    box.style.background = '#fff8e1'; box.style.borderColor = '#fcd34d';
    lbl.style.color = '#b45309'; lbl.textContent = 'STATUS: ' + tx.status.toUpperCase();
  }
  document.getElementById('receipt-modal').classList.add('active');
}

function closeReceiptModal() {
  document.getElementById('receipt-modal').classList.remove('active');
}

// Tab 4: Searchable Membership & Business Directory
function populateDirectory(members) {
  const container = document.getElementById('directory-container');
  container.innerHTML = '';

  const totalCount = ALL_MEMBERS.length;
  const bizCount = ALL_MEMBERS.filter(m => getMemberBusinesses(m).length > 0).length;
  const execCount = ALL_MEMBERS.filter(m => isExecRole(m.role)).length;

  document.getElementById('tab-dir-count').textContent = totalCount;
  document.getElementById('btn-count-all').textContent = totalCount;
  document.getElementById('btn-count-biz').textContent = bizCount;
  document.getElementById('btn-count-exec').textContent = execCount;

  if (members.length === 0) {
    container.innerHTML = `
      <div style="grid-column: 1 / -1; background:#ffffff; border:2px dashed #c8d4cc; border-radius:12px; padding:40px 20px; text-align:center; color:#666;">
        <span style="font-size:38px; display:block; margin-bottom:8px;">👥</span>
        <h4 style="margin:0 0 6px; color:var(--green); font-size:18px;">No Matching Members Found</h4>
        <p style="margin:0; font-size:13.5px;">As club members create accounts and publish their business profiles, they will appear right here.</p>
      </div>`;
    return;
  }

  members.forEach((m) => {
    const card = document.createElement('div');
    card.className = 'member-card';
    const origin = [m.hometown, m.lga].filter(Boolean).join(', ') || 'Imo State';
    const bizList = getMemberBusinesses(m);

    const bizBoxesHtml = bizList.length > 0
      ? bizList.map(biz => {
          const site = safeUrl(biz.website);
          return `
            <div class="business-box">
              ${biz.photo ? `<img src="${escapeHtml(biz.photo)}" alt="${escapeHtml(biz.name)}" class="biz-directory-thumb"/>` : ''}
              <div style="font-weight:700; color:var(--green); font-size:13px; display:flex; justify-content:space-between; gap:6px;">
                <span>💼 ${escapeHtml(biz.name)}</span>
                <span style="font-size:11px; background:#e8f4ed; color:#1b5e20; padding:1px 6px; border-radius:4px;">${escapeHtml(biz.category)}</span>
              </div>
              <p style="margin:4px 0 6px; font-size:12px; color:#555;">${escapeHtml(biz.desc)}</p>
              <div style="font-size:11.5px; color:#666;">
                ${biz.phone ? `<span>📞 ${escapeHtml(biz.phone)}</span> · ` : ''}
                ${biz.address ? `<span>📍 ${escapeHtml(biz.address)}</span>` : ''}
                ${site ? `<br/><a href="${escapeHtml(site)}" target="_blank" rel="noopener" style="color:var(--green); font-weight:700; text-decoration:underline;">Visit Business Website ↗</a>` : ''}
              </div>
            </div>
          `;
        }).join('')
      : `<div style="font-size:11.5px; color:#999; font-style:italic; margin-top:auto;">No public business published yet.</div>`;

    card.innerHTML = `
      <div class="member-card-header">
        <img src="${escapeHtml(m.photo || 'assets/crest-logo.png')}" alt="${escapeHtml(m.name)}" class="member-card-avatar"/>
        <div>
          <h4 style="font-family:'Playfair Display',serif; color:var(--green); margin:0 0 2px; font-size:16px;">${escapeHtml(m.name)}</h4>
          <div style="font-size:12px; color:var(--gold); font-weight:700;">${escapeHtml(m.role_label || 'Club Member')}</div>
          <div style="font-size:11.5px; color:#556c60;">${escapeHtml(m.occupation || 'Member')} · ${escapeHtml(origin)}</div>
        </div>
      </div>
      <div style="font-size:12px; color:#556c60; margin-bottom:8px; display:flex; flex-wrap:wrap; gap:8px;">
        <span>✉️ ${escapeHtml(m.email)}</span>
        ${m.phone ? `<span>📞 ${escapeHtml(m.phone)}</span>` : ''}
      </div>
      ${bizBoxesHtml}
    `;
    container.appendChild(card);
  });
}

function filterDirectory() {
  const q = document.getElementById('directory-search').value.toLowerCase();
  const filtered = ALL_MEMBERS.filter(m =>
    (m.name || '').toLowerCase().includes(q) ||
    (m.email || '').toLowerCase().includes(q) ||
    (m.occupation || '').toLowerCase().includes(q) ||
    (m.hometown || '').toLowerCase().includes(q) ||
    (m.lga || '').toLowerCase().includes(q) ||
    getMemberBusinesses(m).some(b =>
      (b.name || '').toLowerCase().includes(q) ||
      (b.category || '').toLowerCase().includes(q) ||
      (b.desc || '').toLowerCase().includes(q) ||
      (b.address || '').toLowerCase().includes(q)
    )
  );
  populateDirectory(filtered);
}

function filterDirectoryCategory(cat, btn) {
  document.querySelectorAll('#tab-directory .filter').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  if (cat === 'all') populateDirectory(ALL_MEMBERS);
  else if (cat === 'business') populateDirectory(ALL_MEMBERS.filter(m => getMemberBusinesses(m).length > 0));
  else if (cat === 'executive') populateDirectory(ALL_MEMBERS.filter(m => isExecRole(m.role)));
}

// ==========================================
// TAB 5: EXECUTIVE & FINANCIAL MANAGEMENT
// ==========================================
function renderExecutiveDashboard() {
  if (!currentMember || !isExecRole(currentMember.role)) return;

  const paidTxs = TRANSACTIONS.filter(t => t.status === 'Paid');
  const pendTxs = TRANSACTIONS.filter(t => t.status === 'Pending Verification');
  const totalCollected = paidTxs.reduce((s, t) => s + Number(t.amount || 0), 0);
  const totalPend = pendTxs.reduce((s, t) => s + Number(t.amount || 0), 0);

  let totalOutstanding = 0;
  ALL_MEMBERS.forEach(m => { totalOutstanding += calculateMemberFinancials(m.id).balanceDue; });

  document.getElementById('exec-kpi-collected').textContent = '$' + totalCollected.toFixed(2);
  document.getElementById('exec-kpi-pending').textContent = '$' + totalPend.toFixed(2);
  document.getElementById('exec-kpi-pending-cnt').textContent = `${pendTxs.length} awaiting review`;
  document.getElementById('exec-kpi-members').textContent = ALL_MEMBERS.length;
  document.getElementById('exec-kpi-outstanding').textContent = '$' + totalOutstanding.toFixed(2);

  // Populate Member & Obligation Dropdowns for Manual Entry
  const mSel = document.getElementById('admin-pay-member');
  mSel.innerHTML = '';
  if (ALL_MEMBERS.length === 0) {
    const opt = document.createElement('option');
    opt.value = ''; opt.textContent = 'No registered members yet';
    mSel.appendChild(opt);
  } else {
    ALL_MEMBERS.forEach(m => {
      const opt = document.createElement('option');
      opt.value = m.id; opt.textContent = `${m.name} (${m.email || 'Member'})`;
      mSel.appendChild(opt);
    });
  }

  const oSel = document.getElementById('admin-pay-obligation');
  oSel.innerHTML = '';
  OBLIGATIONS.forEach(o => {
    const opt = document.createElement('option');
    opt.value = o.id; opt.textContent = `${o.title} ($${Number(o.amount).toFixed(2)})`;
    oSel.appendChild(opt);
  });
  const cust = document.createElement('option');
  cust.value = 'CUSTOM'; cust.textContent = 'Custom Donation / Fee / Adjustment';
  oSel.appendChild(cust);
  syncAdminPayAmount();

  // Pending Verification Queue
  const pBody = document.getElementById('exec-pending-tbody');
  pBody.innerHTML = '';
  if (pendTxs.length === 0) {
    pBody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:#777; padding:20px;">No pending payments to verify. All submissions are up to date.</td></tr>`;
  } else {
    pendTxs.forEach(tx => {
      const slipBtn = tx.proof_image ? ` · <a href="${escapeHtml(tx.proof_image)}" target="_blank" style="color:var(--green); text-decoration:underline;">View Slip</a>` : '';
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><strong>${escapeHtml(tx.receipt_no)}</strong><br/><small>${escapeHtml((tx.created_at || '').split(' ')[0])}</small></td>
        <td>${escapeHtml(tx.member_name)}<br/><small>${escapeHtml(tx.member_email || '')}</small></td>
        <td>${escapeHtml(tx.obligation_title)}</td>
        <td>${escapeHtml(tx.method)}<br/><small>${escapeHtml(tx.reference)}${slipBtn}</small></td>
        <td><strong>$${Number(tx.amount).toFixed(2)}</strong></td>
        <td style="white-space:nowrap;">
          <button type="button" class="btn" style="padding:5px 10px; font-size:11.5px; background:#107e3e; color:#fff; border:none; border-radius:5px; cursor:pointer;" onclick="verifyTx('${escapeHtml(tx.tx_id)}', 'Paid')">✅ Approve</button>
          <button type="button" class="btn" style="padding:5px 10px; font-size:11.5px; background:#c92a2a; color:#fff; border:none; border-radius:5px; cursor:pointer;" onclick="verifyTx('${escapeHtml(tx.tx_id)}', 'Rejected')">❌ Reject</button>
        </td>`;
      pBody.appendChild(tr);
    });
  }

  // Full Transaction Ledger
  const q = (document.getElementById('exec-tx-search')?.value || '').toLowerCase();
  const sf = document.getElementById('exec-tx-status-filter')?.value || 'ALL';
  const filteredTx = TRANSACTIONS.filter(tx => {
    if (sf !== 'ALL' && tx.status !== sf) return false;
    if (!q) return true;
    return (tx.member_name || '').toLowerCase().includes(q) ||
           (tx.receipt_no || '').toLowerCase().includes(q) ||
           (tx.method || '').toLowerCase().includes(q) ||
           (tx.obligation_title || '').toLowerCase().includes(q);
  });

  const lBody = document.getElementById('exec-ledger-tbody');
  lBody.innerHTML = '';
  if (filteredTx.length === 0) {
    lBody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:#777; padding:20px;">No transactions match current filters.</td></tr>`;
  } else {
    filteredTx.forEach(tx => {
      const cls = tx.status === 'Paid' ? 'dues-status-paid' : (tx.status === 'Rejected' ? 'dues-status-due' : 'dues-status-pending');
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><strong>${escapeHtml(tx.receipt_no)}</strong><br/><small>${escapeHtml((tx.created_at || '').split(' ')[0])}</small></td>
        <td>${escapeHtml(tx.member_name)}</td>
        <td>${escapeHtml(tx.obligation_title)}</td>
        <td>${escapeHtml(tx.method)}<br/><small>${escapeHtml(tx.reference)}</small></td>
        <td><strong>$${Number(tx.amount).toFixed(2)}</strong></td>
        <td><span class="${cls}">${escapeHtml(tx.status)}</span></td>`;
      lBody.appendChild(tr);
    });
  }

  // Membership & RBAC Roster Table
  const emBody = document.getElementById('exec-members-tbody');
  emBody.innerHTML = '';
  if (ALL_MEMBERS.length === 0) {
    emBody.innerHTML = `<tr><td colspan="5" style="text-align:center; color:#777; padding:20px;">No members registered yet.</td></tr>`;
  } else {
    ALL_MEMBERS.forEach(m => {
      const f = calculateMemberFinancials(m.id);
      const roleOpts = ['member', 'secretary', 'treasurer', 'financial_secretary', 'president', 'admin']
        .map(r => `<option value="${r}" ${(m.role || 'member') === r ? 'selected' : ''}>${r.replace('_', ' ').toUpperCase()}</option>`).join('');
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><strong>${escapeHtml(m.name)}</strong><br/><small>${escapeHtml(m.occupation || 'Member')}</small></td>
        <td>${escapeHtml(m.email)}<br/><small>${escapeHtml([m.hometown, m.lga].filter(Boolean).join(', '))}</small></td>
        <td>Paid: <strong style="color:#107e3e;">$${f.totalPaid.toFixed(2)}</strong><br/>Due: <strong style="color:${f.balanceDue > 0 ? '#c92a2a' : '#107e3e'};">$${f.balanceDue.toFixed(2)}</strong></td>
        <td>
          <select onchange="changeMemberRole('${escapeHtml(m.id)}', this.value)" style="padding:5px 8px; border-radius:6px; border:1px solid #ccc; font-size:12px;">
            ${roleOpts}
          </select>
        </td>
        <td>
          <button type="button" class="btn" style="padding:5px 10px; font-size:11.5px; background:#fffbeb; color:#92400e; border:1px solid #d97706; border-radius:6px; cursor:pointer;" onclick="sendReminderToMember('${escapeHtml(m.id)}')">🔔 Remind</button>
        </td>`;
      emBody.appendChild(tr);
    });
  }
}

function syncAdminPayAmount() {
  const id = document.getElementById('admin-pay-obligation').value;
  const f = OBLIGATIONS.find(o => o.id === id);
  document.getElementById('admin-pay-amount').value = f ? Number(f.amount).toFixed(2) : '';
}

async function handleAdminManualPayment(e) {
  e.preventDefault();
  const memberId = document.getElementById('admin-pay-member').value;
  if (!memberId) { alert('Please register at least one member first.'); return; }
  const oblId = document.getElementById('admin-pay-obligation').value;
  const f = OBLIGATIONS.find(o => o.id === oblId);
  const oblTitle = f ? f.title : 'Manual Payment / Donation';
  const category = f ? f.type : 'Dues';
  const amount = parseFloat(document.getElementById('admin-pay-amount').value || '0');
  const method = document.getElementById('admin-pay-method').value;
  const ref = document.getElementById('admin-pay-ref').value.trim();

  const fd = new FormData();
  fd.append('api_action', 'admin_record_manual');
  fd.append('member_id', memberId);
  fd.append('obligation_id', oblId);
  fd.append('obligation_title', oblTitle);
  fd.append('category', category);
  fd.append('amount', amount.toFixed(2));
  fd.append('method', method);
  fd.append('reference', ref);

  const res = await postMembersApi(fd);
  if (res && res.success) {
    TRANSACTIONS = res.transactions || TRANSACTIONS;
    REMINDERS = res.reminders || REMINDERS;
  } else if (res && !res.success) {
    alert(res.message); return;
  } else {
    const m = ALL_MEMBERS.find(x => x.id === memberId);
    const rec = 'IMO-REC-2026-' + String(TRANSACTIONS.length + 1).padStart(4, '0');
    TRANSACTIONS.unshift({
      tx_id: 'TXN-' + Date.now(), receipt_no: rec, member_id: m.id, member_name: m.name, member_email: m.email,
      obligation_id: oblId, obligation_title: oblTitle, category, amount: Number(amount.toFixed(2)),
      method, reference: ref, status: 'Paid', recorded_by: currentMember.id,
      created_at: new Date().toISOString().replace('T', ' ').slice(0, 19)
    });
    REMINDERS.push({
      id: 'MAN-' + Date.now(), member_id: m.id, type: 'confirmation',
      title: `Manual Payment Credited (${rec})`,
      message: `Treasury recorded $${amount.toFixed(2)} for ${oblTitle} via ${method}. Receipt: ${rec}.`,
      created_at: new Date().toLocaleDateString()
    });
  }
  saveLocalCaches();
  renderFinancialTab();
  renderExecutiveDashboard();
  alert('✅ Manual payment recorded and official receipt generated!');
}

async function verifyTx(txId, decision) {
  const fd = new FormData();
  fd.append('api_action', 'admin_verify_tx');
  fd.append('tx_id', txId);
  fd.append('decision', decision);
  const res = await postMembersApi(fd);
  if (res && res.success) {
    TRANSACTIONS = res.transactions || TRANSACTIONS;
    REMINDERS = res.reminders || REMINDERS;
  } else {
    const tx = TRANSACTIONS.find(t => t.tx_id === txId);
    if (tx) tx.status = decision;
  }
  saveLocalCaches();
  populateUserData();
  renderFinancialTab();
  renderExecutiveDashboard();
}

async function handleAdminAddObligation(e) {
  e.preventDefault();
  const title = document.getElementById('new-obl-title').value.trim();
  const type = document.getElementById('new-obl-type').value;
  const amount = parseFloat(document.getElementById('new-obl-amount').value || '0');
  const period = document.getElementById('new-obl-period').value.trim();
  const due = document.getElementById('new-obl-due').value;
  const desc = document.getElementById('new-obl-desc').value.trim();

  const fd = new FormData();
  fd.append('api_action', 'admin_add_obligation');
  fd.append('title', title);
  fd.append('type', type);
  fd.append('amount', amount.toFixed(2));
  fd.append('period', period);
  fd.append('due_date', due);
  fd.append('desc', desc);

  const res = await postMembersApi(fd);
  if (res && res.success && res.obligations) {
    OBLIGATIONS = res.obligations;
  } else {
    OBLIGATIONS.push({ id: 'OBL-' + Date.now(), title, type, period, amount: Number(amount.toFixed(2)), due_date: due, desc });
  }
  saveLocalCaches();
  e.target.reset();
  populateUserData();
  renderFinancialTab();
  renderExecutiveDashboard();
  alert('✅ New club obligation added for all members!');
}

async function changeMemberRole(memberId, role) {
  const fd = new FormData();
  fd.append('api_action', 'admin_set_role');
  fd.append('member_id', memberId);
  fd.append('role', role);
  const res = await postMembersApi(fd);
  if (res && res.success && res.all_members) {
    ALL_MEMBERS = res.all_members;
  } else {
    const m = ALL_MEMBERS.find(x => x.id === memberId);
    const rMap = { admin: 'Club Administrator', president: 'Club President', financial_secretary: 'Financial Secretary', treasurer: 'Treasurer', secretary: 'General Secretary', member: 'Club Member' };
    if (m) { m.role = role; m.role_label = rMap[role] || 'Club Member'; }
  }
  saveLocalCaches();
  renderExecutiveDashboard();
  populateDirectory(ALL_MEMBERS);
}

async function sendReminderToMember(targetId) {
  const fd = new FormData();
  fd.append('api_action', 'admin_send_reminder');
  fd.append('member_id', targetId);
  const res = await postMembersApi(fd);
  if (res && res.success && res.reminders) {
    REMINDERS = res.reminders;
  } else {
    ALL_MEMBERS.forEach(m => {
      if (targetId !== 'ALL' && m.id !== targetId) return;
      REMINDERS.push({
        id: 'REM-' + Date.now() + Math.random(), member_id: m.id, type: 'reminder',
        title: 'Outstanding Balance Reminder',
        message: 'Reminder: Please review your club dues/levies balance and submit your payment or transfer slip.',
        created_at: new Date().toLocaleDateString()
      });
    });
  }
  saveLocalCaches();
  renderFinancialTab();
  alert('🔔 Automated outstanding balance reminder dispatched!');
}

function exportFinancialCsv() {
  const headers = ['Receipt No', 'Date', 'Member ID', 'Member Name', 'Email', 'Obligation', 'Category', 'Platform/Method', 'Reference', 'Amount USD', 'Status'];
  const rows = TRANSACTIONS.map(tx => [
    tx.receipt_no, tx.created_at, tx.member_id, tx.member_name, tx.member_email,
    tx.obligation_title, tx.category, tx.method, tx.reference, Number(tx.amount).toFixed(2), tx.status
  ].map(v => `"${String(v || '').replace(/"/g, '""')}"`).join(','));
  const csv = [headers.join(','), ...rows].join('\r\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'imolites_financial_report_' + new Date().toISOString().split('T')[0] + '.csv';
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

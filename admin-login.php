<?php
require 'db.php';
require 'admin-auth.php';

// Already logged in? go to dashboard
if (!empty($_SESSION['admin_user_id'])) {
    header("Location: /admin.php?page=orders");
    exit;
}

$err = '';
$info = $_GET['msg'] ?? '';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// Basic brute-force protection
if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['login_block_until'])) $_SESSION['login_block_until'] = 0;

$now = time();
if ($_SESSION['login_block_until'] > $now) {
    $err = "Too many attempts. Try again in " . ($_SESSION['login_block_until'] - $now) . " seconds.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$err) {

    // CSRF check
    $postedCsrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf, $postedCsrf)) {
        $err = "Invalid request. Refresh and try again.";
    } else {

        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $err = "Username and password required.";
        } else {

            // Block if too many attempts
            if ($_SESSION['login_attempts'] >= 8) {
                $_SESSION['login_block_until'] = time() + 60; // 60 sec block
                $_SESSION['login_attempts'] = 0;
                $err = "Too many attempts. Try again later.";
            } else {

                $stmt = $conn->prepare("SELECT id, username, password_hash, is_active FROM admin_users WHERE username = ? LIMIT 1");
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $res = $stmt->get_result();
                $admin = $res ? $res->fetch_assoc() : null;
                $stmt->close();

                $ok = false;

                if ($admin && (int)$admin['is_active'] === 1) {
                    $ok = password_verify($password, $admin['password_hash']);
                }

                if ($ok) {
                    session_regenerate_id(true);

                    $_SESSION['admin_user_id'] = (int)$admin['id'];
                    $_SESSION['admin_username'] = (string)$admin['username'];

                    // reset limiter
                    $_SESSION['login_attempts'] = 0;
                    $_SESSION['login_block_until'] = 0;

                    // update last login
                    $u = $conn->prepare("UPDATE admin_users SET last_login_at = NOW() WHERE id = ?");
                    $u->bind_param("i", $_SESSION['admin_user_id']);
                    $u->execute();
                    $u->close();

                    header("Location: /admin.php?page=orders");
                    exit;
                } else {
                    $_SESSION['login_attempts'] += 1;
                    $err = "Invalid username or password.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Admin Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:system-ui;background:#f3f4f6;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center;}
    .card{background:#fff;border-radius:12px;padding:22px;width:92%;max-width:420px;box-shadow:0 10px 30px rgba(0,0,0,.06)}
    h1{margin:0 0 14px;font-size:1.3rem}
    label{display:block;margin:10px 0 6px;font-weight:600;color:#111827}
    input{width:100%;padding:12px;border:1px solid #e5e7eb;border-radius:10px;font-size:1rem}
    button{width:100%;margin-top:14px;padding:12px;border:0;border-radius:10px;background:#2563eb;color:#fff;font-weight:700;font-size:1rem;cursor:pointer}
    .msg{margin:10px 0;padding:10px;border-radius:10px;font-size:.95rem}
    .err{background:#fee2e2;color:#991b1b}
    .ok{background:#dcfce7;color:#166534}
    small{color:#6b7280}
  </style>
</head>
<body>
  <div class="card">
    <h1>EightBD Admin Login</h1>

    <?php if ($info): ?>
      <div class="msg ok"><?= htmlspecialchars($info) ?></div>
    <?php endif; ?>

    <?php if ($err): ?>
      <div class="msg err"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

      <label>Username</label>
      <input type="text" name="username" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <button type="submit">Login</button>
      <div style="margin-top:10px;">
        <small>Tip: Use HTTPS for admin panel.</small>
      </div>
    </form>
  </div>
</body>
</html>

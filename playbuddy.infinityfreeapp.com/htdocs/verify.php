<?php
require_once __DIR__ . '/helpers.php';

$token = $_GET['token'] ?? '';
$ok = false;

if ($token) {
    $stmt = db()->prepare('SELECT id FROM users WHERE verify_token = ?');
    $stmt->execute([$token]);
    $u = $stmt->fetch();
    if ($u) {
        $stmt = db()->prepare('UPDATE users SET verified = 1, verify_token = NULL WHERE id = ?');
        $stmt->execute([$u['id']]);
        $ok = true;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Email Verification</title>
<style>
body{font-family:system-ui,sans-serif;background:#f0f4f8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
.box{background:#fff;padding:40px;border-radius:14px;box-shadow:0 10px 40px rgba(0,0,0,.08);max-width:420px;text-align:center}
.icon{font-size:60px;margin-bottom:15px}
h1{color:#2d3748;margin:0 0 10px}
p{color:#4a5568;line-height:1.6}
a{display:inline-block;margin-top:20px;background:#2b6cb0;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:600}
a:hover{background:#2c5282}
</style>
</head>
<body>
<div class="box">
<?php if ($ok): ?>
  <div class="icon">✅</div>
  <h1>Email Verified!</h1>
  <p>Your PlayBuddy account is now active. You can start finding players near you.</p>
  <a href="<?= APP_URL ?>/">Go to PlayBuddy</a>
<?php else: ?>
  <div class="icon">❌</div>
  <h1>Invalid Link</h1>
  <p>This verification link is invalid or has already been used.</p>
  <a href="<?= APP_URL ?>/">Back to PlayBuddy</a>
<?php endif; ?>
</div>
</body>
</html>
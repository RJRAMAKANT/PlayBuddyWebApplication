<?php
require_once __DIR__ . '/helpers.php';

$sent = send_email(
    'ramakantagahan1999@gmail.com',   // ← replace with your real email
    'Test User',
    'PlayBuddy SMTP Test',
    '<h2>It works! 🎉</h2><p>If you see this, Gmail SMTP is configured correctly.</p>'
);

echo $sent ? '✅ Email sent! Check your inbox.' : '❌ Failed. Check error_log for details.';
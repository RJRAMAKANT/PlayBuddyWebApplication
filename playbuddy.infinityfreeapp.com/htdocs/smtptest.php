<?php
require_once __DIR__ . '/config.php';

echo "<pre>";
echo "SMTP Host: " . SMTP_HOST . "\n";
echo "SMTP Port: " . SMTP_PORT . "\n";
echo "SMTP User: " . SMTP_USER . "\n";
echo "SMTP Pass length: " . strlen(SMTP_PASS) . " chars (should be 16)\n";
echo "Pass first 4: " . substr(SMTP_PASS, 0, 4) . "****\n\n";

// Test 1: Connect to Gmail on 465 (SSL)
echo "Test 1: Connecting to ssl://smtp.gmail.com:465...\n";
$ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
$s1 = @stream_socket_client('ssl://smtp.gmail.com:465', $e1, $m1, 10, STREAM_CLIENT_CONNECT, $ctx);
if ($s1) {
    echo "  ✅ Connected on 465\n";
    echo "  Server says: " . trim(fgets($s1)) . "\n";
    fclose($s1);
} else {
    echo "  ❌ Failed: $m1 ($e1)\n";
}

// Test 2: Connect to Gmail on 587 (TLS)
echo "\nTest 2: Connecting to smtp.gmail.com:587...\n";
$s2 = @stream_socket_client('tcp://smtp.gmail.com:587', $e2, $m2, 10);
if ($s2) {
    echo "  ✅ Connected on 587\n";
    echo "  Server says: " . trim(fgets($s2)) . "\n";
    fclose($s2);
} else {
    echo "  ❌ Failed: $m2 ($e2)\n";
}

// Test 3: Check if outbound is blocked entirely
echo "\nTest 3: Connecting to google.com:443...\n";
$s3 = @stream_socket_client('tcp://google.com:443', $e3, $m3, 10);
if ($s3) {
    echo "  ✅ Outbound connections work\n";
    fclose($s3);
} else {
    echo "  ❌ Outbound blocked: $m3 ($e3)\n";
}
echo "</pre>";
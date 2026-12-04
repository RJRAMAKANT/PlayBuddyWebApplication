<?php
define('DB_HOST', 'sql200.infinityfree.com');    // paste your host
define('DB_NAME', 'if0_43110289_Portfolio');       // paste your db name
define('DB_USER', 'if0_43110289');               // paste your db user
define('DB_PASS', 'Ramakanta12345');              // paste your db password
define('GEOAPIFY_KEY', '942ee4681c84402895eb713c1228507a');
define('SESSION_NAME', 'playpal_session');

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'ramakantgahan@gmail.com');       // your Gmail address
define('SMTP_PASS', 'heatplbxuafypgha');         // 16-char app password, NO spaces
define('SMTP_FROM', 'ramakantgahan@gmail.com');       // same as SMTP_USER usually
define('SMTP_FROM_NAME', 'PlayPal');

define('APP_NAME', 'PlayPal');
define('APP_URL', 'https://playbuddy.infinityfreeapp.com/');  // NO trailing slash
define('SESSION_NAME', 'playpal_session');

// Android app download button on the home page.
// Either a file inside htdocs (upload it to downloads/PlayBuddy.apk) or a full https:// link (GitHub release, Drive...).
define('APK_PATH', 'downloads/PlayBuddy.apk');
define('APK_VERSION', '1.0');
define('PLAY_STORE_URL', '');   // paste your Play Store link when published (optional)
define('IOS_APP_URL', '');      // paste your App Store / TestFlight link when published (optional)

function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed']));
        }
    }
    return $pdo;
}
<?php
// Shared helpers for the mobile-app features (versions, downloads, installs).
require_once __DIR__ . '/../helpers.php';

function pb_app_tables() {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db()->exec('CREATE TABLE IF NOT EXISTS pb_app_versions (
            id INT AUTO_INCREMENT PRIMARY KEY, version_name VARCHAR(20) NOT NULL, version_code INT NOT NULL,
            apk_file VARCHAR(120) NULL, apk_url VARCHAR(255) NULL, notes TEXT NULL,
            force_update TINYINT(1) NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_code (version_code)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        db()->exec('CREATE TABLE IF NOT EXISTS pb_app_devices (
            device_id VARCHAR(64) NOT NULL PRIMARY KEY, platform VARCHAR(12) NULL, version_name VARCHAR(20) NULL,
            version_code INT NOT NULL DEFAULT 0, user_id INT NULL, opens INT NOT NULL DEFAULT 1,
            first_seen TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, last_seen TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_seen (last_seen)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        db()->exec('CREATE TABLE IF NOT EXISTS pb_app_events (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, event VARCHAR(20) NOT NULL, device_id VARCHAR(64) NULL, user_id INT NULL,
            platform VARCHAR(12) NULL, version_name VARCHAR(20) NULL, source VARCHAR(20) NULL, ip_hash CHAR(16) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_ev (event, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        // admin switch: show the "new app available" message on the Home screen
        $c = db()->query("SHOW COLUMNS FROM pb_app_versions LIKE 'announce'")->fetch();
        if (!$c) db()->exec('ALTER TABLE pb_app_versions ADD COLUMN announce TINYINT(1) NOT NULL DEFAULT 1');
    } catch (Exception $e) { error_log('[PlayBuddy] app tables: ' . $e->getMessage()); }
}

// the version the admin wants to announce (newest active version with the message switched on), or null
function pb_announced_version() {
    pb_app_tables();
    try {
        $r = db()->query('SELECT * FROM pb_app_versions WHERE is_active = 1 AND announce = 1 ORDER BY version_code DESC LIMIT 1')->fetch();
        return $r ? $r : null;
    } catch (Exception $e) { return null; }
}

function pb_ip_hash() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    return substr(sha1($ip . (defined('SESSION_NAME') ? SESSION_NAME : 'pb')), 0, 16);
}

function pb_app_log($event, $deviceId = null, $platform = null, $versionName = null, $source = null) {
    try {
        $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        db()->prepare('INSERT INTO pb_app_events (event, device_id, user_id, platform, version_name, source, ip_hash) VALUES (?,?,?,?,?,?,?)')
            ->execute([$event, $deviceId, $uid, $platform, $versionName, $source, pb_ip_hash()]);
    } catch (Exception $e) {}
}

// newest active version (highest version_code), or null
function pb_latest_version() {
    pb_app_tables();
    try {
        $r = db()->query('SELECT * FROM pb_app_versions WHERE is_active = 1 ORDER BY version_code DESC LIMIT 1')->fetch();
        return $r ? $r : null;
    } catch (Exception $e) { return null; }
}

function pb_is_bot() {
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    return $ua === '' || preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|curl|wget/i', $ua);
}

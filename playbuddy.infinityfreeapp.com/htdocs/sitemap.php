<?php
// Dynamic XML sitemap: home page + every public tournament page.
// Submit  https://YOUR-SITE/sitemap.php  in Google Search Console and Bing Webmaster Tools.
ini_set('display_errors', '0');
require_once __DIR__ . '/helpers.php';
$base = rtrim(defined('APP_URL') ? APP_URL : 'https://ramakantagahan.free.je', '/');
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
echo "  <url><loc>$base/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>\n";
try {
    $rows = db()->query('SELECT id, title, image, created_at FROM pb_tournaments ORDER BY created_at DESC LIMIT 1000')->fetchAll();
    foreach ($rows as $r) {
        $loc = $base . '/tournament.php?id=' . (int)$r['id'];
        $mod = $r['created_at'] ? date('Y-m-d', strtotime($r['created_at'])) : date('Y-m-d');
        echo "  <url><loc>$loc</loc><lastmod>$mod</lastmod><changefreq>weekly</changefreq><priority>0.7</priority>";
        if (!empty($r['image'])) {
            echo '<image:image><image:loc>' . htmlspecialchars($base . '/api/tournament_image.php?id=' . (int)$r['id'], ENT_XML1) . '</image:loc><image:title>' . htmlspecialchars($r['title'], ENT_XML1) . '</image:title></image:image>';
        }
        echo "</url>\n";
    }
} catch (Exception $e) {}
echo "</urlset>\n";

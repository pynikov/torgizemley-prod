<?php
require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$db = Database::getInstance();

// Определяем базовый URL
$base_url = BASE_URL;
$base_url = rtrim($base_url, '/');

echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

// Главная страница
echo '  <url>' . PHP_EOL;
echo '    <loc>' . htmlspecialchars($base_url . '/') . '</loc>' . PHP_EOL;
echo '    <changefreq>daily</changefreq>' . PHP_EOL;
echo '    <priority>1.0</priority>' . PHP_EOL;
echo '  </url>' . PHP_EOL;

// Основные разделы
$sections = [
    ['url' => '/catalog', 'changefreq' => 'weekly', 'priority' => '0.9'],
    ['url' => '/reviews', 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['url' => '/articles', 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['url' => '/contacts', 'changefreq' => 'monthly', 'priority' => '0.7'],
];

foreach ($sections as $section) {
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($base_url . $section['url']) . '</loc>' . PHP_EOL;
    echo '    <changefreq>' . $section['changefreq'] . '</changefreq>' . PHP_EOL;
    echo '    <priority>' . $section['priority'] . '</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}

// Статические страницы
$pages = $db->fetchAll("SELECT slug, updated_at FROM pages WHERE status = 'published' AND noindex=0 ORDER BY slug");
foreach ($pages as $page) {
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($base_url . '/page/' . $page['slug']) . '</loc>' . PHP_EOL;
    if ($page['updated_at']) {
        echo '    <lastmod>' . date('Y-m-d', strtotime($page['updated_at'])) . '</lastmod>' . PHP_EOL;
    }
    echo '    <changefreq>monthly</changefreq>' . PHP_EOL;
    echo '    <priority>0.7</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}

// Лоты (объекты)
$lots = $db->fetchAll("SELECT slug, NULL AS updated_at FROM lots WHERE slug IS NOT NULL AND slug != '' ORDER BY id DESC LIMIT 5000");
foreach ($lots as $lot) {
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($base_url . '/object/' . $lot['slug']) . '</loc>' . PHP_EOL;
    if ($lot['updated_at']) {
        echo '    <lastmod>' . date('Y-m-d', strtotime($lot['updated_at'])) . '</lastmod>' . PHP_EOL;
    }
    echo '    <changefreq>weekly</changefreq>' . PHP_EOL;
    echo '    <priority>0.8</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}

// Статьи
$articles = $db->fetchAll("SELECT slug, updated_at FROM articles WHERE status = 'published' AND no_index=0 ORDER BY id DESC LIMIT 500");
foreach ($articles as $article) {
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($base_url . '/article/' . $article['slug']) . '</loc>' . PHP_EOL;
    if ($article['updated_at']) {
        echo '    <lastmod>' . date('Y-m-d', strtotime($article['updated_at'])) . '</lastmod>' . PHP_EOL;
    }
    echo '    <changefreq>monthly</changefreq>' . PHP_EOL;
    echo '    <priority>0.5</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}

echo '</urlset>';

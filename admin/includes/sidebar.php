<?php
// Получаем статистику для бейджей
if (!isset($stats)) {
    $stats = [];
}

if (!isset($stats['participate_requests'])) {
    $result = $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'participation'");
    $stats['participate_requests'] = $result ? ($result['count'] ?? 0) : 0;
}

if (!isset($stats['requests'])) {
    $result = $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'contact'");
    $stats['requests'] = $result ? ($result['count'] ?? 0) : 0;
}

if (!isset($stats['reviews'])) {
    $result = $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'");
    $stats['reviews'] = $result ? ($result['count'] ?? 0) : 0;
}

// Определяем текущую страницу для подсветки активного пункта
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="admin-sidebar">
    <div class="sidebar-header">
        <h4><i class="fas fa-cog"></i> ТоргиЗемлей</h4>
    </div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="<?php echo url('admin/'); ?>">
                <i class="fas fa-tachometer-alt"></i> Главная
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'objects.php' ? 'active' : ''; ?>" href="<?php echo url('admin/objects.php'); ?>">
                <i class="fas fa-map-marked-alt"></i> Объекты
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'import.php' ? 'active' : ''; ?>" href="<?php echo url('admin/import.php'); ?>">
                <i class="fas fa-file-import"></i> Импорт
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'pages.php' ? 'active' : ''; ?>" href="<?php echo url('admin/pages.php'); ?>">
                <i class="fas fa-file-alt"></i> Страницы
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'news.php' ? 'active' : ''; ?>" href="<?php echo url('admin/news.php'); ?>">
                <i class="fas fa-newspaper"></i> Новости
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'articles.php' ? 'active' : ''; ?>" href="<?php echo url('admin/articles.php'); ?>">
                <i class="fas fa-book"></i> Статьи
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'reviews.php' ? 'active' : ''; ?>" href="<?php echo url('admin/reviews.php'); ?>">
                <i class="fas fa-star"></i> Отзывы
                <?php if (isset($stats['reviews']) && $stats['reviews'] > 0): ?>
                    <span class="badge bg-warning"><?php echo $stats['reviews']; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'requests.php' ? 'active' : ''; ?>" href="<?php echo url('admin/requests.php'); ?>">
                <i class="fas fa-clipboard-list"></i> Заявки
                <?php if (isset($stats['participate_requests']) && $stats['participate_requests'] > 0): ?>
                    <span class="badge bg-danger"><?php echo $stats['participate_requests']; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'messages.php' ? 'active' : ''; ?>" href="<?php echo url('admin/messages.php'); ?>">
                <i class="fas fa-envelope"></i> Сообщения
                <?php if (isset($stats['requests']) && $stats['requests'] > 0): ?>
                    <span class="badge bg-danger"><?php echo $stats['requests']; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'crm.php' ? 'active' : ''; ?>" href="<?php echo url('admin/crm.php'); ?>">
                <i class="fas fa-tasks"></i> CRM система
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'statistics.php' ? 'active' : ''; ?>" href="<?php echo url('admin/statistics.php'); ?>">
                <i class="fas fa-chart-line"></i> Статистика
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'seo.php' ? 'active' : ''; ?>" href="<?php echo url('admin/seo.php'); ?>">
                <i class="fas fa-search"></i> SEO настройки
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'social.php' ? 'active' : ''; ?>" href="<?php echo url('admin/social.php'); ?>">
                <i class="fas fa-share-alt"></i> Соц. сети
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>" href="<?php echo url('admin/settings.php'); ?>">
                <i class="fas fa-cog"></i> Настройки
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'users.php' ? 'active' : ''; ?>" href="<?php echo url('admin/users.php'); ?>">
                <i class="fas fa-users"></i> Пользователи
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page === 'security.php' ? 'active' : ''; ?>" href="<?php echo url('admin/security.php'); ?>">
                <i class="fas fa-shield-alt"></i> Безопасность
            </a>
        </li>
        <li class="nav-item mt-auto">
            <a class="nav-link" href="<?php echo url(); ?>" target="_blank">
                <i class="fas fa-external-link-alt"></i> Открыть сайт
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="<?php echo url('admin/logout.php'); ?>">
                <i class="fas fa-sign-out-alt"></i> Выход
            </a>
        </li>
    </ul>
</nav>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo sanitize($pageDescription ?? SITE_DESCRIPTION); ?>">
    <meta name="keywords" content="<?php echo sanitize($pageKeywords ?? 'земельные участки, аукцион, 178-ФЗ'); ?>">
    <?php if (isset($noIndex) && $noIndex): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    
    <?php 
    // Мета-теги верификации для поисковых систем
    $verification_google = getSetting('verification_google', '');
    $verification_yandex = getSetting('verification_yandex', '');
    $verification_bing = getSetting('verification_bing', '');
    
    if (!empty($verification_google)): ?>
    <meta name="google-site-verification" content="<?php echo htmlspecialchars($verification_google); ?>">
    <?php endif; ?>
    
    <?php if (!empty($verification_yandex)): ?>
    <meta name="yandex-verification" content="<?php echo htmlspecialchars($verification_yandex); ?>">
    <?php endif; ?>
    
    <?php if (!empty($verification_bing)): ?>
    <meta name="msvalidate.01" content="<?php echo htmlspecialchars($verification_bing); ?>">
    <?php endif; ?>
    
    <title><?php echo sanitize($pageTitle ?? SITE_NAME); ?></title>
    
    <?php
    // Google Analytics
    $ga_code = '';
    $ym_code = '';
    try {
        $db_analytics = Database::getInstance();
        $ga_setting = $db_analytics->fetchOne("SELECT setting_value FROM analytics_settings WHERE setting_key = 'google_analytics'");
        $ym_setting = $db_analytics->fetchOne("SELECT setting_value FROM analytics_settings WHERE setting_key = 'yandex_metrika'");
        $ga_code = $ga_setting['setting_value'] ?? '';
        $ym_code = $ym_setting['setting_value'] ?? '';
    } catch (Exception $e) {}
    
    if (!PUBLIC_DEMO && preg_match('/^G-[A-Z0-9]{4,32}$/D',$ga_code)):
    ?>
    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($ga_code); ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '<?php echo htmlspecialchars($ga_code); ?>');
    </script>
    <?php endif; ?>
    
    <?php if (!PUBLIC_DEMO && preg_match('/^[0-9]{3,16}$/D',$ym_code)): ?>
    <!-- Yandex.Metrika counter -->
    <script type="text/javascript">
       (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
       m[i].l=1*new Date();
       for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
       k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
       (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

       ym(<?php echo htmlspecialchars($ym_code); ?>, "init", {
            clickmap:true,
            trackLinks:true,
            accurateTrackBounce:true,
            webvisor:true
       });
    </script>
    <noscript><div><img src="https://mc.yandex.ru/watch/<?php echo htmlspecialchars($ym_code); ?>" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
    <!-- /Yandex.Metrika counter -->
    <?php endif; ?>
    
    <!-- Bootstrap CSS -->
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo asset('css/style.css'); ?>?v=SLOGAN_ITALIC_20260204">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>?v=<?php echo time(); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo asset('images/favicon.ico'); ?>?v=<?php echo time(); ?>">
    <link rel="apple-touch-icon" href="<?php echo url('favicon.php'); ?>?v=<?php echo time(); ?>">
<link rel="stylesheet" href="/assets/portfolio-archive.css">
</head>
<body>
<aside class="portfolio-archive" aria-label="Статус проекта">
  <strong>Проект закрыт</strong>
  <span>Сайт сохранён как пример работы в <a href="https://pynikov.ru/#projects">портфолио разработчика</a>.</span>
</aside>
    <?php
    // Собираем статистику посещений
    if (file_exists(__DIR__ . '/../../includes/analytics.php')) {
        require_once __DIR__ . '/../../includes/analytics.php';
        trackVisit();
    }
    ?>
    <header class="site-header-new">
        <!-- Верхняя панель с контактами -->
        <div class="top-bar">
            <div class="container-custom">
                <div class="top-bar-content">
                    <div class="company-info">
                        <div class="logo-area">
                            <div class="logo-circle logo-svg">
                                <img src="<?php echo url('logo.php'); ?>" alt="Logo" class="logo-image">
                            </div>
                            <div class="company-text">
                                <h1 class="company-name"><?php echo appEscape(getSetting('site_name', SITE_NAME)); ?></h1>
                                <p class="company-subtitle"><?php echo appEscape(getSetting('site_tagline', 'Торги земельных участков')); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <small>Напишите нам:</small>
                                <a href="mailto:<?php echo appEscape(getSetting('company_email', 'info@auction-land.ru')); ?>" class="email-address"><?php echo appEscape(getSetting('company_email', 'info@auction-land.ru')); ?></a>
                            </div>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <div>
                                <small>Звоните нам:</small>
                                <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', getSetting('company_phone', '+78000000000')); ?>" class="phone-number"><?php echo appEscape(getSetting('company_phone', '+7 (800) 000-00-00')); ?></a>
                            </div>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <small>Мы находимся:</small>
                                <div class="contact-address"><?php echo appEscape(getSetting('company_address', 'г. Москва, Красная площадь, д. 1')); ?></div>
                            </div>
                        </div>
                        <div class="contact-item social-links">
                            <i class="fas fa-share-alt"></i>
                            <div>
                                <small>Мы в соцсетях:</small>
                                <div class="social-icons">
                                    <?php
                                    $socialLinks = $db->fetchAll("SELECT * FROM social_links WHERE is_active = 1 ORDER BY sort_order");
                                    foreach ($socialLinks as $social):
                                    ?>
                                        <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" title="<?php echo htmlspecialchars($social['name']); ?>">
                                            <i class="<?php echo htmlspecialchars($social['icon']); ?>"></i>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Баннер только на главной -->
        <?php if (basename($_SERVER['PHP_SELF']) === 'index.php'): ?>
        <div class="hero-banner">
            <div class="hero-overlay"></div>
            
            <!-- Навигационное меню ВВЕРХУ -->
            <nav class="main-nav">
                <div class="container-custom">
                    <ul class="nav-menu">
                        <?php
                        $db = Database::getInstance();
                        $menuItems = $db->fetchAll("SELECT * FROM menu_items WHERE is_active = 1 AND parent_id = 0 ORDER BY sort_order");
                        
                        $currentUrl = $_SERVER['REQUEST_URI'];
                        
                        foreach ($menuItems as $item):
                            $isActive = ($currentUrl === $item['url'] || ($currentUrl === '/' && $item['url'] === '/')) ? 'active' : '';
                        ?>
                            <li class="nav-menu-item">
                                <a class="nav-menu-link <?php echo $isActive; ?>" href="<?php echo url($item['url']); ?>">
                                    <?php echo sanitize($item['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </nav>
            
            <!-- Бегущая строка с новостью -->
            <div class="news-ticker-wrapper">
                <div class="container-custom">
                    <div class="news-ticker">
                        <div class="news-ticker-label">
                            <i class="fas fa-newspaper"></i>
                            <span>НОВОСТИ</span>
                        </div>
                        <div class="news-ticker-content">
                            <div class="news-ticker-text">
                                <?php
                                // Получаем последнюю опубликованную новость
                                try {
                                    $latestNews = $db->fetchOne("SELECT title, created_at FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 1");
                                    if ($latestNews) {
                                        $newsDate = date('d.m.Y', strtotime($latestNews['created_at']));
                                        echo '<span class="news-date">' . $newsDate . '</span> — ' . sanitize($latestNews['title']);
                                    } else {
                                        echo '<span class="news-date">' . date('d.m.Y') . '</span> — Добро пожаловать на наш сайт аукционов земельных участков! Профессиональное сопровождение торгов по 178-ФЗ.';
                                    }
                                } catch (Exception $e) {
                                    // Если таблицы нет, показываем дефолтное сообщение
                                    echo '<span class="news-date">' . date('d.m.Y') . '</span> — Добро пожаловать на наш сайт аукционов земельных участков! Профессиональное сопровождение торгов по 178-ФЗ.';
                                }
                                ?>
                            </div>
                        </div>
                        <a href="<?php echo url('news.php'); ?>" class="news-ticker-link">
                            Все новости
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Контент СЛЕВА -->
            <div class="container-custom hero-container">
                <div class="hero-content-left">
                    <h2 class="hero-title">АУКЦИОНЫ<br><span class="hero-title-outline" id="typingText">ЗЕМЕЛЬНЫХ УЧАСТКОВ</span></h2>
                    <p class="hero-text">
                        Помогаем физическим лицам участвовать в электронных торгах по продаже и аренде земельных участков 
                        государственной и муниципальной собственности в Московской области. Консультационное и организационное 
                        сопровождение на всех этапах процедуры — от подбора участка до оформления договора по итогам торгов. 
                        Работаем дистанционно — вам не нужно никуда ехать.
                    </p>
                    <a href="<?php echo url('contacts.php'); ?>" class="hero-btn">
                        Оставить заявку
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <!-- Форма поиска объектов -->
                <div class="hero-search-form">
                    <h3 class="search-form-title">Поиск участков</h3>
                    <form action="<?php echo url('search.php'); ?>" method="GET" class="search-form">
                        <div class="search-field">
                            <label>
                                <i class="fas fa-file-alt"></i>
                                <input type="text" name="notice_number" placeholder="Номер извещения">
                            </label>
                        </div>
                        <div class="search-field">
                            <label>
                                <i class="fas fa-map-marked-alt"></i>
                                <input type="text" name="cadastral_number" placeholder="Кадастровый номер">
                            </label>
                        </div>
                        <div class="search-field">
                            <label>
                                <i class="fas fa-search"></i>
                                <input type="text" name="search" placeholder="Поиск по предмету">
                            </label>
                        </div>
                        <div class="search-field-group">
                            <div class="search-field search-field-half">
                                <label>
                                    <i class="fas fa-ruble-sign"></i>
                                    <input type="text" name="price_from" id="price-from" placeholder="Цена от" class="price-input">
                                </label>
                            </div>
                            <div class="search-field search-field-half">
                                <label>
                                    <i class="fas fa-ruble-sign"></i>
                                    <input type="text" name="price_to" id="price-to" placeholder="Цена до" class="price-input">
                                </label>
                            </div>
                        </div>
                        <div class="search-field">
                            <label>
                                <i class="fas fa-city"></i>
                                <input type="text" name="city" id="city-input" placeholder="Город" autocomplete="off">
                            </label>
                            <div id="city-autocomplete" class="autocomplete-list"></div>
                        </div>
                        <button type="submit" class="search-submit-btn">
                            <i class="fas fa-search"></i>
                            Найти участки
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- Навигационное меню на остальных страницах -->
        <nav class="main-nav main-nav-static">
            <div class="container-custom">
                <ul class="nav-menu">
                    <?php
                    $db = Database::getInstance();
                    $menuItems = $db->fetchAll("SELECT * FROM menu_items WHERE is_active = 1 AND parent_id = 0 ORDER BY sort_order");
                    
                    $currentUrl = $_SERVER['REQUEST_URI'];
                    
                    foreach ($menuItems as $item):
                        $isActive = ($currentUrl === $item['url'] || ($currentUrl === '/' && $item['url'] === '/')) ? 'active' : '';
                    ?>
                        <li class="nav-menu-item">
                            <a class="nav-menu-link <?php echo $isActive; ?>" href="<?php echo url($item['url']); ?>">
                                <?php echo sanitize($item['title']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
        <?php endif; ?>
    </header>

    
    <main class="main-content">

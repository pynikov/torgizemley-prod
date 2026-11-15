<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';
require_once INCLUDES_PATH . 'auth.php';

$db = Database::getInstance();

// Получаем параметры из запроса
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 25;
$perPage = in_array($perPage, [25, 50, 100]) ? $perPage : 25;

// Фильтр статуса (по умолчанию активные)
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'active';

// Сохраняем настройку количества в сессии
if (isset($_GET['per_page'])) {
    $_SESSION['objects_per_page'] = $perPage;
} elseif (isset($_SESSION['objects_per_page'])) {
    $perPage = $_SESSION['objects_per_page'];
}

// Фильтры
$filters = [];
$params = [];

// Фильтр по статусу (активные/архивные)
if ($statusFilter === 'active') {
    $filters[] = "n.applications_end_at >= NOW()";
} elseif ($statusFilter === 'archived') {
    $filters[] = "n.applications_end_at < NOW()";
}

if (!empty($_GET['region'])) {
    $filters[] = "l.region LIKE ?";
    $params[] = '%' . $_GET['region'] . '%';
}

if (!empty($_GET['location'])) {
    $filters[] = "l.location LIKE ?";
    $params[] = '%' . $_GET['location'] . '%';
}

if (!empty($_GET['category'])) {
    $filters[] = "l.property_category LIKE ?";
    $params[] = '%' . $_GET['category'] . '%';
}

if (!empty($_GET['price_from'])) {
    $filters[] = "l.starting_price >= ?";
    $params[] = floatval($_GET['price_from']);
}

if (!empty($_GET['price_to'])) {
    $filters[] = "l.starting_price <= ?";
    $params[] = floatval($_GET['price_to']);
}

if (!empty($_GET['notice_number'])) {
    $filters[] = "n.notice_number LIKE ?";
    $params[] = '%' . $_GET['notice_number'] . '%';
}

if (!empty($_GET['app_start_from'])) {
    $filters[] = "n.applications_start_at >= ?";
    $params[] = $_GET['app_start_from'];
}

if (!empty($_GET['app_start_to'])) {
    $filters[] = "n.applications_start_at <= ?";
    $params[] = $_GET['app_start_to'];
}

if (!empty($_GET['app_end_from'])) {
    $filters[] = "n.applications_end_at >= ?";
    $params[] = $_GET['app_end_from'];
}

if (!empty($_GET['app_end_to'])) {
    $filters[] = "n.applications_end_at <= ?";
    $params[] = $_GET['app_end_to'];
}

if (!empty($_GET['search'])) {
    $filters[] = "(n.notice_number LIKE ? OR l.location LIKE ? OR l.description LIKE ? OR l.subject LIKE ?)";
    $searchTerm = '%' . $_GET['search'] . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Формируем WHERE
$whereClause = "WHERE 1=1";
if (!empty($filters)) {
    $whereClause .= " AND " . implode(" AND ", $filters);
}

// Подсчет общего количества
$countSql = "SELECT COUNT(*) as total FROM lots l 
              LEFT JOIN notices n ON l.notice_id = n.id 
              LEFT JOIN organizations o ON n.organizer_id = o.id " . $whereClause;
$totalResult = $db->fetchOne($countSql, $params);
$total = $totalResult['total'];

// Пагинация
$totalPages = max(1,(int)ceil($total / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

// Получаем объекты с полной информацией
$sql = "SELECT l.*, 
               n.notice_number, n.trade_type, n.auction_form, n.platform, n.notice_status, 
               n.notice_url, n.applications_start_at, n.applications_end_at, 
               n.applications_review_date, n.auction_start_at,
               o.name as organizer_name, o.inn as organizer_inn, o.kpp as organizer_kpp
        FROM lots l 
        LEFT JOIN notices n ON l.notice_id = n.id 
        LEFT JOIN organizations o ON n.organizer_id = o.id " 
        . $whereClause . " ORDER BY n.auction_start_at DESC, l.id DESC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$objects = $db->fetchAll($sql, $params);

// Получаем уникальные регионы для фильтра
$regions = $db->fetchAll("SELECT DISTINCT region FROM lots WHERE region IS NOT NULL ORDER BY region");

// Получаем уникальные категории
$categories = $db->fetchAll("SELECT DISTINCT property_category as category FROM lots WHERE property_category IS NOT NULL ORDER BY property_category");

// Получаем SEO мета-теги из базы данных
$seoMeta = getSeoMeta('catalog');
$pageTitle = $seoMeta['title'] ?: 'Каталог объектов';
$pageDescription = $seoMeta['description'] ?: 'Каталог земельных участков для оформления';
$pageKeywords = $seoMeta['keywords'] ?: 'каталог земельных участков, купить землю';

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/header.php';
?>

<div class="catalog-page">
    <div class="container py-4">
        <div class="catalog-page-header mb-4">
            <h1><i class="fas fa-th-list"></i> Каталог объектов</h1>
            <p class="catalog-page-subtitle">Подберите подходящий земельный участок для оформления</p>
        </div>
        
        <!-- Фильтры -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-filter"></i> Фильтры
                    <button class="btn btn-sm btn-link float-end" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </h5>
            </div>
            <div class="collapse show" id="filterCollapse">
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                        <div class="col-md-6">
                            <label class="form-label">Поиск по всем полям</label>
                            <input type="text" name="search" class="form-control" placeholder="Номер, адрес, кадастровый номер..." value="<?php echo sanitize($_GET['search'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Регион</label>
                            <select name="region" class="form-select">
                                <option value="">Все регионы</option>
                                <?php foreach ($regions as $r): ?>
                                    <option value="<?php echo sanitize($r['region']); ?>" <?php echo (isset($_GET['region']) && $_GET['region'] == $r['region']) ? 'selected' : ''; ?>>
                                        <?php echo sanitize($r['region']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3" style="position: relative;">
                            <label class="form-label">Местоположение</label>
                            <input type="text" name="location" class="form-control" id="locationInput" placeholder="Введите местоположение..." value="<?php echo sanitize($_GET['location'] ?? ''); ?>" autocomplete="off">
                            <div id="locationSuggestions" class="autocomplete-suggestions"></div>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Категория земель</label>
                            <select name="category" class="form-select">
                                <option value="">Все категории</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo sanitize($c['category']); ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $c['category']) ? 'selected' : ''; ?>>
                                        <?php echo sanitize($c['category']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Номер извещения</label>
                            <input type="text" name="notice_number" class="form-control" placeholder="21000005000000028870" value="<?php echo sanitize($_GET['notice_number'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Цена (₽)</label>
                            <div class="input-group">
                                <input type="number" name="price_from" class="form-control" placeholder="От" value="<?php echo sanitize($_GET['price_from'] ?? ''); ?>">
                                <span class="input-group-text">—</span>
                                <input type="number" name="price_to" class="form-control" placeholder="До" value="<?php echo sanitize($_GET['price_to'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Прием заявок с</label>
                            <div class="input-group">
                                <input type="date" name="app_start_from" class="form-control" placeholder="От" value="<?php echo sanitize($_GET['app_start_from'] ?? ''); ?>">
                                <span class="input-group-text">—</span>
                                <input type="date" name="app_start_to" class="form-control" placeholder="До" value="<?php echo sanitize($_GET['app_start_to'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Прием заявок до</label>
                            <div class="input-group">
                                <input type="date" name="app_end_from" class="form-control" placeholder="От" value="<?php echo sanitize($_GET['app_end_from'] ?? ''); ?>">
                                <span class="input-group-text">—</span>
                                <input type="date" name="app_end_to" class="form-control" placeholder="До" value="<?php echo sanitize($_GET['app_end_to'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <div class="d-flex gap-2 flex-wrap align-items-center">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Найти
                                </button>
                                <a href="<?php echo url('catalog.php?status=' . $statusFilter); ?>" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Сбросить
                                </a>
                                
                                <div class="vr mx-2"></div>
                                
                                <a href="?status=active" class="btn <?php echo $statusFilter === 'active' ? 'btn-success' : 'btn-outline-success'; ?>">
                                    <i class="fas fa-check-circle"></i> Активные
                                </a>
                                <a href="?status=archived" class="btn <?php echo $statusFilter === 'archived' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">
                                    <i class="fas fa-archive"></i> Архивные
                                </a>
                                <a href="?status=all" class="btn <?php echo $statusFilter === 'all' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                    <i class="fas fa-list"></i> Все
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Результаты -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <strong>Найдено объектов:</strong> <?php echo $total; ?>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span>Показывать:</span>
                <select class="form-select form-select-sm" style="width: auto;" onchange="changePerPage(this.value)">
                    <option value="25" <?php echo $perPage == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $perPage == 50 ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo $perPage == 100 ? 'selected' : ''; ?>>100</option>
                </select>
            </div>
        </div>
        
        <?php if (empty($objects)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Объекты не найдены. Попробуйте изменить параметры поиска.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($objects as $obj): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 object-card">
                            <div class="card-body">
                                <div class="object-number mb-2">
                                    <span class="badge bg-primary">Лот №<?php echo sanitize($obj['lot_number']); ?></span>
                                    <?php if (!empty($obj['notice_number'])): ?>
                                        <span class="badge bg-secondary">Извещение: <?php echo sanitize($obj['notice_number']); ?></span>
                                    <?php endif; ?>
                                    <span class="badge bg-info"><?php echo sanitize($obj['lot_status']); ?></span>
                                </div>
                                <h5 class="card-title">
                                    <a href="<?php echo seoUrl('object', ['id' => $obj['id']]); ?>" class="text-decoration-none text-dark">
                                        <?php echo mb_substr(sanitize($obj['subject']), 0, 100); ?>...
                                    </a>
                                </h5>
                                <p class="card-text text-muted small">
                                    <i class="fas fa-map-marker-alt"></i> <?php echo sanitize($obj['region']); ?><br>
                                    <?php if ($obj['location']): ?>
                                        <?php echo mb_substr(sanitize($obj['location']), 0, 80); ?>...<br>
                                    <?php endif; ?>
                                </p>
                                <ul class="list-unstyled small">
                                    <li><strong>Категория:</strong> <?php echo sanitize($obj['property_category']); ?></li>
                                    <li><strong>Форма торгов:</strong> <?php echo sanitize($obj['auction_form']); ?></li>
                                    <?php if ($obj['auction_start_at']): ?>
                                        <li><strong>Дата торгов:</strong> <?php echo date('d.m.Y H:i', strtotime($obj['auction_start_at'])); ?></li>
                                    <?php endif; ?>
                                </ul>
                                <?php if ($obj['starting_price']): ?>
                                <div class="price-tag mt-3">
                                    <strong class="text-primary fs-5">
                                        <?php echo number_format($obj['starting_price'], 0, ',', ' '); ?> ₽
                                    </strong>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white">
                                <a href="<?php echo seoUrl('object', ['id' => $obj['id']]); ?>" class="btn btn-primary btn-sm w-100">
                                    <i class="fas fa-eye"></i> Подробнее
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Пагинация -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Навигация по страницам">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo buildUrl(['page' => $page - 1]); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        
                        if ($start > 1): ?>
                            <li class="page-item"><a class="page-link" href="<?php echo buildUrl(['page' => 1]); ?>">1</a></li>
                            <?php if ($start > 2): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo buildUrl(['page' => $i]); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($end < $totalPages): ?>
                            <?php if ($end < $totalPages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                            <li class="page-item"><a class="page-link" href="<?php echo buildUrl(['page' => $totalPages]); ?>"><?php echo $totalPages; ?></a></li>
                        <?php endif; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo buildUrl(['page' => $page + 1]); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function changePerPage(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function buildUrl(params) {
    const url = new URL(window.location.href);
    for (const [key, value] of Object.entries(params)) {
        url.searchParams.set(key, value);
    }
    return url.toString();
}

// Автодополнение для местоположения
const locationInput = document.getElementById('locationInput');
const locationSuggestions = document.getElementById('locationSuggestions');
let locationTimeout;

if (locationInput) {
    locationInput.addEventListener('input', function() {
        clearTimeout(locationTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            locationSuggestions.innerHTML = '';
            locationSuggestions.style.display = 'none';
            return;
        }
        
        locationTimeout = setTimeout(() => {
            fetch('api/autocomplete_location.php?q=' + encodeURIComponent(query))
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        locationSuggestions.innerHTML = data.map(raw => {const item=String(raw).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));return 
                            `<div class="autocomplete-item" data-value="${item}">${item}</div>`
                        }).join('');
                        locationSuggestions.style.display = 'block';
                    } else {
                        locationSuggestions.innerHTML = '';
                        locationSuggestions.style.display = 'none';
                    }
                })
                .catch(err => console.error('Ошибка автодополнения:', err));
        }, 300);
    });
    
    locationSuggestions.addEventListener('click', function(e) {
        if (e.target.classList.contains('autocomplete-item')) {
            locationInput.value = e.target.dataset.value;
            locationSuggestions.innerHTML = '';
            locationSuggestions.style.display = 'none';
        }
    });
    
    document.addEventListener('click', function(e) {
        if (e.target !== locationInput && e.target !== locationSuggestions) {
            locationSuggestions.innerHTML = '';
            locationSuggestions.style.display = 'none';
        }
    });
}
</script>

<?php
function buildUrl($params) {
    $currentParams = $_GET;
    $newParams = array_merge($currentParams, $params);
    return url('catalog.php?' . http_build_query($newParams));
}

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/footer.php';
?>

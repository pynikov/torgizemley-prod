<?php
/**
 * Единый компонент пагинации для админки
 * Используется: $page, $totalPages, $perPage, $queryParams (массив доп. параметров)
 */

if (!isset($page)) $page = 1;
if (!isset($totalPages)) $totalPages = 1;
if (!isset($perPage)) $perPage = 20;
if (!isset($queryParams)) $queryParams = [];

// Формируем строку GET параметров
$queryString = '';
foreach ($queryParams as $key => $value) {
    $queryString .= '&' . urlencode($key) . '=' . urlencode($value);
}
?>

<?php if ($totalPages > 1): ?>
<nav aria-label="Навигация по страницам">
    <ul class="pagination justify-content-center mb-0">
        <!-- Кнопка "Назад" -->
        <?php if ($page > 1): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page - 1; ?>&per_page=<?php echo $perPage; ?><?php echo $queryString; ?>">
                <i class="fas fa-chevron-left"></i> Назад
            </a>
        </li>
        <?php else: ?>
        <li class="page-item disabled">
            <span class="page-link"><i class="fas fa-chevron-left"></i> Назад</span>
        </li>
        <?php endif; ?>
        
        <!-- Номера страниц -->
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>&per_page=<?php echo $perPage; ?><?php echo $queryString; ?>">
                    <?php echo $i; ?>
                </a>
            </li>
            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
            <li class="page-item disabled">
                <span class="page-link">...</span>
            </li>
            <?php endif; ?>
        <?php endfor; ?>
        
        <!-- Кнопка "Вперед" -->
        <?php if ($page < $totalPages): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page + 1; ?>&per_page=<?php echo $perPage; ?><?php echo $queryString; ?>">
                Вперед <i class="fas fa-chevron-right"></i>
            </a>
        </li>
        <?php else: ?>
        <li class="page-item disabled">
            <span class="page-link">Вперед <i class="fas fa-chevron-right"></i></span>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

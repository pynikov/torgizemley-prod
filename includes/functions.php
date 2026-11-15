<?php
// Вспомогательные функции

function url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

function asset($path) {
    return BASE_URL . 'assets/' . ltrim($path, '/');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function getSettings($key = null) {
    $db = Database::getInstance();
    
    if ($key) {
        $setting = $db->fetchOne(
            "SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1",
            [$key]
        );
        return $setting ? $setting['setting_value'] : null;
    }
    
    $settings = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
    $result = [];
    foreach ($settings as $setting) {
        $result[$setting['setting_key']] = $setting['setting_value'];
    }
    return $result;
}

function getSetting($key, $default = '') {
    $db = Database::getInstance();
    $setting = $db->fetchOne(
        "SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1",
        [$key]
    );
    return $setting ? $setting['setting_value'] : $default;
}

function updateSetting($key, $value) {
    $db = Database::getInstance();
    
    $exists = $db->fetchOne(
        "SELECT id FROM settings WHERE setting_key = ? LIMIT 1",
        [$key]
    );
    
    if ($exists) {
        return $db->execute(
            "UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?",
            [$value, $key]
        );
    } else {
        return $db->execute(
            "INSERT INTO settings (setting_key, setting_value, created_at) VALUES (?, ?, NOW())",
            [$key, $value]
        );
    }
}

function showMessage($message, $type = 'info') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

function displayMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'info';
        
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        
        $alertClass = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ];
        
        $class = $alertClass[$type] ?? 'alert-info';
        
        echo '<div class="alert ' . $class . ' alert-dismissible fade show" role="alert">';
        echo sanitize($message);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
    }
}

function formatDate($date, $format = 'd.m.Y H:i') {
    return date($format, strtotime($date));
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function validateToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateToken();
    }
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

/**
 * Получить SEO мета-теги для страницы
 * @param string $page_key Ключ страницы (home, catalog, reviews, articles, contacts)
 * @return array Массив с мета-тегами (title, description, keywords)
 */
function getSeoMeta($page_key) {
    $db = Database::getInstance();
    
    // Получаем мета-теги из базы данных
    $meta = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", ["seo_meta_{$page_key}"]);
    
    if ($meta && $meta['setting_value']) {
        $meta_data = json_decode($meta['setting_value'], true);
        return [
            'title' => $meta_data['title'] ?? '',
            'description' => $meta_data['description'] ?? '',
            'keywords' => $meta_data['keywords'] ?? ''
        ];
    }
    
    // Возвращаем пустые значения, если мета-теги не найдены
    return [
        'title' => '',
        'description' => '',
        'keywords' => ''
    ];
}

/**
 * Проверить, включены ли ЧПУ
 * @return bool
 */
function isSeoUrlsEnabled() {
    static $enabled = null;
    
    if ($enabled === null) {
        $db = Database::getInstance();
        $setting = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'seo_urls_enabled'");
        $enabled = $setting ? (bool)$setting['setting_value'] : false;
    }
    
    return $enabled;
}

/**
 * Создать slug из текста (транслитерация)
 * @param string $text
 * @return string
 */
function createSlug($text) {
    // Таблица транслитерации
    $transliteration = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
        'е' => 'e', 'ё' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i',
        'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
        'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
        'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch',
        'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '',
        'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
        'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D',
        'Е' => 'E', 'Ё' => 'E', 'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I',
        'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N',
        'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T',
        'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch',
        'Ш' => 'Sh', 'Щ' => 'Sch', 'Ъ' => '', 'Ы' => 'Y', 'Ь' => '',
        'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya'
    ];
    
    // Транслитерация
    $text = strtr($text, $transliteration);
    
    // Приводим к нижнему регистру
    $text = mb_strtolower($text, 'UTF-8');
    
    // Заменяем все не-буквенно-цифровые символы на дефис
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    
    // Удаляем дефисы в начале и конце
    $text = trim($text, '-');
    
    // Ограничиваем длину
    $text = mb_substr($text, 0, 200, 'UTF-8');
    
    return $text;
}

// Характеристики поддерживают JSON и прежний текстовый формат «поле : значение».
function lotAttributeRows(string $raw): array {
    $value=json_decode($raw,true,32);
    if(json_last_error()===JSON_ERROR_NONE && is_array($value)) {
        $rows=[];
        foreach($value as $key=>$item) {
            $text=is_array($item)?json_encode($item,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):(is_bool($item)?($item?'Да':'Нет'):(string)$item);
            $rows[]=[is_int($key)?'':(string)$key,$text];
        }
        return $rows;
    }
    $rows=[];
    foreach(preg_split('/[;\r\n]+/u',$raw) as $line) {
        $line=trim($line);if($line==='')continue;
        $parts=preg_split('/\s*:\s*/u',$line,2);
        $rows[]=count($parts)===2?[trim($parts[0]),trim($parts[1])]:['',$line];
    }
    return $rows;
}
function renderLotAttributes(string $raw): string {
    $html='';
    foreach(lotAttributeRows($raw) as [$label,$value]) {
        $html.=$label!==''?'<tr><th style="width:40%">'.appEscape($label).'</th><td>'.appEscape($value).'</td></tr>':'<tr><td colspan="2">'.appEscape($value).'</td></tr>';
    }
    return $html;
}
function lotAttributeText(string $raw): string {
    return implode("\n",array_map(static fn($row)=>($row[0]!==''?$row[0].' : ':'').$row[1],lotAttributeRows($raw)));
}

/**
 * Сгенерировать ЧПУ URL для страницы
 * @param string $page Страница (catalog, reviews, articles, contacts, object, article)
 * @param array $params Дополнительные параметры
 * @return string
 */
function seoUrl($page, $params = []) {
    if (!isSeoUrlsEnabled()) {
        // Если ЧПУ выключены, возвращаем обычные URL
        switch ($page) {
            case 'catalog':
                $url = 'catalog.php';
                break;
            case 'reviews':
                $url = 'reviews.php';
                break;
            case 'articles':
                $url = 'articles.php';
                break;
            case 'article':
                $url = 'article.php';
                break;
            case 'contacts':
                $url = 'contacts.php';
                break;
            case 'object':
                $url = 'object.php';
                break;
            case 'lot':
                $url = 'lot.php';
                break;
            default:
                $url = $page;
        }
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        return url($url);
    }
    
    // Генерируем ЧПУ URL
    switch ($page) {
        case 'catalog':
            $url = 'catalog/';
            if (isset($params['page']) && $params['page'] > 1) {
                $url .= 'page/' . $params['page'] . '/';
                unset($params['page']);
            }
            break;
            
        case 'reviews':
            $url = 'reviews/';
            if (isset($params['page']) && $params['page'] > 1) {
                $url .= 'page/' . $params['page'] . '/';
                unset($params['page']);
            }
            break;
            
        case 'articles':
            $url = 'articles/';
            if (isset($params['page']) && $params['page'] > 1) {
                $url .= 'page/' . $params['page'] . '/';
                unset($params['page']);
            }
            break;
            
        case 'article':
            if (isset($params['slug'])) {
                $url = 'article/' . $params['slug'] . '/';
                unset($params['slug']);
            } else {
                $url = 'articles/';
            }
            break;
            
        case 'contacts':
            $url = 'contacts/';
            break;
            
        case 'object':
            if (isset($params['slug'])) {
                $url = 'object/' . $params['slug'] . '/';
                unset($params['slug']);
            } elseif (isset($params['id'])) {
                // Если передан ID, получаем slug из базы (используем таблицу lots)
                $db = Database::getInstance();
                $obj = $db->fetchOne("SELECT slug FROM lots WHERE id = ?", [$params['id']]);
                if ($obj && $obj['slug']) {
                    $url = 'object/' . $obj['slug'] . '/';
                } else {
                    $url = 'object/' . $params['id'] . '/';
                }
                unset($params['id']);
            } else {
                $url = 'catalog/';
            }
            break;
            
        case 'lot':
            if (isset($params['slug'])) {
                $url = 'lot/' . $params['slug'] . '/';
                unset($params['slug']);
            } elseif (isset($params['id'])) {
                // Если передан ID, получаем slug из базы
                $db = Database::getInstance();
                $lot = $db->fetchOne("SELECT slug FROM lots WHERE id = ?", [$params['id']]);
                if ($lot && $lot['slug']) {
                    $url = 'lot/' . $lot['slug'] . '/';
                } else {
                    $url = 'lot/' . $params['id'] . '/';
                }
                unset($params['id']);
            } else {
                $url = 'catalog/';
            }
            break;
            
        default:
            $url = $page;
    }
    
    // Добавляем оставшиеся параметры как query string
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    
    return url($url);
}

/**
 * Генерация slug из текста
 */
function generateSlug($text, $id = null) {
    // Транслитерация
    $transliteration = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
        'е' => 'e', 'ё' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i',
        'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
        'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
        'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch',
        'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '',
        'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
        'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D',
        'Е' => 'E', 'Ё' => 'E', 'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I',
        'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N',
        'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T',
        'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch',
        'Ш' => 'Sh', 'Щ' => 'Sch', 'Ъ' => '', 'Ы' => 'Y', 'Ь' => '',
        'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya'
    ];
    
    $text = strtr($text, $transliteration);
    $text = preg_replace('/[^A-Za-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = strtolower(trim($text, '-'));
    $text = substr($text, 0, 200);
    
    if ($id) {
        return $text . '-' . $id;
    }
    
    return $text;
}

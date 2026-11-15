<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();

// Получаем статистику для бейджей
$stats = [
    'participate_requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'participation'")['count'] ?? 0,
    'requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'contact'")['count'] ?? 0,
    'reviews' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0,
];

$success = '';
$error = '';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $actor=getCurrentUser();$target=(int)($_POST['id']??0);
    if(isset($_POST['role'])&&!in_array($_POST['role'],['admin','moderator'],true))appAbort(422,'Неизвестная роль.');
    if(isset($_POST['status'])&&!in_array($_POST['status'],['active','inactive'],true))appAbort(422,'Неизвестный статус.');
    if(!empty($_POST['email'])&&!filter_var($_POST['email'],FILTER_VALIDATE_EMAIL))appAbort(422,'Некорректный адрес электронной почты.');
    if($action==='add'&&!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/D',$_POST['username']??''))appAbort(422,'Логин: 3–50 латинских букв, цифр или символов _.@-');
    foreach(['password','new_password'] as $field)if(!empty($_POST[$field])&&(strlen($_POST[$field])<12||strlen($_POST[$field])>72))appAbort(422,'Пароль должен содержать от 12 до 72 байт.');
    if($target===(int)$actor['id']&&($action==='delete'||($_POST['role']??'admin')!=='admin'||($_POST['status']??'active')!=='active'))appAbort(422,'Нельзя удалить, отключить или понизить собственную учётную запись.');
    if($action==='delete'&&$db->fetchOne('SELECT id FROM crm_tasks WHERE created_by=? LIMIT 1',[$target]))appAbort(422,'Сначала передайте задачи сотрудника другому пользователю или отключите учётную запись.');

    
    if ($action === 'add') {
        $username = trim($_POST['username'] ?? '');
        $password = ($_POST['password'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $role = $_POST['role'] ?? 'moderator';
        
        if (empty($username) || empty($password)) {
            $error = 'Логин и пароль обязательны';
        } else {
            // Проверяем уникальность логина
            $existing = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
            if ($existing) {
                $error = 'Пользователь с таким логином уже существует';
            } else {
                $passwordHash = password_hash($password, PASSWORD_BCRYPT,['cost'=>12]);
                $db->execute("INSERT INTO users (username, password, email, full_name, position, role, status) VALUES (?, ?, ?, ?, ?, ?, 'active')", 
                    [$username, $passwordHash, $email, $full_name, $position, $role]);
                $success = 'Пользователь успешно добавлен';
            }
        }
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $email = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $role = $_POST['role'] ?? 'moderator';
        $status = $_POST['status'] ?? 'active';
        
        $db->execute("UPDATE users SET email = ?, full_name = ?, position = ?, role = ?, status = ? WHERE id = ?", 
            [$email, $full_name, $position, $role, $status, $id]);
        
        // Если указан новый пароль
        if (!empty($_POST['new_password'])) {
            $passwordHash = password_hash($_POST['new_password'], PASSWORD_BCRYPT,['cost'=>12]);
            $db->execute("UPDATE users SET password = ? WHERE id = ?", [$passwordHash, $id]);
        }
        
        $success = 'Пользователь успешно обновлен';
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $currentUser = getCurrentUser();
        
        if ($id === $currentUser['id']) {
            $error = 'Нельзя удалить самого себя';
        } else {
            $db->execute("DELETE FROM users WHERE id = ?", [$id]);
            $success = 'Пользователь успешно удален';
        }
    }
}

// Получаем список пользователей
// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 20;
$perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

// Подсчет общего количества
$totalCount = $db->fetchOne("SELECT COUNT(*) as count FROM users")['count'] ?? 0;
$totalPages = max(1,(int)ceil($totalCount / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

$users = $db->fetchAll("SELECT id,username,email,full_name,position,role,status,last_login,created_at FROM users ORDER BY id ASC LIMIT ? OFFSET ?", [$perPage, $offset]);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Пользователи - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .users-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .btn-add-user {
            background: white;
            color: #0d5268;
            border: 2px solid white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-add-user:hover {
            background: #0d5268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,255,255,0.3);
        }
        
        .table {
            font-size: 14px;
        }
        
        .table thead th {
            background: #f8feff;
            color: #0d5268;
            font-weight: 600;
            font-size: 13px;
            border-bottom: 2px solid #e0f7fa;
        }
        
        .table tbody td {
            color: #666;
            font-size: 14px;
            vertical-align: middle;
        }
        
        .table .badge {
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
            border-radius: 6px;
        }
        
        /* Стили модальных окон */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .modal-header .modal-title {
            font-size: 18px;
            font-weight: 700;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .modal-body .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #0d5268;
            margin-bottom: 8px;
        }
        
        .modal-body .form-control, 
        .modal-body .form-select, 
        .modal-body textarea.form-control {
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .modal-body .form-control:focus, 
        .modal-body .form-select:focus, 
        .modal-body textarea.form-control:focus {
            border-color: #00bcd4;
            box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
        }
        
        .modal-body .text-muted {
            font-size: 12px;
            color: #666 !important;
        }
        
        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #e0f7fa;
        }
        
        .modal-footer .btn-secondary {
            background: white;
            color: #0d5268;
            border: 2px solid #ddd;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .modal-footer .btn-secondary:hover {
            background: #f5f5f5;
            border-color: #bbb;
            color: #0d5268;
        }
        
        .modal-footer .btn-success,
        .modal-footer .btn-primary {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .modal-footer .btn-success:hover,
        .modal-footer .btn-primary:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00838f 100%);
            box-shadow: 0 4px 12px rgba(0, 188, 212, 0.4);
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <!-- Header -->
            <div class="page-header" style="background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%); padding: 25px 30px; color: white; box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3); display: flex; justify-content: space-between; align-items: center; margin-bottom: 0;">
                <div class="page-header-left">
                    <h1 style="margin: 0 0 5px 0; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-users"></i> Управление пользователями
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Администраторы и модераторы системы
                    </p>
                </div>
                <button class="btn-add-user" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="fas fa-user-plus"></i> Добавить пользователя
                </button>
            </div>
            
            <div class="container-fluid py-4">

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Таблица пользователей -->
                <div class="card dashboard-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="margin: 0; color: #0d5268; font-weight: 600;">Всего пользователей: <?php echo $totalCount; ?></h5>
                            <div>
                                <label style="margin-right: 10px; font-weight: 600; color: #0d5268; font-size: 13px;">Показать:</label>
                                <select class="form-select form-select-sm d-inline-block w-auto" style="border: 2px solid #ddd; border-radius: 8px;" onchange="location.href='?per_page=' + this.value">
                                    <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                                    <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                                    <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                                    <option value="100" <?php echo $perPage === 100 ? 'selected' : ''; ?>>100</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card dashboard-card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Логин</th>
                                        <th>ФИО</th>
                                        <th>Должность</th>
                                        <th>Email</th>
                                        <th>Роль</th>
                                        <th>Статус</th>
                                        <th>Последний вход</th>
                                        <th>Действия</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><strong><?php echo $user['id']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['full_name'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($user['position'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                            <td>
                                                <?php if ($user['role'] === 'admin'): ?>
                                                    <span class="badge bg-danger">Администратор</span>
                                                <?php else: ?>
                                                    <span class="badge bg-info">Модератор</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($user['status'] === 'active'): ?>
                                                    <span class="badge bg-success">Активен</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Неактивен</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo $user['last_login'] ? date('d.m.Y H:i', strtotime($user['last_login'])) : 'Никогда'; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" 
                                                            onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
                                                            title="Редактировать">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if ($user['id'] != getCurrentUser()['id']): ?>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" 
                                                                title="Удалить">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Пагинация -->
                    <?php if ($totalPages > 1): ?>
                    <div class="card-footer">
                        <?php 
                        $queryParams = [];
                        include 'includes/pagination.php'; 
                        ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Модальное окно добавления пользователя -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-plus"></i> Добавить пользователя</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Логин *</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Пароль *</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ФИО</label>
                            <input type="text" class="form-control" name="full_name">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Должность</label>
                            <input type="text" class="form-control" name="position">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Роль</label>
                            <select class="form-select" name="role">
                                <option value="moderator">Модератор</option>
                                <option value="admin">Администратор</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Добавить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Модальное окно редактирования пользователя -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-edit"></i> Редактировать пользователя</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Логин</label>
                            <input type="text" class="form-control" id="edit_username" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Новый пароль</label>
                            <input type="password" class="form-control" name="new_password" placeholder="Оставьте пустым, если не нужно менять">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ФИО</label>
                            <input type="text" class="form-control" name="full_name" id="edit_full_name">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Должность</label>
                            <input type="text" class="form-control" name="position" id="edit_position">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Роль</label>
                            <select class="form-select" name="role" id="edit_role">
                                <option value="moderator">Модератор</option>
                                <option value="admin">Администратор</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Статус</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="active">Активен</option>
                                <option value="inactive">Неактивен</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Форма для удаления -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id">
    </form>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function editUser(user) {
        document.getElementById('edit_id').value = user.id;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_full_name').value = user.full_name || '';
        document.getElementById('edit_position').value = user.position || '';
        document.getElementById('edit_email').value = user.email || '';
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_status').value = user.status;
        new bootstrap.Modal(document.getElementById('editUserModal')).show();
    }
    
    function deleteUser(id, username) {
        if (confirm('Вы уверены, что хотите удалить пользователя "' + username + '"?')) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
    </script>
</body>
</html>

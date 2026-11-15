<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';

$db = Database::getInstance();

// Получаем SEO мета-теги из базы данных
$seoMeta = getSeoMeta('contacts');
$pageTitle = $seoMeta['title'] ?: ('Контакты - ' . SITE_NAME);
$pageDescription = $seoMeta['description'] ?: 'Свяжитесь с нами для консультации';
$pageKeywords = $seoMeta['keywords'] ?: 'контакты, связаться с нами';

// Обработка формы
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка CSRF токена
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Ошибка безопасности. Попробуйте еще раз.';
    }
    // Проверка honeypot
    elseif (!empty($_POST['website'])) {
        $error = 'Обнаружена попытка спама.';
    }
    // Проверка капчи
    elseif (!isset($_POST['captcha']) || $_POST['captcha'] != $_SESSION['captcha_answer']) {
        $error = 'Неверный ответ на контрольный вопрос.';
    }
    // Валидация полей
    else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $call_date = trim($_POST['call_date'] ?? '');
        $call_time = trim($_POST['call_time'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $privacy_agree = isset($_POST['privacy_agree']) ? true : false;
        
        if (mb_strlen($name)>255||mb_strlen($subject)>255||strlen($email)>255||mb_strlen($phone)>50||mb_strlen($message)>10000) { $error='Превышена допустимая длина поля.'; }
        elseif (empty($name) || empty($email) || empty($phone) || empty($subject) || empty($message)) {
            $error = 'Пожалуйста, заполните все обязательные поля.';
        }
        elseif (!$privacy_agree) {
            $error = 'Необходимо согласие на обработку персональных данных.';
        }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Некорректный email адрес.';
        }
        else {
            // Формируем дату и время звонка
            $callback_datetime = null;
            if (!empty($call_date) && !empty($call_time)) {
                $callback_datetime = $call_date . ' ' . $call_time . ':00';
                if(!preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:00$/D',$callback_datetime)||strtotime($callback_datetime)===false||strtotime($callback_datetime)<time())appAbort(422,'Выберите будущую дату звонка.');
            }
            
            // Получаем IP адрес
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

            
            // Получаем User Agent и Referrer
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            $referrer = $_SERVER['HTTP_REFERER'] ?? null;
            
            // Сохраняем в базу (email НЕ отправляется, только в админке будет видно)
            try {
                $db->execute("
                    INSERT INTO contact_requests 
                    (name, email, phone, subject, request_type, message, ip_address, user_agent, referrer, callback_datetime, created_at) 
                    VALUES (?, ?, ?, ?, 'contact', ?, ?, ?, ?, ?, NOW())
                ", [$name, $email, $phone, $subject, $message, $ip_address, $user_agent, $referrer, $callback_datetime]);
                
                $success = true;
                
                // Очищаем капчу
                unset($_SESSION['captcha_answer']);
                
                // ПРИМЕЧАНИЕ: Email НЕ отправляется
                // Все запросы модерируются только через админ-панель
            } catch (Exception $e) {
                $error = 'Ошибка при отправке сообщения. Попробуйте позже.';
            }
        }
    }
}

// Генерация CSRF токена
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Генерация капчи
$num1 = rand(1, 10);
$num2 = rand(1, 10);
$_SESSION['captcha_answer'] = $num1 + $num2;

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/header.php';
?>

<section class="contacts-page-section">
    <div class="contacts-page-container">
        <!-- Заголовок страницы -->
        <div class="contacts-page-header">
            <h1><i class="fas fa-address-book"></i> Контакты</h1>
            <p class="contacts-page-subtitle">Свяжитесь с нами удобным для вас способом</p>
        </div>
        
        <div class="contacts-content">
            <!-- Контактная информация -->
            <div class="contacts-info-block">
                <div class="contact-card">
                    <div class="contact-card-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="contact-card-content">
                        <h3>Наш адрес</h3>
                        <p>г. Москва, Красная площадь, д. 1</p>
                    </div>
                </div>
                
                <div class="contact-card">
                    <div class="contact-card-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="contact-card-content">
                        <h3>Телефон</h3>
                        <p><a href="tel:+78000000000">+7 (800) 000-00-00</a></p>
                        <small>Звонок по России бесплатный</small>
                    </div>
                </div>
                
                <div class="contact-card">
                    <div class="contact-card-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="contact-card-content">
                        <h3>Email</h3>
                        <p><a href="mailto:info@auction-land.ru">info@auction-land.ru</a></p>
                        <small>Ответим в течение 24 часов</small>
                    </div>
                </div>
                
                <div class="contact-card">
                    <div class="contact-card-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="contact-card-content">
                        <h3>График работы</h3>
                        <p>Пн-Пт: 9:00 - 18:00</p>
                        <small>Сб-Вс: выходной</small>
                    </div>
                </div>
                
                <div class="contact-card">
                    <div class="contact-card-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="contact-card-content">
                        <h3>Реквизиты</h3>
                        <p><strong>ИНН:</strong> 7701234567</p>
                        <p><strong>ОГРН:</strong> 1234567890123</p>
                    </div>
                </div>
                
                <div class="contact-card social-card">
                    <div class="contact-card-icon">
                        <i class="fas fa-share-alt"></i>
                    </div>
                    <div class="contact-card-content">
                        <h3>Социальные сети</h3>
                        <div class="social-links-contacts">
                            <a href="#" class="social-link-contact"><i class="fab fa-telegram"></i></a>
                            <a href="#" class="social-link-contact"><i class="fab fa-whatsapp"></i></a>
                            <a href="#" class="social-link-contact"><i class="fab fa-viber"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Форма обратной связи -->
            <div class="contacts-form-block" style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); border-radius: 20px; box-shadow: 0 10px 40px rgba(13, 82, 104, 0.15); padding: 40px; border: 2px solid rgba(13, 82, 104, 0.1);">
                <div class="contacts-form-header" style="text-align: center; margin-bottom: 35px;">
                    <h2 style="color: #0d5268; font-weight: 800; font-size: 2rem; margin-bottom: 10px;">
                        <i class="fas fa-paper-plane" style="color: #00bcd4; margin-right: 10px;"></i> 
                        Форма обратной связи
                    </h2>
                    <p style="color: #6c757d; font-size: 1.1rem;">Заполните форму и мы свяжемся с вами в удобное время</p>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success" style="background: linear-gradient(135deg, #4caf50 0%, #45a049 100%); color: white; border: none; border-radius: 12px; padding: 20px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);">
                        <i class="fas fa-check-circle" style="font-size: 24px; margin-right: 10px;"></i>
                        <strong>Спасибо!</strong> Ваше сообщение успешно отправлено. Мы свяжемся с вами в ближайшее время.
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger" style="background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%); color: white; border: none; border-radius: 12px; padding: 20px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(244, 67, 54, 0.3);">
                        <i class="fas fa-exclamation-triangle" style="font-size: 24px; margin-right: 10px;"></i>
                        <strong>Ошибка!</strong> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <style>
                    .contact-form .form-label {
                        font-weight: 600;
                        color: #0d5268;
                        margin-bottom: 10px;
                        display: block;
                    }
                    .contact-form .form-label i {
                        color: #00bcd4;
                        margin-right: 8px;
                    }
                    .contact-form .required {
                        color: #f44336;
                    }
                    .contact-form .form-control,
                    .contact-form .form-select {
                        border: 2px solid #e0e0e0;
                        border-radius: 10px;
                        padding: 12px 15px;
                        transition: all 0.3s;
                        font-size: 1rem;
                    }
                    .contact-form .form-control:focus,
                    .contact-form .form-select:focus {
                        border-color: #00bcd4;
                        box-shadow: 0 0 0 3px rgba(0,188,212,0.1);
                        outline: none;
                    }
                    .contact-form textarea.form-control {
                        resize: vertical;
                        min-height: 120px;
                    }
                    .captcha-block {
                        display: flex;
                        align-items: center;
                        gap: 15px;
                        background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
                        padding: 15px 20px;
                        border-radius: 12px;
                        border: 3px solid #ffffff;
                        box-shadow: 0 4px 15px rgba(0, 188, 212, 0.3);
                    }
                    .captcha-question {
                        font-weight: 700;
                        color: #ffffff !important;
                        font-size: 1.2rem;
                        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
                    }
                    .captcha-input {
                        max-width: 150px;
                    }
                </style>
                <form method="POST" class="contact-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <!-- Honeypot для ботов -->
                    <div style="position: absolute; left: -5000px;">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label" style="font-weight: 600; color: #0d5268; margin-bottom: 10px;">
                                <i class="fas fa-user" style="color: #00bcd4; margin-right: 8px;"></i> 
                                ФИО <span class="required" style="color: #f44336;">*</span>
                            </label>
                            <input type="text" name="name" class="form-control" required 
                                   style="border: 2px solid #e0e0e0; border-radius: 10px; padding: 12px 15px; transition: all 0.3s; font-size: 1rem;"
                                   placeholder="Введите ваше ФИО" 
                                   value="<?php echo isset($_POST['name']) ? sanitize($_POST['name']) : ''; ?>"
                                   onfocus="this.style.borderColor='#00bcd4'; this.style.boxShadow='0 0 0 3px rgba(0,188,212,0.1)'"
                                   onblur="this.style.borderColor='#e0e0e0'; this.style.boxShadow='none'">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label"><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                            <input type="email" name="email" class="form-control" required 
                                   placeholder="example@mail.ru"
                                   value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label"><i class="fas fa-phone"></i> Телефон <span class="required">*</span></label>
                            <input type="tel" name="phone" class="form-control" required 
                                   placeholder="+7 (___) ___-__-__"
                                   value="<?php echo isset($_POST['phone']) ? sanitize($_POST['phone']) : ''; ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label"><i class="fas fa-tag"></i> Тема обращения <span class="required">*</span></label>
                            <select name="subject" class="form-select" required>
                                <option value="">Выберите тему</option>
                                <option value="Заключение договора">Заключение договора</option>
                                <option value="Финансовые вопросы">Финансовые вопросы</option>
                                <option value="Документация по лоту">Документация по лоту</option>
                                <option value="Консультация по услугам">Консультация по услугам</option>
                                <option value="Другие вопросы">Другие вопросы</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label"><i class="fas fa-calendar-alt"></i> Удобная дата звонка</label>
                            <input type="date" name="call_date" class="form-control" 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo isset($_POST['call_date']) ? sanitize($_POST['call_date']) : ''; ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label"><i class="fas fa-clock"></i> Удобное время звонка</label>
                            <select name="call_time" class="form-select">
                                <option value="">Выберите время</option>
                                <?php for ($h = 9; $h <= 18; $h++): ?>
                                    <option value="<?php echo sprintf('%02d:00', $h); ?>">
                                        <?php echo sprintf('%02d:00', $h); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <small class="form-text text-muted">Рабочие часы: 9:00 - 18:00 (Пн-Пт)</small>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label"><i class="fas fa-comment"></i> Сообщение <span class="required">*</span></label>
                            <textarea name="message" class="form-control" rows="5" required 
                                      placeholder="Опишите ваш вопрос подробно..."><?php echo isset($_POST['message']) ? sanitize($_POST['message']) : ''; ?></textarea>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label"><i class="fas fa-shield-alt"></i> Контрольный вопрос <span class="required">*</span></label>
                            <div class="captcha-block">
                                <span class="captcha-question">Сколько будет <?php echo $num1; ?> + <?php echo $num2; ?>?</span>
                                <input type="number" name="captcha" class="form-control captcha-input" required 
                                       placeholder="Введите ответ" min="0" max="20">
                            </div>
                        </div>
                        
                        <div class="col-12" style="margin-top: 20px;">
                            <div class="form-check" style="display: flex; align-items: flex-start; gap: 10px;">
                                <input type="checkbox" class="form-check-input" id="privacy_agree" name="privacy_agree" required
                                       style="width: 20px; height: 20px; margin-top: 2px; cursor: pointer; border: 2px solid #0d5268; border-radius: 4px;">
                                <label class="form-check-label" for="privacy_agree" style="cursor: pointer; color: #2c3e50; font-size: 0.95rem; line-height: 1.5;">
                                    Я даю согласие на обработку моих персональных данных в соответствии с 
                                    <a href="<?php echo url('page/privacy'); ?>" target="_blank" style="color: #00bcd4; text-decoration: underline; font-weight: 600;">Политикой конфиденциальности</a> 
                                    и принимаю условия 
                                    <a href="<?php echo url('page/terms'); ?>" target="_blank" style="color: #00bcd4; text-decoration: underline; font-weight: 600;">Пользовательского соглашения</a>
                                    <span class="required" style="color: #dc3545;">*</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="col-12" style="text-align: center; margin-top: 25px;">
                            <button type="submit" class="btn-submit-contact" style="background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; border: none; border-radius: 50px; padding: 16px 50px; font-size: 1.1rem; font-weight: 700; box-shadow: 0 6px 20px rgba(0, 188, 212, 0.4); cursor: pointer; transition: all 0.3s; text-transform: uppercase; letter-spacing: 1px;"
                                    onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 10px 30px rgba(0, 188, 212, 0.6)'"
                                    onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 6px 20px rgba(0, 188, 212, 0.4)'">
                                <i class="fas fa-paper-plane" style="margin-right: 10px;"></i> Отправить сообщение
                            </button>
                            <p class="form-privacy-text" style="margin-top: 20px; color: #6c757d; font-size: 0.85rem;">
                                <i class="fas fa-lock" style="color: #4caf50; margin-right: 5px;"></i> 
                                Ваши данные надёжно защищены и не передаются третьим лицам
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/footer.php'; ?>

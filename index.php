<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';
require_once INCLUDES_PATH . 'auth.php';

$db = Database::getInstance();

// Получаем SEO мета-теги из базы данных
$seoMeta = getSeoMeta('home');
$pageTitle = $seoMeta['title'] ?: SITE_NAME;
$pageDescription = $seoMeta['description'] ?: SITE_DESCRIPTION;
$pageKeywords = $seoMeta['keywords'] ?: 'земельные участки, аукцион, 178-ФЗ';

// Получаем главную страницу
$page = $db->fetchOne("SELECT * FROM pages WHERE is_homepage = 1 AND status = 'published' LIMIT 1");

if (!$page) {
    $page = [
        'title' => SITE_NAME,
        'content' => '<h2>Добро пожаловать!</h2><p>Сайт находится в разработке.</p>'
    ];
}

// Получаем услуги
$services = $db->fetchAll("SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order");

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/header.php';
?>

<!-- Блок О НАС -->
<section id="about" class="about-section">
    <div class="container">
        <!-- Заголовок блока -->
        <div class="about-header animate-fade">
            <span class="about-subtitle">О КОМПАНИИ</span>
            <h2 class="about-main-title">НЕМНОГО О НАС</h2>
        </div>
        
        <div class="about-content">
            <!-- Левая часть - изображение -->
            <div class="about-image animate-from-left">
                <div class="about-image-wrapper">
                    <img src="<?php echo asset('images/about-building-2.jpg'); ?>" alt="О нас" class="about-img">
                </div>
            </div>
            
            <!-- Правая часть - текст -->
            <div class="about-text animate-from-right">
                <p class="about-description">
                    Мы — компания, специализирующаяся на сопровождении участия в электронных торгах по продаже и 
                    предоставлению в аренду земельных участков, находящихся в государственной и муниципальной собственности, 
                    в рамках Федерального закона № 178-ФЗ. В соответствии с требованиями законодательства и регламентами 
                    электронных торговых площадок участие в таких торгах допускается исключительно для физических лиц. 
                    Сопровождение охватывает все этапы процедуры — от выбора земельного участка 
                    до заключения договора по итогам торгов.
                </p>
                <p class="about-description">
                    Работа с электронными торгами требует внимания к документам и срокам. Мы обеспечиваем сопровождение оформления 
                    электронной подписи, аккредитации на электронных торговых площадках, подготовки и подачи заявок, участия 
                    в торгах и взаимодействия с организатором. Работаем с ключевыми площадками: Росэлторг, РТС-тендер и 
                    Сбербанк-АСТ.
                </p>
                <p class="about-description">
                    Мы строго соблюдаем требования 178-ФЗ, обеспечиваем прозрачность процедур и защиту интересов клиента. 
                    Сопровождение снижает правовые и технические риски и позволяет корректно оформить право аренды либо 
                    собственности на земельный участок.
                </p>
                
                <!-- Преимущества в ряд -->
                <div class="about-features">
                    <div class="about-feature-card animate-on-scroll animate-delay-1">
                        <div class="feature-icon-small">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <h4>Экспертный подход</h4>
                        <p>Опыт сопровождения торгов по 178-ФЗ и глубокое понимание регламентов электронных площадок.</p>
                    </div>
                    
                    <div class="about-feature-card animate-on-scroll animate-delay-2">
                        <div class="feature-icon-small">
                            <i class="fas fa-award"></i>
                        </div>
                        <h4>Индивидуальное сопровождение</h4>
                        <p>Поддержка на каждом этапе участия — от подготовки документов до заключения договора.</p>
                    </div>
                    
                    <div class="about-feature-card animate-on-scroll animate-delay-3">
                        <div class="feature-icon-small">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h4>Юридическая точность</h4>
                        <p>Строгое соблюдение законодательства, прозрачность процедур и контроль всех сроков.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Процесс работы -->
<section id="process" class="how-start-section">
    <div class="container">
        <div class="how-start-header animate-fade">
            <span class="how-start-subtitle">КАК МЫ РАБОТАЕМ</span>
            <h2 class="how-start-title">ПРОЦЕСС РАБОТЫ</h2>
        </div>
        
        <div class="row how-start-steps">
            <!-- Шаг 1 -->
            <div class="col-lg-4 col-md-6 mb-5 animate-on-scroll animate-delay-1">
                <div class="how-start-item">
                    <div class="how-start-visual">
                        <div class="how-start-num-block">
                            <span class="how-start-num">01</span>
                        </div>
                        <div class="how-start-label-block">
                            <span class="how-start-label">ШАГ</span>
                        </div>
                        <div class="how-start-icon-block">
                            <div class="how-start-icon-wrap">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                        </div>
                    </div>
                    <h3 class="how-start-item-title">ОБРАЩЕНИЕ</h3>
                    <h4 class="how-start-item-subtitle">Звонок или заявка на сайте</h4>
                    <p class="how-start-text">
                        Вы оставляете заявку или связываетесь с нами онлайн. Мы консультируем по процедуре участия в 
                        электронных торгах по 178-ФЗ и подбираем актуальные варианты продажи или аренды земельных участков. 
                        Всё взаимодействие происходит дистанционно.
                    </p>
                </div>
            </div>
            
            <!-- Шаг 2 -->
            <div class="col-lg-4 col-md-6 mb-5 animate-on-scroll animate-delay-2">
                <div class="how-start-item">
                    <div class="how-start-visual">
                        <div class="how-start-num-block">
                            <span class="how-start-num">02</span>
                        </div>
                        <div class="how-start-label-block">
                            <span class="how-start-label">ШАГ</span>
                        </div>
                        <div class="how-start-icon-block">
                            <div class="how-start-icon-wrap">
                                <i class="fas fa-handshake"></i>
                            </div>
                        </div>
                    </div>
                    <h3 class="how-start-item-title">ПОДГОТОВКА</h3>
                    <h4 class="how-start-item-subtitle">Подбор и сопровождение</h4>
                    <p class="how-start-text">
                        Оказываем консультационные и организационные услуги в рамках публичной оферты. После согласования 
                        условий производится оплата услуг по реквизитам. Далее сопровождаем оформление электронной подписи, 
                        аккредитацию на электронных торговых площадках и подготовку заявки.
                    </p>
                </div>
            </div>
            
            <!-- Шаг 3 -->
            <div class="col-lg-4 col-md-6 mb-5 animate-on-scroll animate-delay-3">
                <div class="how-start-item">
                    <div class="how-start-visual">
                        <div class="how-start-num-block">
                            <span class="how-start-num">03</span>
                        </div>
                        <div class="how-start-label-block">
                            <span class="how-start-label">ШАГ</span>
                        </div>
                        <div class="how-start-icon-block">
                            <div class="how-start-icon-wrap">
                                <i class="fas fa-file-signature"></i>
                            </div>
                        </div>
                    </div>
                    <h3 class="how-start-item-title">ТОРГИ И ОФОРМЛЕНИЕ</h3>
                    <h4 class="how-start-item-subtitle">Участие и результат</h4>
                    <p class="how-start-text">
                        Сопровождаем участие в электронных торгах и взаимодействие с организатором. Оказываем юридическую 
                        поддержку при заключении договора купли-продажи либо договора аренды земельного участка по итогам 
                        торгов и до завершения процедуры.
                    </p>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <a href="<?php echo url('contacts.php'); ?>" class="btn btn-primary btn-lg px-5">
                <i class="fas fa-handshake me-2"></i>
                Начать сотрудничество
            </a>
        </div>
    </div>
</section>

<!-- Кадастровые услуги -->
<section id="services" class="cadastral-services-section">
    <div class="container">
        <div class="cadastral-header animate-fade">
            <span class="cadastral-subtitle">НАШИ УСЛУГИ</span>
            <h2 class="cadastral-title">СОПРОВОЖДЕНИЕ В ТОРГАХ</h2>
        </div>
        
        <div class="row align-items-center">
            <!-- Левая колонка - список услуг -->
            <div class="col-lg-5 animate-from-left">
                <div class="services-list">
                    <div class="service-item">
                        <div class="service-icon-box">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h4 class="service-item-title">Консультация</h4>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon-box">
                            <i class="fas fa-search-location"></i>
                        </div>
                        <h4 class="service-item-title">Подбор участков</h4>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon-box">
                            <i class="fas fa-file-signature"></i>
                        </div>
                        <h4 class="service-item-title">Электронная подпись</h4>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon-box">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <h4 class="service-item-title">Аккредитация на ЭТП</h4>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon-box">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h4 class="service-item-title">Подготовка заявки</h4>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon-box">
                            <i class="fas fa-gavel"></i>
                        </div>
                        <h4 class="service-item-title">Сопровождение торгов</h4>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon-box">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <h4 class="service-item-title">Оформление результата</h4>
                    </div>
                </div>
            </div>
            
            <!-- Правая колонка - описание -->
            <div class="col-lg-7 animate-from-right">
                <div class="services-content">
                    <div class="services-text">
                        <p>Мы оказываем консультационные и организационные услуги по сопровождению участия физических лиц в электронных аукционах по продаже и аренде земельных участков государственной и муниципальной собственности в рамках Федерального закона № 178-ФЗ. Наша работа выстроена как последовательный процесс, охватывающий все этапы участия в торгах — от первичной консультации до оформления договора по итогам процедуры. Все услуги оказываются в дистанционном формате — вам не требуется посещать офис или выезжать на встречи.</p>
                        
                        <p>На начальном этапе мы консультируем по порядку проведения торгов, требованиям законодательства и регламентам электронных торговых площадок. С учётом целей клиента подбираем актуальные земельные участки, выставленные на аукцион, и разъясняем условия участия. Далее сопровождаем получение электронной подписи и прохождение аккредитации на электронных торговых площадках, необходимых для подачи заявки.</p>
                        
                        <p>В рамках публичной оферты оказываем помощь в подготовке и подаче заявки на участие в торгах, контролируем корректность документов и соблюдение установленных сроков. В процессе проведения аукциона консультируем по вопросам участия и взаимодействия с организатором процедуры.</p>
                        
                        <p>По итогам торгов оказываем юридическую поддержку при заключении договора купли-продажи либо договора аренды земельного участка и сопровождаем процедуру до её завершения. Мы строго соблюдаем требования 178-ФЗ и регламенты торговых площадок, не выступаем участником торгов и не гарантируем результат аукциона. Наше сопровождение направлено на снижение рисков и обеспечение правовой корректности действий клиента.</p>
                    </div>
                    
                    <a href="<?php echo url('page/about'); ?>" class="btn btn-warning btn-lg">
                        <i class="fas fa-arrow-right me-2"></i>
                        ЧИТАТЬ ПОДРОБНЕЕ
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Блок FAQ -->
<?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/faq_section.php'; ?>

<!-- Блок ОТЗЫВЫ -->
<?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/reviews_section.php'; ?>

<script src="/assets/project-notice.js" defer></script>
<?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/footer.php'; ?>

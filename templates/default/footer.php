    </main>
    
    <footer class="main-footer">
        <div class="footer-inner">
            <div class="footer-grid">
                <!-- Блок 1: Статистика -->
                <div class="footer-block animate-on-scroll animate-delay-1">
                    <h3 class="footer-heading">СТАТИСТИКА САЙТА</h3>
                    <?php
                    $db = Database::getInstance();
                    $totalLots = $db->fetchOne("SELECT COUNT(*) as count FROM lots")['count'] ?? 0;
                    $activeLots = $db->fetchOne("SELECT COUNT(*) as count FROM lots l JOIN notices n ON l.notice_id = n.id WHERE n.applications_end_at >= NOW()")['count'] ?? 0;
                    ?>
                    <p class="footer-text">Всего объектов: <strong><?php echo number_format($totalLots, 0, ',', ' '); ?></strong></p>
                    <p class="footer-text">Активных: <strong><?php echo number_format($activeLots, 0, ',', ' '); ?></strong></p>
                </div>
                
                <!-- Блок 2: Реквизиты -->
                <div class="footer-block animate-on-scroll animate-delay-2">
                    <h3 class="footer-heading">НАШИ РЕКВИЗИТЫ</h3>
                    <?php 
                    $company_inn = getSetting('company_inn', '');
                    $company_ogrn = getSetting('company_ogrn', '');
                    ?>
                    <?php if (!empty($company_inn)): ?>
                        <p class="footer-text">ИНН: <?php echo htmlspecialchars($company_inn); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($company_ogrn)): ?>
                        <p class="footer-text">ОГРН: <?php echo htmlspecialchars($company_ogrn); ?></p>
                    <?php endif; ?>
                </div>
                
                <!-- Блок 3: Контакты -->
                <div class="footer-block animate-on-scroll animate-delay-3">
                    <h3 class="footer-heading">СВЯЖИТЕСЬ С НАМИ</h3>
                    <div class="footer-contact-item">
                        <i class="fas fa-phone-alt"></i>
                        <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', getSetting('company_phone', '+78000000000')); ?>"><?php echo appEscape(getSetting('company_phone', '+7 (800) 000-00-00')); ?></a>
                    </div>
                    <div class="footer-contact-item">
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:<?php echo appEscape(getSetting('company_email', 'info@auction-land.ru')); ?>"><?php echo appEscape(getSetting('company_email', 'info@auction-land.ru')); ?></a>
                    </div>
                </div>
                
                <div class="footer-block animate-on-scroll animate-delay-4">
                    <h3 class="footer-heading">МЫ В СОЦСЕТЯХ</h3>
                    <div class="footer-social-icons">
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
        
        <!-- Copyright и ссылки -->
        <div class="footer-bottom">
            <div class="footer-copyright-left">
                <p><?php echo appEscape(getSetting('company_legal_name', 'Общество с ограниченной ответственностью "Аукцион Земельных Участков"')); ?></p>
                <p>Copyright © <?php echo appEscape(getSetting('copyright_year', '2025 - 2026')); ?> <?php echo appEscape(getSetting('site_name', SITE_NAME)); ?></p>
            </div>
            <div class="footer-links-center">
                <a href="<?php echo url('page/terms'); ?>">Пользовательское соглашение</a>
                <span class="separator">|</span>
                <a href="<?php echo url('page/privacy'); ?>">Политика конфиденциальности</a>
                <span class="separator">|</span>
                <a href="<?php echo url('page/offer'); ?>" class="offer-link">
                    <i class="fas fa-file-contract"></i> Публичная оферта
                </a>
            </div>
            <style>
                .footer-links-center a {
                    position: relative;
                    text-decoration: none !important;
                    transition: all 0.3s ease !important;
                }
                
                .footer-links-center a:not(.offer-link)::after {
                    content: '';
                    position: absolute;
                    bottom: -2px;
                    left: 0;
                    width: 0;
                    height: 2px;
                    background: white;
                    transition: width 0.3s ease;
                }
                
                .footer-links-center a:not(.offer-link):hover::after {
                    width: 100%;
                }
                
                .offer-link {
                    background: linear-gradient(135deg, #ff9800 0%, #ff5722 100%) !important;
                    padding: 10px 20px !important;
                    border-radius: 8px !important;
                    color: #ffffff !important;
                    font-weight: 700 !important;
                    font-size: 14px !important;
                    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2) !important;
                    box-shadow: 0 3px 10px rgba(255, 152, 0, 0.4) !important;
                    transition: all 0.3s ease !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    gap: 6px !important;
                }
                
                .offer-link::after {
                    content: '';
                    position: absolute;
                    bottom: -3px;
                    left: 50%;
                    transform: translateX(-50%);
                    width: 0;
                    height: 3px;
                    background: white;
                    border-radius: 2px;
                    transition: width 0.3s ease;
                }
                
                .offer-link:hover {
                    background: linear-gradient(135deg, #ff5722 0%, #ff9800 100%) !important;
                    transform: translateY(-2px) !important;
                    box-shadow: 0 5px 15px rgba(255, 152, 0, 0.6) !important;
                    color: #ffffff !important;
                }
                
                .offer-link:hover::after {
                    width: 80%;
                }
                
                .offer-link i {
                    font-size: 14px;
                }
                
                .footer-links-center {
                    display: flex !important;
                    align-items: center !important;
                    gap: 15px !important;
                    flex-wrap: wrap !important;
                    justify-content: center !important;
                }
            </style>
        </div>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="<?php echo asset('js/main.js'); ?>"></script>
    
    <!-- FAQ Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const faqItems = document.querySelectorAll('.faq-card-item');
        
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-card-question');
            
            question?.addEventListener('click', () => {
                // Закрываем все остальные
                faqItems.forEach(otherItem => {
                    if (otherItem !== item) {
                        otherItem.classList.remove('active');
                    }
                });
                
                // Переключаем текущий
                item.classList.toggle('active');
            });
        });
        
        // Открываем первый вопрос по умолчанию
        if (faqItems.length > 0) {
            faqItems[0].classList.add('active');
        }
        
        // Reviews Slider
        const reviewSlides = document.querySelectorAll('.review-slide');
        const prevBtn = document.querySelector('.reviews-prev');
        const nextBtn = document.querySelector('.reviews-next');
        let currentSlide = 0;
        let autoSlideInterval;
        
        function showSlide(index) {
            reviewSlides.forEach((slide, i) => {
                slide.classList.remove('active');
                if (i === index) {
                    slide.classList.add('active');
                }
            });
        }
        
        function nextSlide() {
            currentSlide = (currentSlide + 1) % reviewSlides.length;
            showSlide(currentSlide);
        }
        
        function prevSlide() {
            currentSlide = (currentSlide - 1 + reviewSlides.length) % reviewSlides.length;
            showSlide(currentSlide);
        }
        
        // Автопрокрутка каждые 5 секунд
        function startAutoSlide() {
            autoSlideInterval = setInterval(nextSlide, 5000);
        }
        
        function stopAutoSlide() {
            clearInterval(autoSlideInterval);
        }
        
        if (prevBtn && nextBtn && reviewSlides.length > 0) {
            prevBtn.addEventListener('click', () => {
                prevSlide();
                stopAutoSlide();
                startAutoSlide(); // Перезапуск таймера
            });
            
            nextBtn.addEventListener('click', () => {
                nextSlide();
                stopAutoSlide();
                startAutoSlide(); // Перезапуск таймера
            });
            
            // Запуск автопрокрутки
            startAutoSlide();
        }
        
        // Кнопка "Наверх"
        const scrollToTopBtn = document.getElementById('scrollToTop');
        
        // Показать/скрыть кнопку при прокрутке
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollToTopBtn?.classList.add('show');
            } else {
                scrollToTopBtn?.classList.remove('show');
            }
        });
        
        // Плавная прокрутка наверх при клике
        scrollToTopBtn?.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        
        // Плавная прокрутка к якорям
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                if (href !== '#' && href.length > 1) {
                    e.preventDefault();
                    const target = document.querySelector(href);
                    if (target) {
                        const offsetTop = target.offsetTop - 100; // Отступ 100px сверху
                        window.scrollTo({
                            top: offsetTop,
                            behavior: 'smooth'
                        });
                    }
                }
            });
        });
        
        // Модальное окно отзыва
        const reviewModal = document.getElementById('addReviewModal');
        if (reviewModal) {
            reviewModal.addEventListener('show.bs.modal', function () {
                // Установка времени начала заполнения формы
                document.getElementById('formStartTime').value = Math.floor(Date.now() / 1000);
                
                // Загрузка капчи
                fetch('<?php echo url('get_captcha.php'); ?>')
                    .then(response => response.json())
                    .then(data => {
                        document.getElementById('captchaQuestion').textContent = data.question;
                    });
            });
        }
        
        // Отправка отзыва
        const submitReviewBtn = document.getElementById('submitReview');
        if (submitReviewBtn) {
            submitReviewBtn.addEventListener('click', function() {
                const form = document.getElementById('addReviewForm');
                const formData = new FormData(form);
                const messageDiv = document.getElementById('reviewFormMessage');
                
                // Валидация
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                
                submitReviewBtn.disabled = true;
                submitReviewBtn.textContent = 'Отправка...';
                
                fetch('<?php echo url('add_review_handler.php'); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        messageDiv.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                        form.reset();
                        setTimeout(() => {
                            bootstrap.Modal.getInstance(reviewModal).hide();
                            messageDiv.innerHTML = '';
                        }, 3000);
                    } else {
                        messageDiv.innerHTML = '<div class="alert alert-danger">' + data.message + '</div>';
                    }
                })
                .catch(error => {
                    messageDiv.innerHTML = '<div class="alert alert-danger">Ошибка отправки. Попробуйте позже.</div>';
                })
                .finally(() => {
                    submitReviewBtn.disabled = false;
                    submitReviewBtn.textContent = 'Отправить отзыв';
                });
            });
        }
    });
    </script>
    
    <!-- Маска для цены -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Форматирование цены с пробелами
        function formatPrice(value) {
            // Убираем все кроме цифр
            let numValue = value.replace(/\D/g, '');
            
            if (numValue === '') return '';
            
            // Добавляем пробелы между разрядами
            return numValue.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }
        
        // Получаем числовое значение без пробелов
        function getNumericValue(value) {
            return value.replace(/\s/g, '');
        }
        
        // Обработка полей цены
        const priceInputs = document.querySelectorAll('.price-input');
        
        priceInputs.forEach(input => {
            // При вводе
            input.addEventListener('input', function(e) {
                let cursorPos = this.selectionStart;
                let oldLength = this.value.length;
                let oldValue = this.value;
                
                // Форматируем
                this.value = formatPrice(this.value);
                
                // Корректируем позицию курсора
                let newLength = this.value.length;
                cursorPos += (newLength - oldLength);
                this.setSelectionRange(cursorPos, cursorPos);
            });
            
            // При потере фокуса - добавляем " ₽"
            input.addEventListener('blur', function() {
                if (this.value && this.value !== '') {
                    if (!this.value.includes('₽')) {
                        this.value = this.value + ' ₽';
                    }
                }
            });
            
            // При фокусе - убираем " ₽"
            input.addEventListener('focus', function() {
                this.value = this.value.replace(' ₽', '');
            });
        });
        
        // При отправке формы - убираем форматирование
        const searchForm = document.querySelector('.search-form');
        if (searchForm) {
            searchForm.addEventListener('submit', function(e) {
                priceInputs.forEach(input => {
                    if (input.value) {
                        input.value = getNumericValue(input.value.replace(' ₽', ''));
                    }
                });
            });
        }
    });
    </script>
    
    <!-- Автодополнение города -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const cityInput = document.getElementById('city-input');
        const autocompleteList = document.getElementById('city-autocomplete');
        
        if (!cityInput) return;
        
        let timeout = null;
        
        cityInput.addEventListener('input', function() {
            clearTimeout(timeout);
            const query = this.value.trim();
            
            if (query.length < 2) {
                autocompleteList.classList.remove('active');
                autocompleteList.innerHTML = '';
                return;
            }
            
            timeout = setTimeout(function() {
                fetch('/api/cities-autocomplete.php?q=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(cities => {
                        if (cities.length === 0) {
                            autocompleteList.classList.remove('active');
                            autocompleteList.innerHTML = '';
                            return;
                        }
                        
                        let html = '';
                        cities.forEach(city => {
                            html += '<div class="autocomplete-item"><i class="fas fa-map-marker-alt"></i>' + city + '</div>';
                        });
                        
                        autocompleteList.innerHTML = html;
                        autocompleteList.classList.add('active');
                        
                        // Клик по варианту
                        document.querySelectorAll('.autocomplete-item').forEach(item => {
                            item.addEventListener('click', function() {
                                cityInput.value = this.textContent.trim();
                                autocompleteList.classList.remove('active');
                                autocompleteList.innerHTML = '';
                            });
                        });
                    })
                    .catch(err => console.error('Ошибка автодополнения:', err));
            }, 300);
        });
        
        // Закрытие при клике вне
        document.addEventListener('click', function(e) {
            if (!cityInput.contains(e.target) && !autocompleteList.contains(e.target)) {
                autocompleteList.classList.remove('active');
                autocompleteList.innerHTML = '';
            }
        });
    });

    // ========== АНИМАЦИИ ПОЯВЛЕНИЯ БЛОКОВ ПРИ ПРОКРУТКЕ ==========
    const observerOptions = {
        threshold: 0.15,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
                observer.unobserve(entry.target); // Анимируем только один раз
            }
        });
    }, observerOptions);

    // Отслеживаем все элементы с классами анимации
    document.querySelectorAll('.animate-on-scroll, .animate-from-left, .animate-from-right, .animate-scale, .animate-fade').forEach(el => {
        observer.observe(el);
    });

    // ========== ЭФФЕКТ ПЕЧАТНОЙ МАШИНКИ ДЛЯ HERO ЗАГОЛОВКА ==========
    const typingElement = document.getElementById('typingText');
    
    if (typingElement && !<?php echo PUBLIC_DEMO?'true':'false'; ?> && !window.matchMedia('(max-width:991px), (prefers-reduced-motion:reduce)').matches) {
        const phrases = [
            'ЗЕМЕЛЬНЫХ УЧАСТКОВ',
            'ПО 178-ФЗ',
            'УЧАСТКОВ ИЖС',
            'ПРОДАЖИ УЧАСТКОВ',
            'АРЕНДЫ УЧАСТКОВ'
        ];
        
        let phraseIndex = 0;
        let charIndex = 0;
        let isDeleting = false;
        let typingSpeed = 100;
        
        function typeEffect() {
            const currentPhrase = phrases[phraseIndex];
            
            if (isDeleting) {
                // Удаление символов
                typingElement.textContent = currentPhrase.substring(0, charIndex - 1);
                charIndex--;
                typingSpeed = 50;
            } else {
                // Печать символов
                typingElement.textContent = currentPhrase.substring(0, charIndex + 1);
                charIndex++;
                typingSpeed = 100;
            }
            
            // Когда фраза полностью напечатана
            if (!isDeleting && charIndex === currentPhrase.length) {
                typingSpeed = 4000; // Пауза 4 секунды
                isDeleting = true;
            }
            
            // Когда фраза полностью удалена
            if (isDeleting && charIndex === 0) {
                isDeleting = false;
                phraseIndex = (phraseIndex + 1) % phrases.length; // Следующая фраза
                typingSpeed = 500; // Небольшая пауза перед следующей фразой
            }
            
            setTimeout(typeEffect, typingSpeed);
        }
        
        // Запуск эффекта
        typeEffect();
    }
    </script>
    
    <!-- Cookie Notice -->
    <div id="cookieNotice" class="cookie-notice" style="display: none;">
        <div class="cookie-notice-content">
            <div class="cookie-notice-text">
                <i class="fas fa-cookie-bite"></i>
                <span>Мы используем cookies для корректной работы сайта. Продолжая использование сайта, вы соглашаетесь с 
                <a href="<?php echo url('page/privacy'); ?>">Политикой конфиденциальности</a>.</span>
            </div>
            <button id="acceptCookies" class="cookie-accept-btn">Принять</button>
        </div>
    </div>
    
    <style>
        .cookie-notice {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #0d5268 0%, #0a3d4d 100%);
            color: white;
            padding: 20px 30px;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.2);
            z-index: 9999;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(100%);
            }
            to {
                transform: translateY(0);
            }
        }
        
        .cookie-notice-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .cookie-notice-text {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
            min-width: 300px;
        }
        
        .cookie-notice-text i {
            font-size: 32px;
            color: #ffa726;
        }
        
        .cookie-notice-text span {
            font-size: 15px;
            line-height: 1.6;
        }
        
        .cookie-notice-text a {
            color: #4fc3f7;
            text-decoration: underline;
            font-weight: 600;
        }
        
        .cookie-notice-text a:hover {
            color: #81d4fa;
        }
        
        .cookie-accept-btn {
            background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            white-space: nowrap;
        }
        
        .cookie-accept-btn:hover {
            background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.5);
        }
        
        @media (max-width: 768px) {
            .cookie-notice {
                padding: 15px 20px;
            }
            
            .cookie-notice-content {
                flex-direction: column;
                text-align: center;
            }
            
            .cookie-notice-text {
                flex-direction: column;
                text-align: center;
            }
            
            .cookie-notice-text i {
                font-size: 24px;
            }
            
            .cookie-notice-text span {
                font-size: 14px;
            }
            
            .cookie-accept-btn {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
    
    <script>
        // Cookie Notice
        document.addEventListener('DOMContentLoaded', function() {
            const cookieNotice = document.getElementById('cookieNotice');
            const acceptBtn = document.getElementById('acceptCookies');
            
            // Проверяем, было ли уже согласие
            if (!localStorage.getItem('cookiesAccepted')) {
                setTimeout(() => {
                    cookieNotice.style.display = 'block';
                }, 1000);
            }
            
            // Обработка клика на кнопку
            acceptBtn.addEventListener('click', function() {
                localStorage.setItem('cookiesAccepted', 'true');
                cookieNotice.style.animation = 'slideDown 0.5s ease';
                setTimeout(() => {
                    cookieNotice.style.display = 'none';
                }, 500);
            });
        });
    </script>
    
    <style>
        @keyframes slideDown {
            from {
                transform: translateY(0);
            }
            to {
                transform: translateY(100%);
            }
        }
    </style>
</body>
</html>

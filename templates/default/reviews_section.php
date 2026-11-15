    <?php
    // Подключаем функции для отзывов
    require_once INCLUDES_PATH . 'reviews_helper.php';
    
    // Получаем отзывы из базы
    $db = Database::getInstance();
    $reviews = $db->fetchAll("SELECT * FROM reviews WHERE status = 'approved' ORDER BY created_at DESC LIMIT 10");
    
    // Разбиваем отзывы по 2 на слайд
    $reviewsChunked = array_chunk($reviews, 2);
    ?>
    
    <!-- Блок ОТЗЫВЫ -->
    <section id="reviews" class="reviews-section">
        <div class="container">
            <!-- Заголовок и описание -->
            <div class="reviews-header animate-fade">
                <span class="reviews-badge">ОТЗЫВЫ КЛИЕНТОВ</span>
                <h2 class="reviews-main-title">ОТЗЫВЫ О НАС</h2>
            </div>
            
            <!-- Карточки отзывов (слайдер) -->
            <div class="reviews-slider animate-scale">
                <div class="reviews-cards">
                    <?php if (!empty($reviewsChunked)): ?>
                        <?php foreach ($reviewsChunked as $index => $chunk): ?>
                            <!-- Слайд <?php echo $index + 1; ?> -->
                            <div class="review-slide <?php echo $index === 0 ? 'active' : ''; ?>">
                                <?php foreach ($chunk as $review): ?>
                                    <div class="review-card">
                                        <div class="review-avatar">
                                            <img src="<?php echo getAvatarByGender($review['name']); ?>" alt="<?php echo sanitize($review['name']); ?>">
                                        </div>
                                        <div class="review-content">
                                            <h3 class="review-name"><?php echo sanitize($review['name']); ?></h3>
                                            <p class="review-position"><?php echo sanitize($review['position']); ?></p>
                                            <p class="review-date"><?php echo date('d.m.Y', strtotime($review['created_at'])); ?></p>
                                            <div class="review-stars">
                                                <?php echo renderStars($review['rating']); ?>
                                            </div>
                                            <p class="review-text"><?php echo nl2br(sanitize($review['review_text'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Заглушка - нет отзывов -->
                        <div class="reviews-empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <h3 class="empty-state-title">Отзывов пока нет. Будьте первым!</h3>
                            <p class="empty-state-text">Поделитесь своим опытом работы с нами и помогите другим клиентам сделать правильный выбор</p>
                        </div>
                    <?php endif; ?>
            </div>
            
            <!-- Кнопки навигации и действия -->
            <div class="reviews-controls">
                <div class="reviews-nav">
                    <button class="reviews-nav-btn reviews-prev"><i class="fas fa-arrow-left"></i></button>
                    <button class="reviews-nav-btn reviews-next"><i class="fas fa-arrow-right"></i></button>
                </div>
                <div class="reviews-actions">
                    <a href="<?php echo url('reviews.php'); ?>" class="btn-reviews">Все отзывы</a>
                    <button type="button" class="btn-add-review" data-bs-toggle="modal" data-bs-target="#addReviewModal">Добавить отзыв</button>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Кнопка "Наверх" -->
    <button id="scrollToTop" class="scroll-to-top" title="Вверх">
        <i class="fas fa-arrow-up"></i>
    </button>
    
    <!-- Модальное окно добавления отзыва -->
    <div class="modal fade" id="addReviewModal" tabindex="-1" aria-labelledby="addReviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addReviewModalLabel">Добавить отзыв</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <form id="addReviewForm">
                        <input type="hidden" name="form_start_time" id="formStartTime">
                        <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
                        
                        <div class="mb-3">
                            <label for="reviewName" class="form-label">Ваше имя <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="reviewName" name="name" required minlength="2" maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label for="reviewPosition" class="form-label">Откуда вы (город, регион)</label>
                            <input type="text" class="form-control" id="reviewPosition" name="position" placeholder="Например: Москва" maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Оценка <span class="text-danger">*</span></label>
                            <div class="rating-input">
                                <input type="radio" name="rating" value="5" id="star5" checked>
                                <label for="star5"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="4" id="star4">
                                <label for="star4"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="3" id="star3">
                                <label for="star3"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="2" id="star2">
                                <label for="star2"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="1" id="star1">
                                <label for="star1"><i class="fas fa-star"></i></label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="reviewText" class="form-label">Ваш отзыв <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="reviewText" name="review_text" rows="4" required minlength="20" maxlength="1000"></textarea>
                            <div class="form-text">Минимум 20 символов</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="captchaAnswer" class="form-label">Проверка: <span id="captchaQuestion">Загрузка...</span> <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="captchaAnswer" name="captcha" required>
                        </div>
                        
                        <div class="alert alert-info">
                            Ваш отзыв будет опубликован после проверки модератором.
                        </div>
                        
                        <div id="reviewFormMessage"></div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="button" class="btn btn-primary" id="submitReview">Отправить отзыв</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Генерируем капчу при открытии модального окна
    document.getElementById('addReviewModal').addEventListener('show.bs.modal', function () {
        // Устанавливаем время начала заполнения формы
        document.getElementById('formStartTime').value = Math.floor(Date.now() / 1000);
        
        // Генерируем простую математическую капчу
        const num1 = Math.floor(Math.random() * 10) + 1;
        const num2 = Math.floor(Math.random() * 10) + 1;
        const answer = num1 + num2;
        
        document.getElementById('captchaQuestion').textContent = num1 + ' + ' + num2 + ' = ?';
        
        // Сохраняем ответ в PHP сессию через AJAX
        fetch('<?php echo url("save_captcha.php"); ?>', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'answer=' + answer
        });
    });
    
    // Отправка формы
    document.getElementById('submitReview').addEventListener('click', function() {
        const form = document.getElementById('addReviewForm');
        const messageDiv = document.getElementById('reviewFormMessage');
        const submitBtn = this;
        
        // Проверка валидности формы
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        
        // Блокируем кнопку
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Отправка...';
        
        // Собираем данные формы
        const formData = new FormData(form);
        
        // Отправляем AJAX запрос
        fetch('<?php echo url("add_review_handler.php"); ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageDiv.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                form.reset();
                setTimeout(() => {
                    bootstrap.Modal.getInstance(document.getElementById('addReviewModal')).hide();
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
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Отправить отзыв';
        });
    });
    </script>

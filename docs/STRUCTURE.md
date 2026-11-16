# Структура репозитория

245 файлов, 41 каталогов. Считаются все отслеживаемые файлы ветки `main`, включая документацию, локальные зависимости, инструменты и CI; корень учтён отдельно. В реестре — прямые и рекурсивные количества. `.git`, приватная конфигурация, вложения, журналы и рабочая БД исключены. Версия программы — 1.4.1; состав hosting ZIP фиксируется собственным манифестом внутри выпуска.

<table width="100%"><thead><tr><th align="left">Каталог</th><th align="left">Файлов прямо</th><th align="left">Подкаталогов прямо</th><th align="left">Файлов рекурсивно</th></tr></thead><tbody><tr><td align="left" valign="top">/</td><td align="right" valign="top">40</td><td align="right" valign="top">13</td><td align="right" valign="top">245</td></tr><tr><td align="left" valign="top">.github/</td><td align="right" valign="top">0</td><td align="right" valign="top">1</td><td align="right" valign="top">3</td></tr><tr><td align="left" valign="top">.github/workflows/</td><td align="right" valign="top">3</td><td align="right" valign="top">0</td><td align="right" valign="top">3</td></tr><tr><td align="left" valign="top">admin/</td><td align="right" valign="top">24</td><td align="right" valign="top">1</td><td align="right" valign="top">26</td></tr><tr><td align="left" valign="top">admin/includes/</td><td align="right" valign="top">2</td><td align="right" valign="top">0</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">api/</td><td align="right" valign="top">2</td><td align="right" valign="top">0</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">assets/</td><td align="right" valign="top">6</td><td align="right" valign="top">4</td><td align="right" valign="top">57</td></tr><tr><td align="left" valign="top">assets/css/</td><td align="right" valign="top">3</td><td align="right" valign="top">0</td><td align="right" valign="top">3</td></tr><tr><td align="left" valign="top">assets/images/</td><td align="right" valign="top">13</td><td align="right" valign="top">0</td><td align="right" valign="top">13</td></tr><tr><td align="left" valign="top">assets/js/</td><td align="right" valign="top">3</td><td align="right" valign="top">0</td><td align="right" valign="top">3</td></tr><tr><td align="left" valign="top">assets/vendor/</td><td align="right" valign="top">1</td><td align="right" valign="top">6</td><td align="right" valign="top">32</td></tr><tr><td align="left" valign="top">assets/vendor/bootstrap/</td><td align="right" valign="top">1</td><td align="right" valign="top">1</td><td align="right" valign="top">10</td></tr><tr><td align="left" valign="top">assets/vendor/bootstrap/dist/</td><td align="right" valign="top">0</td><td align="right" valign="top">2</td><td align="right" valign="top">9</td></tr><tr><td align="left" valign="top">assets/vendor/bootstrap/dist/css/</td><td align="right" valign="top">8</td><td align="right" valign="top">0</td><td align="right" valign="top">8</td></tr><tr><td align="left" valign="top">assets/vendor/bootstrap/dist/js/</td><td align="right" valign="top">1</td><td align="right" valign="top">0</td><td align="right" valign="top">1</td></tr><tr><td align="left" valign="top">assets/vendor/calendar-core/</td><td align="right" valign="top">1</td><td align="right" valign="top">1</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">assets/vendor/calendar-core/locales/</td><td align="right" valign="top">1</td><td align="right" valign="top">0</td><td align="right" valign="top">1</td></tr><tr><td align="left" valign="top">assets/vendor/chartjs/</td><td align="right" valign="top">1</td><td align="right" valign="top">1</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">assets/vendor/chartjs/dist/</td><td align="right" valign="top">1</td><td align="right" valign="top">0</td><td align="right" valign="top">1</td></tr><tr><td align="left" valign="top">assets/vendor/fontawesome/</td><td align="right" valign="top">1</td><td align="right" valign="top">2</td><td align="right" valign="top">10</td></tr><tr><td align="left" valign="top">assets/vendor/fontawesome/css/</td><td align="right" valign="top">1</td><td align="right" valign="top">0</td><td align="right" valign="top">1</td></tr><tr><td align="left" valign="top">assets/vendor/fontawesome/webfonts/</td><td align="right" valign="top">8</td><td align="right" valign="top">0</td><td align="right" valign="top">8</td></tr><tr><td align="left" valign="top">assets/vendor/fullcalendar/</td><td align="right" valign="top">2</td><td align="right" valign="top">0</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">assets/vendor/quill/</td><td align="right" valign="top">1</td><td align="right" valign="top">1</td><td align="right" valign="top">5</td></tr><tr><td align="left" valign="top">assets/vendor/quill/dist/</td><td align="right" valign="top">4</td><td align="right" valign="top">0</td><td align="right" valign="top">4</td></tr><tr><td align="left" valign="top">config/</td><td align="right" valign="top">2</td><td align="right" valign="top">0</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">database/</td><td align="right" valign="top">2</td><td align="right" valign="top">0</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">docs/</td><td align="right" valign="top">11</td><td align="right" valign="top">4</td><td align="right" valign="top">81</td></tr><tr><td align="left" valign="top">docs/assets/</td><td align="right" valign="top">2</td><td align="right" valign="top">2</td><td align="right" valign="top">39</td></tr><tr><td align="left" valign="top">docs/assets/menu/</td><td align="right" valign="top">28</td><td align="right" valign="top">0</td><td align="right" valign="top">28</td></tr><tr><td align="left" valign="top">docs/assets/wdsr/</td><td align="right" valign="top">9</td><td align="right" valign="top">0</td><td align="right" valign="top">9</td></tr><tr><td align="left" valign="top">docs/diagrams/</td><td align="right" valign="top">5</td><td align="right" valign="top">1</td><td align="right" valign="top">10</td></tr><tr><td align="left" valign="top">docs/diagrams/mobile/</td><td align="right" valign="top">5</td><td align="right" valign="top">0</td><td align="right" valign="top">5</td></tr><tr><td align="left" valign="top">docs/screenshots/</td><td align="right" valign="top">13</td><td align="right" valign="top">0</td><td align="right" valign="top">13</td></tr><tr><td align="left" valign="top">docs/technology-logos/</td><td align="right" valign="top">8</td><td align="right" valign="top">0</td><td align="right" valign="top">8</td></tr><tr><td align="left" valign="top">includes/</td><td align="right" valign="top">15</td><td align="right" valign="top">0</td><td align="right" valign="top">15</td></tr><tr><td align="left" valign="top">resources/</td><td align="right" valign="top">2</td><td align="right" valign="top">0</td><td align="right" valign="top">2</td></tr><tr><td align="left" valign="top">templates/</td><td align="right" valign="top">0</td><td align="right" valign="top">1</td><td align="right" valign="top">4</td></tr><tr><td align="left" valign="top">templates/default/</td><td align="right" valign="top">4</td><td align="right" valign="top">0</td><td align="right" valign="top">4</td></tr><tr><td align="left" valign="top">tests/</td><td align="right" valign="top">5</td><td align="right" valign="top">0</td><td align="right" valign="top">5</td></tr><tr><td align="left" valign="top">tools/</td><td align="right" valign="top">5</td><td align="right" valign="top">0</td><td align="right" valign="top">5</td></tr><tr><td align="left" valign="top">var/</td><td align="right" valign="top">1</td><td align="right" valign="top">0</td><td align="right" valign="top">1</td></tr></tbody></table>

<details><summary>/ · 40 файлов</summary>

- `.editorconfig` — Правила доступа, окружения или инструментов: .editorconfig
- `.gitattributes` — Правила доступа, окружения или инструментов: .gitattributes
- `.gitignore` — Правила доступа, окружения или инструментов: .gitignore
- `.htaccess` — Правила доступа, окружения или инструментов: .htaccess
- `.user.ini` — Правила доступа, окружения или инструментов: .user.ini
- `add_review_handler.php` — Обработка публичного отзыва с проверкой полей и ограничений
- `article.php` — Публичная карточка опубликованной статьи
- `articles.php` — Публичный список опубликованных статей
- `catalog.php` — Каталог участков, фильтры и страницы результатов
- `CHANGELOG.md` — Подтверждённая история продукта и отдельные редакции документации
- `contacts.php` — Публичные контакты и форма обращения
- `download.php` — Страница получения разрешённой поставки ТоргиЗемлей
- `favicon.php` — Выдача проверенного значка сайта
- `get_captcha.php` — Формирование проверочного задания публичной формы
- `help.html` — Ресурс/метаданные help.html · .
- `index.php` — Публичная главная с опубликованным содержимым и участками
- `install.php` — HTTP-точка входа в мастер новой установки
- `LICENSE` — Условия использования собственного кода
- `links-simple-list.php` — Закрытый устаревший служебный перечень ссылок, ответ 404
- `logo.php` — Выдача разрешённого изображения логотипа
- `lot.php` — Совместимый адрес карточки лота
- `media.php` — Контролируемая выдача изображений из приватного хранилища
- `news.php` — Публичный список новостей и карточка публикации
- `NOTICE` — Правообладатель, реквизиты WDSR и сведения о разработчике
- `object.php` — Карточка участка, извещение и доступные действия посетителя
- `page.php` — Публичная страница по разрешённому адресу
- `print.php` — Печатное представление разрешённой карточки участка
- `README.md` — Обзор продукта, навигация, ключевые функции и получение поставки
- `RELEASE-MANIFEST.json` — Реестр, схема или справочное наполнение: RELEASE-MANIFEST
- `reviews.php` — Публичные отзывы и форма их отправки
- `robots.php` — Динамические правила индексации по настройкам сайта
- `robots.txt` — Ресурс/метаданные robots.txt · .
- `save_captcha.php` — Закрытый устаревший маршрут сохранения CAPTCHA, ответ 404
- `search.php` — Поиск опубликованных материалов и участков
- `SECURITY.md` — Постоянное руководство: SECURITY
- `sitemap-generate.php` — Совместимая точка генерации карты публичных адресов
- `sitemap.php` — Динамическая XML-карта опубликованных страниц и карточек
- `submit_request.php` — Валидация и сохранение обращения посетителя
- `upload.php` — Закрытый устаревший публичный загрузчик
- `VERSION` — Ресурс/метаданные VERSION · .

</details>
<details><summary>.github/ · 0 файлов</summary>


</details>
<details><summary>.github/workflows/ · 3 файлов</summary>

- `.github/workflows/functional.yml` — Настройка CI: functional
- `.github/workflows/publication.yml` — Настройка CI: publication
- `.github/workflows/quality.yml` — Настройка CI: quality

</details>
<details><summary>admin/ · 24 файлов</summary>

- `admin/.htaccess` — Правила доступа, окружения или инструментов: admin/.htaccess
- `admin/articles.php` — Создание, редактирование и статусы публикаций-статей
- `admin/create_object.php` — Форма и сохранение новой карточки участка
- `admin/crm.php` — Календарь задач, статусы, назначение и проверка приватности
- `admin/edit_object.php` — Редактирование участка, условий и связанного извещения
- `admin/exchange.php` — Административный атомарный импорт и экспорт каталога JSON
- `admin/fix_permissions.php` — Отключённый служебный маршрут изменения файловых прав
- `admin/import.php` — Совместимый переход к безопасному обмену каталогом
- `admin/index.php` — Панель администратора с подтверждёнными показателями базы
- `admin/login.php` — Вход в рабочую установку и публичный режим обзора
- `admin/logout.php` — Подтверждение выхода и завершение сессии
- `admin/messages.php` — Просмотр и обработка сообщений посетителей
- `admin/news.php` — Создание, редактирование и публикация новостей
- `admin/objects.php` — Административный список участков и фильтры карточек
- `admin/pages.php` — Редактирование публичных страниц и выбор главной
- `admin/requests.php` — Обработка обращений и заявок на участие в торгах
- `admin/reviews.php` — Модерация и ответы на отзывы
- `admin/security.php` — Снимок файлов, контроль изменений и журнал ошибок
- `admin/seo.php` — SEO-метаданные, индексация и параметры страниц
- `admin/settings.php` — Название сайта, контакты, логотип и параметры оформления
- `admin/social.php` — Управление ссылками на социальные сети
- `admin/statistics.php` — Показатели фактически собранных посещений и активности
- `admin/upload_image.php` — Авторизованная проверка и перекодирование изображений
- `admin/users.php` — Создание и изменение администраторов и сотрудников moderator

</details>
<details><summary>admin/includes/ · 2 файлов</summary>

- `admin/includes/pagination.php` — Ссылки страниц административных списков
- `admin/includes/sidebar.php` — Общая боковая навигация панели по действующим правам

</details>
<details><summary>api/ · 2 файлов</summary>

- `api/autocomplete_location.php` — Подсказки местоположения из доступных справочных данных
- `api/cities-autocomplete.php` — Поиск города для формы без внешней геолокации

</details>
<details><summary>assets/ · 6 файлов</summary>

- `assets/attribution.css` — Оформление защищённого блока правообладателя
- `assets/entry.css` — Оформление страницы входа и публичного обзора
- `assets/help.css` — Оформление автономного пользовательского руководства
- `assets/help.js` — Навигация и поиск в пользовательском руководстве
- `assets/installer.css` — Оформление шагов мастера новой установки
- `assets/installer.js` — Клиентское взаимодействие с формами установщика

</details>
<details><summary>assets/css/ · 3 файлов</summary>

- `assets/css/admin.css` — Оформление или взаимодействие раздела admin · assets/css
- `assets/css/polish.css` — Оформление или взаимодействие раздела polish · assets/css
- `assets/css/style.css` — Оформление или взаимодействие раздела style · assets/css

</details>
<details><summary>assets/images/ · 13 файлов</summary>

- `assets/images/about-building-2.jpg` — Графический ресурс about-building-2 · assets/images
- `assets/images/about-building-3.jpg` — Графический ресурс about-building-3 · assets/images
- `assets/images/about-building-4.jpg` — Графический ресурс about-building-4 · assets/images
- `assets/images/about-building.jpg` — Графический ресурс about-building · assets/images
- `assets/images/about-building.svg` — Графический ресурс about-building · assets/images
- `assets/images/avatar-female.svg` — Графический ресурс avatar-female · assets/images
- `assets/images/avatar-male.svg` — Графический ресурс avatar-male · assets/images
- `assets/images/favicon.ico` — Графический ресурс favicon · assets/images
- `assets/images/favicon.png` — Графический ресурс favicon · assets/images
- `assets/images/hero-bg.jpg` — Графический ресурс hero-bg · assets/images
- `assets/images/logo-geo.svg` — Графический ресурс logo-geo · assets/images
- `assets/images/logo-new.png` — Графический ресурс logo-new · assets/images
- `assets/images/og-image.png` — Графический ресурс og-image · assets/images

</details>
<details><summary>assets/js/ · 3 файлов</summary>

- `assets/js/admin.js` — Оформление или взаимодействие раздела admin · assets/js
- `assets/js/main.js` — Оформление или взаимодействие раздела main · assets/js
- `assets/js/polish.js` — Оформление или взаимодействие раздела polish · assets/js

</details>
<details><summary>assets/vendor/ · 1 файлов</summary>

- `assets/vendor/manifest.json` — Локальная сторонняя зависимость: assets/vendor · manifest.json

</details>
<details><summary>assets/vendor/bootstrap/ · 1 файлов</summary>

- `assets/vendor/bootstrap/LICENSE` — Условия использования собственного кода

</details>
<details><summary>assets/vendor/bootstrap/dist/ · 0 файлов</summary>


</details>
<details><summary>assets/vendor/bootstrap/dist/css/ · 8 файлов</summary>

- `assets/vendor/bootstrap/dist/css/bootstrap-grid.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap-grid.min.css
- `assets/vendor/bootstrap/dist/css/bootstrap-grid.rtl.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap-grid.rtl.min.css
- `assets/vendor/bootstrap/dist/css/bootstrap-reboot.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap-reboot.min.css
- `assets/vendor/bootstrap/dist/css/bootstrap-reboot.rtl.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap-reboot.rtl.min.css
- `assets/vendor/bootstrap/dist/css/bootstrap-utilities.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap-utilities.min.css
- `assets/vendor/bootstrap/dist/css/bootstrap-utilities.rtl.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap-utilities.rtl.min.css
- `assets/vendor/bootstrap/dist/css/bootstrap.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap.min.css
- `assets/vendor/bootstrap/dist/css/bootstrap.rtl.min.css` — Локальная сторонняя зависимость: bootstrap/dist/css · bootstrap.rtl.min.css

</details>
<details><summary>assets/vendor/bootstrap/dist/js/ · 1 файлов</summary>

- `assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js` — Локальная сторонняя зависимость: bootstrap/dist/js · bootstrap.bundle.min.js

</details>
<details><summary>assets/vendor/calendar-core/ · 1 файлов</summary>

- `assets/vendor/calendar-core/LICENSE.md` — Локальная сторонняя зависимость: calendar-core · LICENSE.md

</details>
<details><summary>assets/vendor/calendar-core/locales/ · 1 файлов</summary>

- `assets/vendor/calendar-core/locales/ru.global.min.js` — Локальная сторонняя зависимость: calendar-core/locales · ru.global.min.js

</details>
<details><summary>assets/vendor/chartjs/ · 1 файлов</summary>

- `assets/vendor/chartjs/LICENSE.md` — Локальная сторонняя зависимость: chartjs · LICENSE.md

</details>
<details><summary>assets/vendor/chartjs/dist/ · 1 файлов</summary>

- `assets/vendor/chartjs/dist/chart.umd.js` — Локальная сторонняя зависимость: chartjs/dist · chart.umd.js

</details>
<details><summary>assets/vendor/fontawesome/ · 1 файлов</summary>

- `assets/vendor/fontawesome/LICENSE.txt` — Локальная сторонняя зависимость: fontawesome · LICENSE.txt

</details>
<details><summary>assets/vendor/fontawesome/css/ · 1 файлов</summary>

- `assets/vendor/fontawesome/css/all.min.css` — Локальная сторонняя зависимость: fontawesome/css · all.min.css

</details>
<details><summary>assets/vendor/fontawesome/webfonts/ · 8 файлов</summary>

- `assets/vendor/fontawesome/webfonts/fa-brands-400.ttf` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-brands-400.ttf
- `assets/vendor/fontawesome/webfonts/fa-brands-400.woff2` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-brands-400.woff2
- `assets/vendor/fontawesome/webfonts/fa-regular-400.ttf` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-regular-400.ttf
- `assets/vendor/fontawesome/webfonts/fa-regular-400.woff2` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-regular-400.woff2
- `assets/vendor/fontawesome/webfonts/fa-solid-900.ttf` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-solid-900.ttf
- `assets/vendor/fontawesome/webfonts/fa-solid-900.woff2` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-solid-900.woff2
- `assets/vendor/fontawesome/webfonts/fa-v4compatibility.ttf` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-v4compatibility.ttf
- `assets/vendor/fontawesome/webfonts/fa-v4compatibility.woff2` — Локальная сторонняя зависимость: fontawesome/webfonts · fa-v4compatibility.woff2

</details>
<details><summary>assets/vendor/fullcalendar/ · 2 файлов</summary>

- `assets/vendor/fullcalendar/index.global.min.js` — Локальная сторонняя зависимость: fullcalendar · index.global.min.js
- `assets/vendor/fullcalendar/LICENSE.md` — Локальная сторонняя зависимость: fullcalendar · LICENSE.md

</details>
<details><summary>assets/vendor/quill/ · 1 файлов</summary>

- `assets/vendor/quill/LICENSE` — Условия использования собственного кода

</details>
<details><summary>assets/vendor/quill/dist/ · 4 файлов</summary>

- `assets/vendor/quill/dist/quill.core.js.LICENSE.txt` — Локальная сторонняя зависимость: quill/dist · quill.core.js.LICENSE.txt
- `assets/vendor/quill/dist/quill.js` — Локальная сторонняя зависимость: quill/dist · quill.js
- `assets/vendor/quill/dist/quill.js.LICENSE.txt` — Локальная сторонняя зависимость: quill/dist · quill.js.LICENSE.txt
- `assets/vendor/quill/dist/quill.snow.css` — Локальная сторонняя зависимость: quill/dist · quill.snow.css

</details>
<details><summary>config/ · 2 файлов</summary>

- `config/.htaccess` — Правила доступа, окружения или инструментов: config/.htaccess
- `config/config.php` — Несекретная точка загрузки внешней конфигурации

</details>
<details><summary>database/ · 2 файлов</summary>

- `database/.htaccess` — Правила доступа, окружения или инструментов: database/.htaccess
- `database/schema.sql` — Реестр, схема или справочное наполнение: schema

</details>
<details><summary>docs/ · 11 файлов</summary>

- `docs/DATABASE.md` — Таблицы, столбцы, ключи и границы модели данных
- `docs/DEPENDENCIES.md` — Версии, назначение и лицензии зависимостей
- `docs/DEVELOPMENT.md` — Постоянное руководство: DEVELOPMENT
- `docs/INDEX.md` — Индекс постоянной документации
- `docs/INSTALL.md` — Первичная установка и безопасное создание владельца
- `docs/nginx.conf.example` — Ресурс/метаданные nginx.conf.example · docs
- `docs/OPERATIONS.md` — Рабочие данные, обновление, резервирование и восстановление
- `docs/ROUTES.md` — Публичные и служебные маршруты с назначением обработчиков
- `docs/SCREENS.md` — Каталог экранов, ролей, состояний и покрытия снимками
- `docs/STRUCTURE.md` — Каталоги, прямые количества и полный состав Git
- `docs/TESTING.md` — Среды, команды и границы воспроизводимых проверок

</details>
<details><summary>docs/assets/ · 2 файлов</summary>

- `docs/assets/technologies-mobile.svg` — Схема продукта/структуры/данных: technologies-mobile
- `docs/assets/technologies.svg` — Схема продукта/структуры/данных: technologies

</details>
<details><summary>docs/assets/menu/ · 28 файлов</summary>

- `docs/assets/menu/01-mobile.svg` — Мобильная графическая кнопка: 📌 Обзор
- `docs/assets/menu/01.svg` — Графическая кнопка: 📌 Обзор
- `docs/assets/menu/02-mobile.svg` — Мобильная графическая кнопка: 🔑 Демо
- `docs/assets/menu/02.svg` — Графическая кнопка: 🔑 Демо
- `docs/assets/menu/03-mobile.svg` — Мобильная графическая кнопка: 🛠️ Установка
- `docs/assets/menu/03.svg` — Графическая кнопка: 🛠️ Установка
- `docs/assets/menu/04-mobile.svg` — Мобильная графическая кнопка: 💻 Экраны
- `docs/assets/menu/04.svg` — Графическая кнопка: 💻 Экраны
- `docs/assets/menu/05-mobile.svg` — Мобильная графическая кнопка: 🧭 Архитектура
- `docs/assets/menu/05.svg` — Графическая кнопка: 🧭 Архитектура
- `docs/assets/menu/06-mobile.svg` — Мобильная графическая кнопка: 📂 Структура
- `docs/assets/menu/06.svg` — Графическая кнопка: 📂 Структура
- `docs/assets/menu/07-mobile.svg` — Мобильная графическая кнопка: 🌐 Публичная часть
- `docs/assets/menu/07.svg` — Графическая кнопка: 🌐 Публичная часть
- `docs/assets/menu/08-mobile.svg` — Мобильная графическая кнопка: 👥 Кабинеты
- `docs/assets/menu/08.svg` — Графическая кнопка: 👥 Кабинеты
- `docs/assets/menu/09-mobile.svg` — Мобильная графическая кнопка: 🔐 Управление
- `docs/assets/menu/09.svg` — Графическая кнопка: 🔐 Управление
- `docs/assets/menu/10-mobile.svg` — Мобильная графическая кнопка: 🔧 Компоненты
- `docs/assets/menu/10.svg` — Графическая кнопка: 🔧 Компоненты
- `docs/assets/menu/11-mobile.svg` — Мобильная графическая кнопка: 🧰 Технологии
- `docs/assets/menu/11.svg` — Графическая кнопка: 🧰 Технологии
- `docs/assets/menu/12-mobile.svg` — Мобильная графическая кнопка: 💾 Данные
- `docs/assets/menu/12.svg` — Графическая кнопка: 💾 Данные
- `docs/assets/menu/13-mobile.svg` — Мобильная графическая кнопка: 🕘 История
- `docs/assets/menu/13.svg` — Графическая кнопка: 🕘 История
- `docs/assets/menu/14-mobile.svg` — Мобильная графическая кнопка: 📚 Документация
- `docs/assets/menu/14.svg` — Графическая кнопка: 📚 Документация

</details>
<details><summary>docs/assets/wdsr/ · 9 файлов</summary>

- `docs/assets/wdsr/dzen.svg` — Фирменная кнопка или источник WDSR: dzen
- `docs/assets/wdsr/LICENSE-CC0.txt` — Фирменная кнопка или источник WDSR: LICENSE-CC0
- `docs/assets/wdsr/max.svg` — Фирменная кнопка или источник WDSR: max
- `docs/assets/wdsr/rutube.svg` — Фирменная кнопка или источник WDSR: rutube
- `docs/assets/wdsr/SOURCES.json` — Источники и лицензии графических ресурсов
- `docs/assets/wdsr/telegram.svg` — Фирменная кнопка или источник WDSR: telegram
- `docs/assets/wdsr/vk.svg` — Фирменная кнопка или источник WDSR: vk
- `docs/assets/wdsr/x.svg` — Фирменная кнопка или источник WDSR: x
- `docs/assets/wdsr/youtube.svg` — Фирменная кнопка или источник WDSR: youtube

</details>
<details><summary>docs/diagrams/ · 5 файлов</summary>

- `docs/diagrams/er.svg` — Схема продукта/структуры/данных: er
- `docs/diagrams/platform.svg` — Схема продукта/структуры/данных: platform
- `docs/diagrams/server.svg` — Схема продукта/структуры/данных: server
- `docs/diagrams/structure.svg` — Схема продукта/структуры/данных: structure
- `docs/diagrams/technologies.svg` — Схема продукта/структуры/данных: technologies

</details>
<details><summary>docs/diagrams/mobile/ · 5 файлов</summary>

- `docs/diagrams/mobile/er.svg` — Схема продукта/структуры/данных: er
- `docs/diagrams/mobile/platform.svg` — Схема продукта/структуры/данных: platform
- `docs/diagrams/mobile/server.svg` — Схема продукта/структуры/данных: server
- `docs/diagrams/mobile/structure.svg` — Схема продукта/структуры/данных: structure
- `docs/diagrams/mobile/technologies.svg` — Схема продукта/структуры/данных: technologies

</details>
<details><summary>docs/screenshots/ · 13 файлов</summary>

- `docs/screenshots/articles.jpg` — Снимок интерфейса или реестр состояний: articles
- `docs/screenshots/catalog.jpg` — Снимок интерфейса или реестр состояний: catalog
- `docs/screenshots/crm.jpg` — Снимок интерфейса или реестр состояний: crm
- `docs/screenshots/dashboard.jpg` — Снимок интерфейса или реестр состояний: dashboard
- `docs/screenshots/entry.jpg` — Снимок интерфейса или реестр состояний: entry
- `docs/screenshots/home.jpg` — Снимок интерфейса или реестр состояний: home
- `docs/screenshots/installer.jpg` — Снимок интерфейса или реестр состояний: installer
- `docs/screenshots/manifest.json` — Снимок интерфейса или реестр состояний: manifest
- `docs/screenshots/mobile-crm.jpg` — Снимок интерфейса или реестр состояний: mobile-crm
- `docs/screenshots/mobile-home.jpg` — Снимок интерфейса или реестр состояний: mobile-home
- `docs/screenshots/object.jpg` — Снимок интерфейса или реестр состояний: object
- `docs/screenshots/requests.jpg` — Снимок интерфейса или реестр состояний: requests
- `docs/screenshots/settings.jpg` — Снимок интерфейса или реестр состояний: settings

</details>
<details><summary>docs/technology-logos/ · 8 файлов</summary>

- `docs/technology-logos/css3.svg` — Графический ресурс css3 · docs/technology-logos
- `docs/technology-logos/html5.svg` — Графический ресурс html5 · docs/technology-logos
- `docs/technology-logos/javascript.svg` — Графический ресурс javascript · docs/technology-logos
- `docs/technology-logos/linux.svg` — Графический ресурс linux · docs/technology-logos
- `docs/technology-logos/mysql.svg` — Графический ресурс mysql · docs/technology-logos
- `docs/technology-logos/nginx.svg` — Графический ресурс nginx · docs/technology-logos
- `docs/technology-logos/php.svg` — Графический ресурс php · docs/technology-logos
- `docs/technology-logos/SOURCES.md` — Постоянное руководство: SOURCES

</details>
<details><summary>includes/ · 15 файлов</summary>

- `includes/.htaccess` — Правила доступа, окружения или инструментов: includes/.htaccess
- `includes/analytics.php` — Учёт разрешённой активности вне публичного демо
- `includes/auth.php` — Проверка текущего пользователя, ролей, входа и выхода
- `includes/bootstrap.php` — Внешняя конфигурация, пути, сессии и общие защитные проверки
- `includes/db.php` — Подключение MySQL и единые методы запросов
- `includes/demo_seed.php` — Вымышленные учебные участки, обращения и случайные доступы
- `includes/error_handler.php` — Обработка исключений и безопасные ответы посетителю
- `includes/functions.php` — Публичные функции каталога, форматирование и параметры сайта
- `includes/install_storage.php` — Безопасное внешнее или проверенное закрытое хранилище
- `includes/installer.php` — Проверка среды, пустой БД и однократная установка 20 таблиц
- `includes/installer_view.php` — HTML-шаги мастера и подтверждение создания администратора
- `includes/lot_exchange.php` — Контракт обмена лотами JSON и транзакционный импорт
- `includes/reviews_helper.php` — Выборка и представление опубликованных отзывов
- `includes/security.php` — Очистка HTML, CSRF, права и валидация задач/участков
- `includes/validation.php` — Проверка входных полей публичных и рабочих форм

</details>
<details><summary>resources/ · 2 файлов</summary>

- `resources/.htaccess` — Правила доступа, окружения или инструментов: resources/.htaccess
- `resources/index.php` — Закрытая точка служебного каталога ресурсов

</details>
<details><summary>templates/ · 0 файлов</summary>


</details>
<details><summary>templates/default/ · 4 файлов</summary>

- `templates/default/faq_section.php` — Блок публичных вопросов и ответов
- `templates/default/footer.php` — Подвал сайта с контактами и атрибуцией
- `templates/default/header.php` — Общая шапка, метаданные и навигация публичных страниц
- `templates/default/reviews_section.php` — Публичный блок отзывов

</details>
<details><summary>tests/ · 5 файлов</summary>

- `tests/documentation.py` — Проверка документации, версий, графики и реестров
- `tests/exchange.php` — Тест очистки HTML, экспорта, валидации и отката импорта
- `tests/functional.py` — Изолированная HTTP-проверка установки, входа, прав и восстановления
- `tests/http_support.py` — Временный PHP-сервер, HTTP-клиент и доступ только к тестовой БД
- `tests/setup.php` — Создание строго выделенной пустой учебной базы CI

</details>
<details><summary>tools/ · 5 файлов</summary>

- `tools/check_publication.py` — Поиск секретов в истории Git и публикуемых файлах
- `tools/inventory.py` — Каталоги Git, схемы структуры и SHA-256 поставляемых исходников
- `tools/package.py` — Раздельная упаковка hosting и полного комплекта исходников
- `tools/reference_tables.py` — Ресурс/метаданные reference_tables.py · tools
- `tools/start_ci_database.sh` — Одноразовая MySQL CI со случайным маскированным паролем

</details>
<details><summary>var/ · 1 файлов</summary>

- `var/.htaccess` — Правила доступа, окружения или инструментов: var/.htaccess

</details>

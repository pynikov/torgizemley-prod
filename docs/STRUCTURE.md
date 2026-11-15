# Структура репозитория

217 файлов, 40 каталогов. Считаются все отслеживаемые файлы ветки `main`, включая документацию, локальные зависимости, инструменты и CI; корень учтён отдельно. В реестре — прямые и рекурсивные количества. `.git`, приватная конфигурация, вложения, журналы и рабочая БД исключены. Версия программы — 1.4.1; состав hosting ZIP фиксируется собственным манифестом внутри выпуска.

<table width="100%"><thead><tr><th align="left">Каталог</th><th>Файлов прямо</th><th>Подкаталогов прямо</th><th>Файлов рекурсивно</th></tr></thead><tbody><tr><td>/</td><td>41</td><td>13</td><td>217</td></tr><tr><td>.github/</td><td>0</td><td>1</td><td>4</td></tr><tr><td>.github/workflows/</td><td>4</td><td>0</td><td>4</td></tr><tr><td>admin/</td><td>24</td><td>1</td><td>26</td></tr><tr><td>admin/includes/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>api/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>assets/</td><td>6</td><td>4</td><td>57</td></tr><tr><td>assets/css/</td><td>3</td><td>0</td><td>3</td></tr><tr><td>assets/images/</td><td>13</td><td>0</td><td>13</td></tr><tr><td>assets/js/</td><td>3</td><td>0</td><td>3</td></tr><tr><td>assets/vendor/</td><td>1</td><td>6</td><td>32</td></tr><tr><td>assets/vendor/bootstrap/</td><td>1</td><td>1</td><td>10</td></tr><tr><td>assets/vendor/bootstrap/dist/</td><td>0</td><td>2</td><td>9</td></tr><tr><td>assets/vendor/bootstrap/dist/css/</td><td>8</td><td>0</td><td>8</td></tr><tr><td>assets/vendor/bootstrap/dist/js/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/calendar-core/</td><td>1</td><td>1</td><td>2</td></tr><tr><td>assets/vendor/calendar-core/locales/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/chartjs/</td><td>1</td><td>1</td><td>2</td></tr><tr><td>assets/vendor/chartjs/dist/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/fontawesome/</td><td>1</td><td>2</td><td>10</td></tr><tr><td>assets/vendor/fontawesome/css/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/fontawesome/webfonts/</td><td>8</td><td>0</td><td>8</td></tr><tr><td>assets/vendor/fullcalendar/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>assets/vendor/quill/</td><td>1</td><td>1</td><td>5</td></tr><tr><td>assets/vendor/quill/dist/</td><td>4</td><td>0</td><td>4</td></tr><tr><td>config/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>database/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>docs/</td><td>11</td><td>4</td><td>51</td></tr><tr><td>docs/assets/</td><td>0</td><td>1</td><td>9</td></tr><tr><td>docs/assets/wdsr/</td><td>9</td><td>0</td><td>9</td></tr><tr><td>docs/diagrams/</td><td>5</td><td>1</td><td>10</td></tr><tr><td>docs/diagrams/mobile/</td><td>5</td><td>0</td><td>5</td></tr><tr><td>docs/screenshots/</td><td>13</td><td>0</td><td>13</td></tr><tr><td>docs/technology-logos/</td><td>8</td><td>0</td><td>8</td></tr><tr><td>includes/</td><td>15</td><td>0</td><td>15</td></tr><tr><td>resources/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>templates/</td><td>0</td><td>1</td><td>4</td></tr><tr><td>templates/default/</td><td>4</td><td>0</td><td>4</td></tr><tr><td>tests/</td><td>5</td><td>0</td><td>5</td></tr><tr><td>tools/</td><td>5</td><td>0</td><td>5</td></tr><tr><td>var/</td><td>1</td><td>0</td><td>1</td></tr></tbody></table>

<details><summary>/ · 41 файлов</summary>


</details>
<details><summary>.github/ · 0 файлов</summary>


</details>
<details><summary>.github/workflows/ · 4 файлов</summary>

- `.github/workflows/functional.yml` — Настройка CI: functional
- `.github/workflows/publication.yml` — Настройка CI: publication
- `.github/workflows/quality.yml` — Настройка CI: quality
- `.github/workflows/repository-style.yml` — Настройка CI: repository-style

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
<details><summary>docs/assets/ · 0 файлов</summary>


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


</details>
<details><summary>var/ · 1 файлов</summary>

- `var/.htaccess` — Правила доступа, окружения или инструментов: var/.htaccess

</details>

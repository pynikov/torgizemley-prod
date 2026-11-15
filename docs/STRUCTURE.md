# Структура репозитория

217 файлов, 40 каталогов. Считаются все отслеживаемые файлы ветки `main`, включая документацию, локальные зависимости, инструменты и CI; корень учтён отдельно. В реестре — прямые и рекурсивные количества. `.git`, приватная конфигурация, вложения, журналы и рабочая БД исключены. Версия программы — 1.4.1; состав hosting ZIP фиксируется собственным манифестом внутри выпуска.

<table width="100%"><thead><tr><th align="left">Каталог</th><th>Файлов прямо</th><th>Подкаталогов прямо</th><th>Файлов рекурсивно</th></tr></thead><tbody><tr><td>/</td><td>41</td><td>13</td><td>217</td></tr><tr><td>.github/</td><td>0</td><td>1</td><td>4</td></tr><tr><td>.github/workflows/</td><td>4</td><td>0</td><td>4</td></tr><tr><td>admin/</td><td>24</td><td>1</td><td>26</td></tr><tr><td>admin/includes/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>api/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>assets/</td><td>6</td><td>4</td><td>57</td></tr><tr><td>assets/css/</td><td>3</td><td>0</td><td>3</td></tr><tr><td>assets/images/</td><td>13</td><td>0</td><td>13</td></tr><tr><td>assets/js/</td><td>3</td><td>0</td><td>3</td></tr><tr><td>assets/vendor/</td><td>1</td><td>6</td><td>32</td></tr><tr><td>assets/vendor/bootstrap/</td><td>1</td><td>1</td><td>10</td></tr><tr><td>assets/vendor/bootstrap/dist/</td><td>0</td><td>2</td><td>9</td></tr><tr><td>assets/vendor/bootstrap/dist/css/</td><td>8</td><td>0</td><td>8</td></tr><tr><td>assets/vendor/bootstrap/dist/js/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/calendar-core/</td><td>1</td><td>1</td><td>2</td></tr><tr><td>assets/vendor/calendar-core/locales/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/chartjs/</td><td>1</td><td>1</td><td>2</td></tr><tr><td>assets/vendor/chartjs/dist/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/fontawesome/</td><td>1</td><td>2</td><td>10</td></tr><tr><td>assets/vendor/fontawesome/css/</td><td>1</td><td>0</td><td>1</td></tr><tr><td>assets/vendor/fontawesome/webfonts/</td><td>8</td><td>0</td><td>8</td></tr><tr><td>assets/vendor/fullcalendar/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>assets/vendor/quill/</td><td>1</td><td>1</td><td>5</td></tr><tr><td>assets/vendor/quill/dist/</td><td>4</td><td>0</td><td>4</td></tr><tr><td>config/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>database/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>docs/</td><td>11</td><td>4</td><td>51</td></tr><tr><td>docs/assets/</td><td>0</td><td>1</td><td>9</td></tr><tr><td>docs/assets/wdsr/</td><td>9</td><td>0</td><td>9</td></tr><tr><td>docs/diagrams/</td><td>5</td><td>1</td><td>10</td></tr><tr><td>docs/diagrams/mobile/</td><td>5</td><td>0</td><td>5</td></tr><tr><td>docs/screenshots/</td><td>13</td><td>0</td><td>13</td></tr><tr><td>docs/technology-logos/</td><td>8</td><td>0</td><td>8</td></tr><tr><td>includes/</td><td>15</td><td>0</td><td>15</td></tr><tr><td>resources/</td><td>2</td><td>0</td><td>2</td></tr><tr><td>templates/</td><td>0</td><td>1</td><td>4</td></tr><tr><td>templates/default/</td><td>4</td><td>0</td><td>4</td></tr><tr><td>tests/</td><td>5</td><td>0</td><td>5</td></tr><tr><td>tools/</td><td>5</td><td>0</td><td>5</td></tr><tr><td>var/</td><td>1</td><td>0</td><td>1</td></tr></tbody></table>

<details><summary>/ · 41 файлов</summary>


</details>
<details><summary>.github/ · 0 файлов</summary>


</details>
<details><summary>.github/workflows/ · 4 файлов</summary>

- `.github/workflows/functional.yml`
- `.github/workflows/publication.yml`
- `.github/workflows/quality.yml`
- `.github/workflows/repository-style.yml`

</details>
<details><summary>admin/ · 24 файлов</summary>

- `admin/.htaccess`
- `admin/articles.php`
- `admin/create_object.php`
- `admin/crm.php`
- `admin/edit_object.php`
- `admin/exchange.php`
- `admin/fix_permissions.php`
- `admin/import.php`
- `admin/index.php`
- `admin/login.php`
- `admin/logout.php`
- `admin/messages.php`
- `admin/news.php`
- `admin/objects.php`
- `admin/pages.php`
- `admin/requests.php`
- `admin/reviews.php`
- `admin/security.php`
- `admin/seo.php`
- `admin/settings.php`
- `admin/social.php`
- `admin/statistics.php`
- `admin/upload_image.php`
- `admin/users.php`

</details>
<details><summary>admin/includes/ · 2 файлов</summary>

- `admin/includes/pagination.php`
- `admin/includes/sidebar.php`

</details>
<details><summary>api/ · 2 файлов</summary>

- `api/autocomplete_location.php`
- `api/cities-autocomplete.php`

</details>
<details><summary>assets/ · 6 файлов</summary>

- `assets/attribution.css`
- `assets/entry.css`
- `assets/help.css`
- `assets/help.js`
- `assets/installer.css`
- `assets/installer.js`

</details>
<details><summary>assets/css/ · 3 файлов</summary>

- `assets/css/admin.css`
- `assets/css/polish.css`
- `assets/css/style.css`

</details>
<details><summary>assets/images/ · 13 файлов</summary>

- `assets/images/about-building-2.jpg`
- `assets/images/about-building-3.jpg`
- `assets/images/about-building-4.jpg`
- `assets/images/about-building.jpg`
- `assets/images/about-building.svg`
- `assets/images/avatar-female.svg`
- `assets/images/avatar-male.svg`
- `assets/images/favicon.ico`
- `assets/images/favicon.png`
- `assets/images/hero-bg.jpg`
- `assets/images/logo-geo.svg`
- `assets/images/logo-new.png`
- `assets/images/og-image.png`

</details>
<details><summary>assets/js/ · 3 файлов</summary>

- `assets/js/admin.js`
- `assets/js/main.js`
- `assets/js/polish.js`

</details>
<details><summary>assets/vendor/ · 1 файлов</summary>

- `assets/vendor/manifest.json`

</details>
<details><summary>assets/vendor/bootstrap/ · 1 файлов</summary>

- `assets/vendor/bootstrap/LICENSE`

</details>
<details><summary>assets/vendor/bootstrap/dist/ · 0 файлов</summary>


</details>
<details><summary>assets/vendor/bootstrap/dist/css/ · 8 файлов</summary>

- `assets/vendor/bootstrap/dist/css/bootstrap-grid.min.css`
- `assets/vendor/bootstrap/dist/css/bootstrap-grid.rtl.min.css`
- `assets/vendor/bootstrap/dist/css/bootstrap-reboot.min.css`
- `assets/vendor/bootstrap/dist/css/bootstrap-reboot.rtl.min.css`
- `assets/vendor/bootstrap/dist/css/bootstrap-utilities.min.css`
- `assets/vendor/bootstrap/dist/css/bootstrap-utilities.rtl.min.css`
- `assets/vendor/bootstrap/dist/css/bootstrap.min.css`
- `assets/vendor/bootstrap/dist/css/bootstrap.rtl.min.css`

</details>
<details><summary>assets/vendor/bootstrap/dist/js/ · 1 файлов</summary>

- `assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js`

</details>
<details><summary>assets/vendor/calendar-core/ · 1 файлов</summary>

- `assets/vendor/calendar-core/LICENSE.md`

</details>
<details><summary>assets/vendor/calendar-core/locales/ · 1 файлов</summary>

- `assets/vendor/calendar-core/locales/ru.global.min.js`

</details>
<details><summary>assets/vendor/chartjs/ · 1 файлов</summary>

- `assets/vendor/chartjs/LICENSE.md`

</details>
<details><summary>assets/vendor/chartjs/dist/ · 1 файлов</summary>

- `assets/vendor/chartjs/dist/chart.umd.js`

</details>
<details><summary>assets/vendor/fontawesome/ · 1 файлов</summary>

- `assets/vendor/fontawesome/LICENSE.txt`

</details>
<details><summary>assets/vendor/fontawesome/css/ · 1 файлов</summary>

- `assets/vendor/fontawesome/css/all.min.css`

</details>
<details><summary>assets/vendor/fontawesome/webfonts/ · 8 файлов</summary>

- `assets/vendor/fontawesome/webfonts/fa-brands-400.ttf`
- `assets/vendor/fontawesome/webfonts/fa-brands-400.woff2`
- `assets/vendor/fontawesome/webfonts/fa-regular-400.ttf`
- `assets/vendor/fontawesome/webfonts/fa-regular-400.woff2`
- `assets/vendor/fontawesome/webfonts/fa-solid-900.ttf`
- `assets/vendor/fontawesome/webfonts/fa-solid-900.woff2`
- `assets/vendor/fontawesome/webfonts/fa-v4compatibility.ttf`
- `assets/vendor/fontawesome/webfonts/fa-v4compatibility.woff2`

</details>
<details><summary>assets/vendor/fullcalendar/ · 2 файлов</summary>

- `assets/vendor/fullcalendar/index.global.min.js`
- `assets/vendor/fullcalendar/LICENSE.md`

</details>
<details><summary>assets/vendor/quill/ · 1 файлов</summary>

- `assets/vendor/quill/LICENSE`

</details>
<details><summary>assets/vendor/quill/dist/ · 4 файлов</summary>

- `assets/vendor/quill/dist/quill.core.js.LICENSE.txt`
- `assets/vendor/quill/dist/quill.js`
- `assets/vendor/quill/dist/quill.js.LICENSE.txt`
- `assets/vendor/quill/dist/quill.snow.css`

</details>
<details><summary>config/ · 2 файлов</summary>

- `config/.htaccess`
- `config/config.php`

</details>
<details><summary>database/ · 2 файлов</summary>

- `database/.htaccess`
- `database/schema.sql`

</details>
<details><summary>docs/ · 11 файлов</summary>

- `docs/DATABASE.md`
- `docs/DEPENDENCIES.md`
- `docs/DEVELOPMENT.md`
- `docs/INDEX.md`
- `docs/INSTALL.md`
- `docs/nginx.conf.example`
- `docs/OPERATIONS.md`
- `docs/ROUTES.md`
- `docs/SCREENS.md`
- `docs/STRUCTURE.md`
- `docs/TESTING.md`

</details>
<details><summary>docs/assets/ · 0 файлов</summary>


</details>
<details><summary>docs/assets/wdsr/ · 9 файлов</summary>

- `docs/assets/wdsr/dzen.svg`
- `docs/assets/wdsr/LICENSE-CC0.txt`
- `docs/assets/wdsr/max.svg`
- `docs/assets/wdsr/rutube.svg`
- `docs/assets/wdsr/SOURCES.json`
- `docs/assets/wdsr/telegram.svg`
- `docs/assets/wdsr/vk.svg`
- `docs/assets/wdsr/x.svg`
- `docs/assets/wdsr/youtube.svg`

</details>
<details><summary>docs/diagrams/ · 5 файлов</summary>

- `docs/diagrams/er.svg`
- `docs/diagrams/platform.svg`
- `docs/diagrams/server.svg`
- `docs/diagrams/structure.svg`
- `docs/diagrams/technologies.svg`

</details>
<details><summary>docs/diagrams/mobile/ · 5 файлов</summary>

- `docs/diagrams/mobile/er.svg`
- `docs/diagrams/mobile/platform.svg`
- `docs/diagrams/mobile/server.svg`
- `docs/diagrams/mobile/structure.svg`
- `docs/diagrams/mobile/technologies.svg`

</details>
<details><summary>docs/screenshots/ · 13 файлов</summary>

- `docs/screenshots/articles.jpg`
- `docs/screenshots/catalog.jpg`
- `docs/screenshots/crm.jpg`
- `docs/screenshots/dashboard.jpg`
- `docs/screenshots/entry.jpg`
- `docs/screenshots/home.jpg`
- `docs/screenshots/installer.jpg`
- `docs/screenshots/manifest.json`
- `docs/screenshots/mobile-crm.jpg`
- `docs/screenshots/mobile-home.jpg`
- `docs/screenshots/object.jpg`
- `docs/screenshots/requests.jpg`
- `docs/screenshots/settings.jpg`

</details>
<details><summary>docs/technology-logos/ · 8 файлов</summary>

- `docs/technology-logos/css3.svg`
- `docs/technology-logos/html5.svg`
- `docs/technology-logos/javascript.svg`
- `docs/technology-logos/linux.svg`
- `docs/technology-logos/mysql.svg`
- `docs/technology-logos/nginx.svg`
- `docs/technology-logos/php.svg`
- `docs/technology-logos/SOURCES.md`

</details>
<details><summary>includes/ · 15 файлов</summary>

- `includes/.htaccess`
- `includes/analytics.php`
- `includes/auth.php`
- `includes/bootstrap.php`
- `includes/db.php`
- `includes/demo_seed.php`
- `includes/error_handler.php`
- `includes/functions.php`
- `includes/install_storage.php`
- `includes/installer.php`
- `includes/installer_view.php`
- `includes/lot_exchange.php`
- `includes/reviews_helper.php`
- `includes/security.php`
- `includes/validation.php`

</details>
<details><summary>resources/ · 2 файлов</summary>

- `resources/.htaccess`
- `resources/index.php`

</details>
<details><summary>templates/ · 0 файлов</summary>


</details>
<details><summary>templates/default/ · 4 файлов</summary>

- `templates/default/faq_section.php`
- `templates/default/footer.php`
- `templates/default/header.php`
- `templates/default/reviews_section.php`

</details>
<details><summary>tests/ · 5 файлов</summary>

- `tests/documentation.py`
- `tests/exchange.php`
- `tests/functional.py`
- `tests/http_support.py`
- `tests/setup.php`

</details>
<details><summary>tools/ · 5 файлов</summary>


</details>
<details><summary>var/ · 1 файлов</summary>

- `var/.htaccess`

</details>

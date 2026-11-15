<p align="center"><img src="assets/images/logo-new.png" width="112" alt="Логотип ТоргиЗемлей"></p>

<h1 align="center">ТоргиЗемлей</h1>

<p align="center"><strong>Участки · Извещения · Публикации · Обращения · Задачи</strong></p>

<p align="center"><strong>Версия 1.4.0</strong> · Веб-система для каталога земельных участков и работы команды</p>

<p align="center"><a href="https://torgizemley.wdsr.ru/"><strong>🚀 Открыть демонстрацию</strong></a> · <a href="https://github.com/pynikov/torgizemley-prod/releases/tag/v1.4.0"><strong>📦 Скачать установщик</strong></a> · <a href="https://torgizemley.wdsr.ru/help.html"><strong>📖 Руководство</strong></a></p>

<a id="sections"></a>

### Разделы

<table align="center" width="100%">
<tr><td align="center" width="250"><a href="#overview">📌<br><strong>Обзор</strong></a></td><td align="center" width="250"><a href="#demo">🔑<br><strong>Демонстрация</strong></a></td><td align="center" width="250"><a href="#installation">🛠️<br><strong>Установка</strong></a></td><td align="center" width="250"><a href="#screens">💻<br><strong>Основные экраны</strong></a></td></tr>
<tr><td align="center" width="250"><a href="#architecture">🧭<br><strong>Архитектура</strong></a></td><td align="center" width="250"><a href="#structure">📂<br><strong>Структура</strong></a></td><td align="center" width="250"><a href="#public">🌐<br><strong>Публичная часть</strong></a></td><td align="center" width="250"><a href="#workspaces">👥<br><strong>Кабинеты</strong></a></td></tr>
<tr><td align="center" width="250"><a href="#administration">🔐<br><strong>Администрирование</strong></a></td><td align="center" width="250"><a href="#backend">🔧<br><strong>Серверная часть</strong></a></td><td align="center" width="250"><a href="#technologies">🧰<br><strong>Технологии</strong></a></td><td align="center" width="250"><a href="#database">💾<br><strong>База данных</strong></a></td></tr>
<tr><td align="center" width="250"><a href="#history">🕘<br><strong>История</strong></a></td><td align="center" width="250"><a href="docs/INDEX.md">📚<br><strong>Документация</strong></a></td><td align="center" width="250"><a href="https://github.com/pynikov/torgizemley-prod/releases/tag/v1.4.0">📦<br><strong>Скачать версию</strong></a></td><td align="center" width="250"><a href="https://torgizemley.wdsr.ru/">🚀<br><strong>Открыть демо</strong></a></td></tr>
</table>

---

<a id="overview"></a>

## 📌 Описание приложения

Система объединяет каталог, условия извещений, контент сайта, обращения посетителей, модерацию отзывов и CRM-задачи. Роль администратора имеет полный доступ; сотруднику доступны рабочие материалы и задачи с учётом авторства, назначения и приватности. Регистрация посетителей, платёжная система и автоматическая подача заявок на торговые площадки не предусмотрены.


<details><summary><strong>👥 Роли и доступ · 2 роли</strong></summary>

<table width="100%"><thead><tr><th width="250" align="left">Роль</th><th align="left">Рабочее пространство</th></tr></thead><tbody>
<tr><td>Администратор</td><td>Каталог, контент, обращения, все задачи, пользователи, настройки, безопасность и обмен JSON.</td></tr>
<tr><td>Сотрудник</td><td>Рабочие карточки, материалы, обращения и разрешённые задачи; без управления аккаунтами, импортом и настройками.</td></tr>
</tbody></table>

Одна установка использует общую базу команды. Изоляция независимых компаний не реализована. Приватная задача доступна автору и администратору; назначение сотруднику не отменяет признак приватности.

</details>

На публичном сайте действует демонстрация для просмотра. Изменения, отправка форм и загрузка файлов отключены. Установленный на собственный хостинг дистрибутив поддерживает рабочие действия и собственные данные владельца.

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="demo"></a>

## 🔑 Демонстрация и доступ

[Обзор системы](https://torgizemley.wdsr.ru/admin/login.php) открывает кабинет администратора без ввода рабочего пароля. Можно изучить каталог, карточки, публикации, обращения, календарь задач и настройки. Сохранение, удаление, импорт, отправка форм и загрузка файлов заблокированы сервером. Публичная база содержит только учебные записи.

В собственной установке администратор создаётся мастером с выбранными владельцем логином и паролем. Публичный вход без пароля в неё не переносится. Учебный пример собственной установки поддерживает изменения.

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="installation"></a>

## 🛠️ Установка

1. Скачайте `torgizemley-1.4.0-hosting.zip` из [выпуска 1.4.0](https://github.com/pynikov/torgizemley-prod/releases/tag/v1.4.0) и сверьте SHA-256 из `SHA256SUMS.txt`.
2. Подготовьте HTTPS, PHP 8.3+ с расширениями из [инструкции](docs/INSTALL.md), пустую MySQL 8.0.16+ или MariaDB 10.6+ и приватное хранилище.
3. Распакуйте hosting ZIP в корень сайта; примените [пример Nginx](docs/nginx.conf.example) либо поставляемые правила Apache.
4. Откройте `/install.php`, создайте администратора и выберите чистую систему или учебный пример.
5. Войдите через `/admin/login.php`, проверьте доступ и настройте резервирование.

`hosting.zip` предназначен для хостинга. `source.zip` содержит исходную поставку в отдельной папке. Оба архива выпуска относятся к программе 1.4.0; оформление документации ветки `main` может развиваться отдельно. Чистая SQL-схема — [database/schema.sql](database/schema.sql); пользовательские дампы и вложения в поставку не входят.

Мастер не обновляет существующую рабочую базу. [Порядок переноса архивной версии](docs/INSTALL.md#обновление-архивной-версии) и [резервирование](docs/OPERATIONS.md#резервирование-и-восстановление) описаны отдельно. Условия использования — [LICENSE](LICENSE), правообладатель — [NOTICE](NOTICE).

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="screens"></a>

## 💻 Основные экраны

<details><summary>🖼️ Публичная главная</summary>

[![ТоргиЗемлей — Публичная главная](docs/screenshots/home.jpg)](docs/screenshots/home.jpg)

</details>

<details><summary>🖼️ Каталог</summary>

[![ТоргиЗемлей — Каталог](docs/screenshots/catalog.jpg)](docs/screenshots/catalog.jpg)

</details>

<details><summary>🖼️ Карточка участка</summary>

[![ТоргиЗемлей — Карточка участка](docs/screenshots/object.jpg)](docs/screenshots/object.jpg)

</details>

<details><summary>🖼️ Вход и обзор</summary>

[![ТоргиЗемлей — Вход и обзор](docs/screenshots/entry.jpg)](docs/screenshots/entry.jpg)

</details>

<details><summary>🖼️ Панель администратора</summary>

[![ТоргиЗемлей — Панель администратора](docs/screenshots/dashboard.jpg)](docs/screenshots/dashboard.jpg)

</details>

<details><summary>🖼️ Календарь задач</summary>

[![ТоргиЗемлей — Календарь задач](docs/screenshots/crm.jpg)](docs/screenshots/crm.jpg)

</details>

[Все экраны и состояния](docs/SCREENS.md) · [Карта маршрутов и действий](docs/ROUTES.md)

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="architecture"></a>

## 🧭 Архитектура

<p align="center"><a href="docs/diagrams/platform.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/platform.svg"><img src="docs/diagrams/platform.svg" width="1000" alt="Платформа ТоргиЗемлей"></picture></a></p>

<p align="center"><a href="docs/diagrams/server.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/server.svg"><img src="docs/diagrams/server.svg" width="1000" alt="Серверная часть"></picture></a></p>


<table width="100%"><thead><tr><th width="250" align="left">Компонент</th><th align="left">Поток и назначение</th></tr></thead><tbody>
<tr><td>Посетитель</td><td>HTTPS → публичный каталог, публикации и формы.</td></tr>
<tr><td>Команда</td><td>HTTPS → административный раздел; сервер проверяет роль и доступ к задаче.</td></tr>
<tr><td>Nginx / Apache</td><td>Выдаёт статику, закрывает служебные пути и передаёт PHP-запросы интерпретатору. На демонстрационном сервере используется Nginx → PHP-FPM.</td></tr>
<tr><td>PHP / PDO</td><td>Проверяет сессии и ввод, обрабатывает формы, читает и изменяет MySQL в транзакциях.</td></tr>
<tr><td>Приватное хранилище</td><td>Настройки, изображения и журналы; публичная выдача изображений проходит через PHP.</td></tr>
<tr><td>Фоновые задачи</td><td>Обязательных cron и systemd-таймеров нет. Карта сайта и показатели строятся при запросе.</td></tr>
</tbody></table>

Обработка форм, доступ и работа с базой выполняются PHP. Браузер отвечает за редактор, календарь, диалоги и адаптивное меню. Обязательных фоновых процессов нет. Файлы конфигурации и пользовательские изображения хранятся приватно.

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="structure"></a>

## 📂 Структура проекта

<p align="center"><a href="docs/diagrams/structure.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/structure.svg"><img src="docs/diagrams/structure.svg" width="1000" alt="Структура поставки"></picture></a></p>

**197 файлов и 38 каталогов**. Полный реестр файлов и каталогов: [STRUCTURE.md](docs/STRUCTURE.md). Подсчёт относится к отслеживаемому дереву текущей ветки `main`; рабочие данные, журналы, конфигурация и файлы владельца в неё не включены.

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="public"></a>

## 🌐 Публичная часть

Главная, каталог и поиск, карточка и печать участка, статьи, новости, отзывы, информационные страницы и обратная связь. Формы проходят серверную проверку; обращения сохраняются в административном разделе. Электронная почта автоматически не отправляется.

<details><summary>🌐 Публичные страницы и обработчики · 26</summary>

<table width="100%"><thead><tr><th align="left" width="300">Файл</th><th align="left" width="200">Раздел</th><th align="left" width="500">Назначение</th></tr></thead><tbody><tr><td>index.php</td><td>Главная</td><td>Обзор проекта, поиск, услуги, вопросы и отзывы</td></tr><tr><td>catalog.php</td><td>Каталог</td><td>Поиск, фильтры и страницы результатов</td></tr><tr><td>search.php</td><td>Результаты поиска</td><td>Номер извещения, предмет, стоимость, местоположение</td></tr><tr><td>object.php</td><td>Карточка участка</td><td>Условия, сведения извещения, сроки и заявка</td></tr><tr><td>lot.php</td><td>Совместимый адрес лота</td><td>Открывает ту же карточку по id или slug</td></tr><tr><td>print.php</td><td>Печать</td><td>Печатное представление карточки</td></tr><tr><td>articles.php</td><td>Статьи</td><td>Список опубликованных материалов</td></tr><tr><td>article.php</td><td>Статья</td><td>Материал и похожие публикации</td></tr><tr><td>news.php</td><td>Новости</td><td>Опубликованные новости</td></tr><tr><td>reviews.php</td><td>Отзывы</td><td>Отзывы, оценка, форма добавления</td></tr><tr><td>contacts.php</td><td>Обратная связь</td><td>Локальное сохранение обращения</td></tr><tr><td>page.php</td><td>Информационная страница</td><td>Опубликованная страница по slug</td></tr><tr><td>get_captcha.php</td><td>Контрольный вопрос</td><td>Вопрос для публичной формы в текущей сессии</td></tr><tr><td>submit_request.php</td><td>Заявка на объект</td><td>Проверка формы и сохранение обращения</td></tr><tr><td>add_review_handler.php</td><td>Отправка отзыва</td><td>Проверка формы и передача на модерацию</td></tr><tr><td>sitemap.php</td><td>Карта сайта</td><td>XML опубликованных материалов</td></tr><tr><td>sitemap-generate.php</td><td>Совместимый адрес sitemap</td><td>Та же динамическая карта сайта</td></tr><tr><td>logo.php</td><td>Логотип</td><td>Безопасная выдача изображения</td></tr><tr><td>favicon.php</td><td>Значок сайта</td><td>Безопасная выдача PNG</td></tr><tr><td>media.php</td><td>Изображения публикаций</td><td>Выдача PNG по случайному идентификатору</td></tr><tr><td>install.php</td><td>Установка</td><td>Мастер новой установки; после настройки закрыт</td></tr><tr><td>download.php</td><td>Дистрибутив</td><td>Загрузка подготовленного архива при наличии на сервере</td></tr><tr><td>robots.php</td><td>Правила индексирования</td><td>Формирует robots.txt с адресом карты сайта</td></tr><tr><td>api/cities-autocomplete.php</td><td>Города</td><td>Поиск городов в существующих лотах</td></tr><tr><td>api/autocomplete_location.php</td><td>Адреса</td><td>Поиск адресов участков</td></tr><tr><td>help.html</td><td>Руководство</td><td>Действия пользователя, доступ и установка</td></tr></tbody></table>
</details>

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="workspaces"></a>

## 👥 Рабочие разделы

Сотрудник ведёт карточки участков, публикации, обращения и разрешённые задачи. Календарь и список задач поддерживают назначение, срок, приоритет, статус оплаты и приватность. Приватная задача доступна автору и администратору; назначенный сотрудник видит неприватные задачи.

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="administration"></a>

## 🔐 Администрирование

<details><summary>⚙️ Разделы, формы и действия · 22</summary>

<table width="100%"><thead><tr><th align="left" width="300">Файл</th><th align="left" width="200">Раздел</th><th align="left" width="500">Назначение</th></tr></thead><tbody><tr><td>admin/index.php</td><td>Панель управления</td><td>Показатели и последние обращения</td></tr><tr><td>admin/objects.php</td><td>Объекты</td><td>Поиск, фильтры, редактирование, удаление</td></tr><tr><td>admin/create_object.php</td><td>Новый объект</td><td>Создание извещения и лота в транзакции</td></tr><tr><td>admin/edit_object.php</td><td>Редактирование</td><td>Поля лота, суммы и сроки</td></tr><tr><td>admin/crm.php</td><td>Задачи CRM</td><td>Календарь, списки, статусы, приватность, назначение</td></tr><tr><td>admin/articles.php</td><td>Статьи</td><td>Создание, визуальный редактор, публикация, SEO</td></tr><tr><td>admin/pages.php</td><td>Страницы</td><td>Создание, редактирование, публикация, SEO</td></tr><tr><td>admin/news.php</td><td>Новости</td><td>Создание, изменение и публикация</td></tr><tr><td>admin/reviews.php</td><td>Отзывы</td><td>Модерация, оценка, ответ, редактирование</td></tr><tr><td>admin/requests.php</td><td>Заявки</td><td>Просмотр, статус, заметки, архив</td></tr><tr><td>admin/messages.php</td><td>Сообщения</td><td>Просмотр, статус, обратный звонок, заметки</td></tr><tr><td>admin/statistics.php</td><td>Статистика</td><td>Периоды, устройства, браузеры, посещения</td></tr><tr><td>admin/seo.php</td><td>SEO</td><td>Мета-теги, ЧПУ, карта сайта, значок, идентификаторы аналитики</td></tr><tr><td>admin/social.php</td><td>Ссылки проекта</td><td>Собственные HTTPS-ссылки; в демопримере не заданы</td></tr><tr><td>admin/settings.php</td><td>Настройки</td><td>Описание сайта, контакты и логотип</td></tr><tr><td>admin/users.php</td><td>Сотрудники</td><td>Создание, роль, статус, смена пароля</td></tr><tr><td>admin/security.php</td><td>Безопасность</td><td>Журналы, снимок файлов и проверка прав</td></tr><tr><td>admin/import.php</td><td>Импорт и экспорт</td><td>Переход к обработчику обмена JSON</td></tr><tr><td>admin/exchange.php</td><td>Обмен JSON</td><td>Атомарная загрузка и экспорт каталога</td></tr><tr><td>admin/upload_image.php</td><td>Изображение редактора</td><td>Проверка, перекодирование и приватное сохранение</td></tr><tr><td>admin/login.php</td><td>Вход</td><td>Авторизация или обзор демоверсии</td></tr><tr><td>admin/logout.php</td><td>Выход</td><td>Подтверждение POST; в демоверсии возврат на главную</td></tr></tbody></table>
</details>

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="backend"></a>

## 🔧 Сервер и сопровождение

[Установка](docs/INSTALL.md) · [Рабочие данные и резервирование](docs/OPERATIONS.md) · [Безопасность](SECURITY.md) · [Nginx](docs/nginx.conf.example)

Браузерный мастер проверяет окружение, пустую базу, права хранилища и данные администратора. При повторном запуске установленная система не переустанавливается. Обмен каталогом использует JSON без выполнения произвольного SQL и распаковки архивов.

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="technologies"></a>

## 🧰 Технологии

<p align="center"><a href="docs/diagrams/technologies.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/technologies.svg"><img src="docs/diagrams/technologies.svg" width="1000" alt="Основные технологии ТоргиЗемлей"></picture></a></p>


[Версии и назначение всех компонентов](docs/DEPENDENCIES.md). PHP 8.3+, MySQL 8.0.16+ или MariaDB 10.6+. Библиотеки браузера поставляются локально; сборка Node.js на хостинге не требуется.

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="database"></a>

## 💾 База данных

<p align="center"><a href="docs/diagrams/er.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/er.svg"><img src="docs/diagrams/er.svg" width="1000" alt="Основные связи 20 таблиц"></picture></a></p>

[Полный каталог 20 таблиц и всех столбцов](docs/DATABASE.md) · [Схема новой установки](database/schema.sql)

<p align="right"><a href="#sections">↑ К разделам</a></p>

<a id="history"></a>

## 🕘 История изменений

<details><summary>🕘 1.4.0 · 15.11.2026</summary>

- Настроены безопасные сессии, обновление идентификатора при входе, контроль активности и полномочий пользователя.
- Добавлены общая CSRF-проверка форм и серверное ограничение попыток входа.
- Закрыт доступ сотрудника к административным настройкам, импорту и учётным записям; исправлены права на приватные задачи CRM.
- Исправлены создание и редактирование лотов: транзакции, уникальные адреса карточек, денежные значения и порядок дат.
- Исправлена очистка дат извещения и дата завершения задачи.
- Исправлено создание статьи без обязательной даты публикации; проверяются адреса страниц, статусы, оценки и размеры полей.
- Удалён вывод хешей паролей из карточек пользователей, исключено сохранение введённых паролей в журнале.
- Импорт архивов и произвольного SQL через shell заменён атомарным обменом карточками JSON. При ошибке весь импорт отменяется.
- Изображения публикаций, логотип и значок сайта проверяются и перекодируются; загруженные данные хранятся вне публичной папки.
- Добавлена очистка HTML при сохранении и чтении, защищён вывод данных в модальных окнах и скриптах.
- Закрыты служебные загрузчики и публичный сканер исходников.
- Исправлены sitemap, статусы поиска, случайные показатели посещаемости и счётчики каталога.
- Отключена внешняя геолокация посетителей, удалён сторонний виджет публикации в социальных сетях.
- Библиотеки поставляются локально с закреплёнными версиями и лицензиями.
- Приведены к единым размерам кнопки, поля, флажки, навигация, карточки, таблицы и состояния фокуса.
- Исправлена адаптивность исходной публичной главной, поиска, меню и административной части.
- Страница входа и мастер установки используют исходные шаблоны TenderCRM, адаптированные под разделы ТоргиЗемлей.
- Добавлены чистая установка и учебный пример: 20 таблиц, 60 лотов, публикации, обращения, отзывы и задачи.
- Подготовлен публичный режим чтения: запрет изменений в приложении, ограничение методов веб-сервером и отдельный пользователь БД только с SELECT.
- Добавлены руководство, реестры экранов и маршрутов, схемы, каталог БД и инструкции сопровождения.

</details>

[Полная история версий 1.0–1.4.0](CHANGELOG.md). Условия использования: [LICENSE](LICENSE), сведения о правообладателе: [NOTICE](NOTICE).

[Техническая история коммитов](https://github.com/pynikov/torgizemley-prod/commits/main) · [Выпуск 1.4.0](https://github.com/pynikov/torgizemley-prod/releases/tag/v1.4.0)

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<p align="center"><strong><a href="https://wdsr.ru/">Создание сайтов WDSR.RU</a></strong><br>
© 2026 Общество с ограниченной ответственностью «Веб Девелопмент Систем Рус»<br>
<strong>ИНН</strong> 5043091883 · <strong>КПП</strong> 504301001 · <strong>ОГРН</strong> 1255000092995</p>

<p align="center">Разработчик: <strong>Пыников Дмитрий Дмитриевич</strong> · @pynikovdd<br><a href="NOTICE">Сведения о правообладателе</a> · <a href="LICENSE">Условия использования</a></p>

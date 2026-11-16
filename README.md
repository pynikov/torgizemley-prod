<p align="center"><img src="assets/images/logo-new.png" width="112" alt="Логотип ТоргиЗемлей"></p>

<h1 align="center">ТоргиЗемлей</h1>

<p align="center">Посетители находят земельные участки, а команда ведёт извещения, обращения и задачи.</p>
<p align="center">Веб-система · Версия 1.4.1</p>
<p align="center"><a href="https://github.com/pynikov/torgizemley-prod/releases/tag/v1.4.1"><strong>📦 Скачать</strong></a> · <a href="https://torgizemley.wdsr.ru/"><strong>🔑 Демонстрация</strong></a> · <a href="docs/INSTALL.md"><strong>🛠️ Установка</strong></a> · <a href="docs/INDEX.md"><strong>📚 Документация</strong></a></p>

<a id="sections"></a>

### Разделы

<table align="center" width="100%">
<tr>
<td align="center" width="25%"><a href="#overview"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/01-mobile.svg"><img src="docs/assets/menu/01.svg" width="160" alt="📌 Обзор"></picture></a></td>
<td align="center" width="25%"><a href="#demo"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/02-mobile.svg"><img src="docs/assets/menu/02.svg" width="160" alt="🔑 Демо"></picture></a></td>
<td align="center" width="25%"><a href="#install"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/03-mobile.svg"><img src="docs/assets/menu/03.svg" width="160" alt="🛠️ Установка"></picture></a></td>
<td align="center" width="25%"><a href="#screens"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/04-mobile.svg"><img src="docs/assets/menu/04.svg" width="160" alt="💻 Экраны"></picture></a></td>
</tr>
<tr>
<td align="center" width="25%"><a href="#architecture"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/05-mobile.svg"><img src="docs/assets/menu/05.svg" width="160" alt="🧭 Архитектура"></picture></a></td>
<td align="center" width="25%"><a href="#structure"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/06-mobile.svg"><img src="docs/assets/menu/06.svg" width="160" alt="📂 Структура"></picture></a></td>
<td align="center" width="25%"><a href="#public"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/07-mobile.svg"><img src="docs/assets/menu/07.svg" width="160" alt="🌐 Публичная часть"></picture></a></td>
<td align="center" width="25%"><a href="#accounts"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/08-mobile.svg"><img src="docs/assets/menu/08.svg" width="160" alt="👥 Кабинеты"></picture></a></td>
</tr>
<tr>
<td align="center" width="25%"><a href="#admin"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/09-mobile.svg"><img src="docs/assets/menu/09.svg" width="160" alt="🔐 Управление"></picture></a></td>
<td align="center" width="25%"><a href="#components"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/10-mobile.svg"><img src="docs/assets/menu/10.svg" width="160" alt="🔧 Компоненты"></picture></a></td>
<td align="center" width="25%"><a href="#stack"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/11-mobile.svg"><img src="docs/assets/menu/11.svg" width="160" alt="🧰 Технологии"></picture></a></td>
<td align="center" width="25%"><a href="#data"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/12-mobile.svg"><img src="docs/assets/menu/12.svg" width="160" alt="💾 Данные"></picture></a></td>
</tr>
<tr>
<td align="center" width="25%"><a href="#history"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/13-mobile.svg"><img src="docs/assets/menu/13.svg" width="160" alt="🕘 История"></picture></a></td>
<td align="center" width="25%"><a href="#docs"><picture><source media="(max-width:600px)" srcset="docs/assets/menu/14-mobile.svg"><img src="docs/assets/menu/14.svg" width="160" alt="📚 Документация"></picture></a></td>
</tr>
</table>

---

<a id="overview"></a>
<a id="-описание-приложения"></a>

## 📌 Обзор

Система объединяет каталог, условия извещений, контент сайта, обращения посетителей, модерацию отзывов и CRM-задачи. Роль администратора имеет полный доступ; сотруднику доступны рабочие материалы и задачи с учётом авторства, назначения и приватности. Регистрация посетителей, платёжная система и автоматическая подача заявок на торговые площадки не предусмотрены.


<details><summary><strong>👥 Роли и доступ · 2 роли</strong></summary>

<table width="100%"><thead><tr><th width="330" align="left">Роль</th><th width="670" align="left">Рабочее про&shy;стран&shy;ство</th></tr></thead><tbody>
<tr><td align="left" valign="top" width="33%">Адми&shy;ни&shy;стра&shy;тор</td><td align="left" valign="top" width="67%">Каталог, контент, обращения, все задачи, поль&shy;зо&shy;ва&shy;тели, настройки, без&shy;опас&shy;ность и обмен JSON.</td></tr>
<tr><td align="left" valign="top" width="33%">Сотрудник</td><td align="left" valign="top" width="67%">Рабочие карточки, материалы, обращения и раз&shy;решён&shy;ные задачи; без управ&shy;ле&shy;ния аккаун&shy;тами, импортом и настройками.</td></tr>
</tbody></table>

Одна установка использует общую базу команды. Изоляция независимых компаний не реализована. Приватная задача доступна автору и администратору; назначение сотруднику не отменяет признак приватности.

</details>

На публичном сайте действует демонстрация для просмотра. Изменения, отправка форм и загрузка файлов отключены. Установленный на собственный хостинг дистрибутив поддерживает рабочие действия и собственные данные владельца.

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="demo"></a>
<a id="-демонстрация-и-доступ"></a>

## 🔑 Демонстрация

[Руководство по работе с системой](https://torgizemley.wdsr.ru/help.html).

[Обзор системы](https://torgizemley.wdsr.ru/admin/login.php) открывает кабинет администратора без ввода рабочего пароля. Можно изучить каталог, карточки, публикации, обращения, календарь задач и настройки. Сохранение, удаление, импорт, отправка форм и загрузка файлов заблокированы сервером. Публичная база содержит только учебные записи.

В собственной установке администратор создаётся мастером с выбранными владельцем логином и паролем. Публичный вход без пароля в неё не переносится. Учебный пример собственной установки поддерживает изменения.

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="install"></a>
<a id="installation"></a>
<a id="-установка"></a>

## 🛠️ Установка

Инструкция описывает первый запуск и обновление сервиса земельных торгов.

1. Скачайте `torgizemley-1.4.1-hosting.zip` из [выпуска 1.4.1](https://github.com/pynikov/torgizemley-prod/releases/tag/v1.4.1) и сверьте SHA-256 из `SHA256SUMS.txt`.
2. Подготовьте HTTPS, PHP 8.3+ с расширениями из [инструкции](docs/INSTALL.md), пустую MySQL 8.0.16+ или MariaDB 10.6+ и приватное хранилище.
3. Распакуйте hosting ZIP в корень сайта; примените [пример Nginx](docs/nginx.conf.example) либо поставляемые правила Apache.
4. Откройте `/install.php`, создайте администратора и выберите чистую систему или учебный пример.
5. Войдите через `/admin/login.php`, проверьте доступ и настройте резервирование.

`hosting.zip` предназначен для хостинга. `source.zip` содержит исходную поставку в отдельной папке. Оба архива выпуска относятся к программе 1.4.1. Hosting ZIP содержит исполняемые файлы и инструкции установки; source ZIP — полное дерево исходников с документацией, снимками и проверками. Чистая SQL-схема — [database/schema.sql](database/schema.sql); пользовательские дампы и вложения в поставку не входят.

Мастер не обновляет существующую рабочую базу. [Порядок переноса архивной версии](docs/INSTALL.md#обновление-архивной-версии) и [резервирование](docs/OPERATIONS.md#резервирование-и-восстановление) описаны отдельно. Условия использования — [LICENSE](LICENSE), правообладатель — [NOTICE](NOTICE).

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="screens"></a>
<a id="-основные-экраны"></a>

## 💻 Основные экраны

На снимках показан основной сценарий работы сервиса земельных торгов.

<details><summary>🖼️ Публичная главная</summary>

[![ТоргиЗемлей — Публичная главная](docs/screenshots/home.jpg)](docs/screenshots/home.jpg)

Посетитель переходит с главной к опубликованным участкам.

</details>

<details><summary>🖼️ Каталог</summary>

[![ТоргиЗемлей — Каталог](docs/screenshots/catalog.jpg)](docs/screenshots/catalog.jpg)

Каталог показывает участки, доступные для просмотра.

</details>

<details><summary>🖼️ Карточка участка</summary>

[![ТоргиЗемлей — Карточка участка](docs/screenshots/object.jpg)](docs/screenshots/object.jpg)

Карточка открывает сведения о выбранном участке.

</details>

<details><summary>🖼️ Вход и обзор</summary>

[![ТоргиЗемлей — Вход и обзор](docs/screenshots/entry.jpg)](docs/screenshots/entry.jpg)

Сотрудник переходит к входу в рабочее пространство.

</details>

<details><summary>🖼️ Панель администратора</summary>

[![ТоргиЗемлей — Панель администратора](docs/screenshots/dashboard.jpg)](docs/screenshots/dashboard.jpg)

Администратор открывает инструменты управления системой.

</details>

<details><summary>🖼️ Календарь задач</summary>

[![ТоргиЗемлей — Календарь задач](docs/screenshots/crm.jpg)](docs/screenshots/crm.jpg)

Календарь показывает задачи на выбранные даты.

</details>

[Все экраны и состояния](docs/SCREENS.md) · [Карта маршрутов и действий](docs/ROUTES.md)

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="architecture"></a>
<a id="-архитектура"></a>

## 🧭 Архитектура

Схема показывает, как запрос пользователя проходит между компонентами сервиса земельных торгов.

<p align="center"><a href="docs/diagrams/platform.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/platform.svg"><img src="docs/diagrams/platform.svg" width="1000" alt="Платформа ТоргиЗемлей"></picture></a></p>

<p align="center"><a href="docs/diagrams/server.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/server.svg"><img src="docs/diagrams/server.svg" width="1000" alt="Серверная часть"></picture></a></p>


<table width="100%"><thead><tr><th width="330" align="left">Компонент</th><th width="670" align="left">Поток и назна&shy;че&shy;ние</th></tr></thead><tbody>
<tr><td align="left" valign="top" width="33%">Посе&shy;ти&shy;тель</td><td align="left" valign="top" width="67%">HTTPS → публичный каталог, пуб&shy;ли&shy;ка&shy;ции и формы.</td></tr>
<tr><td align="left" valign="top" width="33%">Команда</td><td align="left" valign="top" width="67%">HTTPS → адми&shy;ни&shy;стра&shy;тив&shy;ный раздел; сервер проверяет роль и доступ к задаче.</td></tr>
<tr><td align="left" valign="top" width="33%">Nginx / Apache</td><td align="left" valign="top" width="67%">Выдаёт статику, закрывает служебные пути и передаёт PHP-запросы интерпретатору. На демон&shy;стра&shy;ци&shy;он&shy;ном сервере исполь&shy;зу&shy;ется Nginx → PHP-FPM.</td></tr>
<tr><td align="left" valign="top" width="33%">PHP / PDO</td><td align="left" valign="top" width="67%">Проверяет сессии и ввод, обра&shy;ба&shy;ты&shy;вает формы, читает и изменяет MySQL в транзакциях.</td></tr>
<tr><td align="left" valign="top" width="33%">Приватное хранилище</td><td align="left" valign="top" width="67%">Настройки, изоб&shy;ра&shy;же&shy;ния и журналы; публичная выдача изоб&shy;ра&shy;же&shy;ний проходит через PHP.</td></tr>
<tr><td align="left" valign="top" width="33%">Фоновые задачи</td><td align="left" valign="top" width="67%">Обя&shy;за&shy;тель&shy;ных cron и systemd-таймеров нет. Карта сайта и пока&shy;за&shy;тели строятся при запросе.</td></tr>
</tbody></table>

Обработка форм, доступ и работа с базой выполняются PHP. Браузер отвечает за редактор, календарь, диалоги и адаптивное меню. Обязательных фоновых процессов нет. Файлы конфигурации и пользовательские изображения хранятся приватно.

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="structure"></a>
<a id="-структура-проекта"></a>

## 📂 Структура проекта

Каталоги и точки входа помогают найти исходники сервиса земельных торгов.

<p align="center"><a href="docs/diagrams/structure.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/structure.svg"><img src="docs/diagrams/structure.svg" width="1000" alt="Структура поставки"></picture></a></p>

**245 файлов и 41 каталог**. Полный реестр файлов и каталогов: [STRUCTURE.md](docs/STRUCTURE.md). Подсчёт относится к отслеживаемому дереву текущей ветки `main`; рабочие данные, журналы, конфигурация и файлы владельца в неё не включены.

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="public"></a>
<a id="-публичная-часть"></a>

## 🌐 Публичная часть

Главная, каталог и поиск, карточка и печать участка, статьи, новости, отзывы, информационные страницы и обратная связь. Формы проходят серверную проверку; обращения сохраняются в административном разделе. Электронная почта автоматически не отправляется.

<details><summary>🌐 Публичные страницы и обработчики · 26</summary>

<table width="100%"><thead><tr><th width="250" align="left">Файл</th><th width="250" align="left">Раздел</th><th width="500" align="left">Назна&shy;че&shy;ние</th></tr></thead><tbody><tr><td align="left" valign="top" width="25%"><code>index.php</code></td><td align="left" valign="top" width="25%">Главная</td><td align="left" valign="top" width="50%">Обзор проекта, поиск, услуги, вопросы и отзывы</td></tr><tr><td align="left" valign="top" width="25%"><code>catalog.php</code></td><td align="left" valign="top" width="25%">Каталог</td><td align="left" valign="top" width="50%">Поиск, фильтры и страницы резуль&shy;та&shy;тов</td></tr><tr><td align="left" valign="top" width="25%"><code>search.php</code></td><td align="left" valign="top" width="25%">Резуль&shy;таты поиска</td><td align="left" valign="top" width="50%">Номер извещения, предмет, стоимость, место&shy;по&shy;ло&shy;же&shy;ние</td></tr><tr><td align="left" valign="top" width="25%"><code>object.php</code></td><td align="left" valign="top" width="25%">Карточка участка</td><td align="left" valign="top" width="50%">Условия, сведения извещения, сроки и заявка</td></tr><tr><td align="left" valign="top" width="25%"><code>lot.php</code></td><td align="left" valign="top" width="25%">Сов&shy;ме&shy;сти&shy;мый адрес лота</td><td align="left" valign="top" width="50%">Открывает ту же карточку по id или slug</td></tr><tr><td align="left" valign="top" width="25%"><code>print.php</code></td><td align="left" valign="top" width="25%">Печать</td><td align="left" valign="top" width="50%">Печатное пред&shy;став&shy;ле&shy;ние карточки</td></tr><tr><td align="left" valign="top" width="25%"><code>articles.php</code></td><td align="left" valign="top" width="25%">Статьи</td><td align="left" valign="top" width="50%">Список опуб&shy;ли&shy;ко&shy;ван&shy;ных мате&shy;ри&shy;а&shy;лов</td></tr><tr><td align="left" valign="top" width="25%"><code>article.php</code></td><td align="left" valign="top" width="25%">Статья</td><td align="left" valign="top" width="50%">Материал и похожие пуб&shy;ли&shy;ка&shy;ции</td></tr><tr><td align="left" valign="top" width="25%"><code>news.php</code></td><td align="left" valign="top" width="25%">Новости</td><td align="left" valign="top" width="50%">Опуб&shy;ли&shy;ко&shy;ван&shy;ные новости</td></tr><tr><td align="left" valign="top" width="25%"><code>reviews.php</code></td><td align="left" valign="top" width="25%">Отзывы</td><td align="left" valign="top" width="50%">Отзывы, оценка, форма добав&shy;ле&shy;ния</td></tr><tr><td align="left" valign="top" width="25%"><code>contacts.php</code></td><td align="left" valign="top" width="25%">Обратная связь</td><td align="left" valign="top" width="50%">Локальное сохра&shy;не&shy;ние обращения</td></tr><tr><td align="left" valign="top" width="25%"><code>page.php</code></td><td align="left" valign="top" width="25%">Инфор&shy;ма&shy;ци&shy;он&shy;ная страница</td><td align="left" valign="top" width="50%">Опуб&shy;ли&shy;ко&shy;ван&shy;ная страница по slug</td></tr><tr><td align="left" valign="top" width="25%"><a href="get_captcha.php" title="get_captcha.php">get captcha</a></td><td align="left" valign="top" width="25%">Кон&shy;троль&shy;ный вопрос</td><td align="left" valign="top" width="50%">Вопрос для публичной формы в текущей сессии</td></tr><tr><td align="left" valign="top" width="25%"><a href="submit_request.php" title="submit_request.php">submit request</a></td><td align="left" valign="top" width="25%">Заявка на объект</td><td align="left" valign="top" width="50%">Проверка формы и сохра&shy;не&shy;ние обращения</td></tr><tr><td align="left" valign="top" width="25%"><a href="add_review_handler.php" title="add_review_handler.php">add review handler</a></td><td align="left" valign="top" width="25%">Отправка отзыва</td><td align="left" valign="top" width="50%">Проверка формы и передача на модерацию</td></tr><tr><td align="left" valign="top" width="25%"><code>sitemap.php</code></td><td align="left" valign="top" width="25%">Карта сайта</td><td align="left" valign="top" width="50%">XML опуб&shy;ли&shy;ко&shy;ван&shy;ных мате&shy;ри&shy;а&shy;лов</td></tr><tr><td align="left" valign="top" width="25%"><a href="sitemap-generate.php" title="sitemap-generate.php">sitemap generate</a></td><td align="left" valign="top" width="25%">Сов&shy;ме&shy;сти&shy;мый адрес sitemap</td><td align="left" valign="top" width="50%">Та же дина&shy;ми&shy;че&shy;ская карта сайта</td></tr><tr><td align="left" valign="top" width="25%"><code>logo.php</code></td><td align="left" valign="top" width="25%">Логотип</td><td align="left" valign="top" width="50%">Без&shy;опас&shy;ная выдача изоб&shy;ра&shy;же&shy;ния</td></tr><tr><td align="left" valign="top" width="25%"><code>favicon.php</code></td><td align="left" valign="top" width="25%">Значок сайта</td><td align="left" valign="top" width="50%">Без&shy;опас&shy;ная выдача PNG</td></tr><tr><td align="left" valign="top" width="25%"><code>media.php</code></td><td align="left" valign="top" width="25%">Изоб&shy;ра&shy;же&shy;ния пуб&shy;ли&shy;ка&shy;ций</td><td align="left" valign="top" width="50%">Выдача PNG по слу&shy;чай&shy;ному иден&shy;ти&shy;фи&shy;ка&shy;тору</td></tr><tr><td align="left" valign="top" width="25%"><code>install.php</code></td><td align="left" valign="top" width="25%">Установка</td><td align="left" valign="top" width="50%">Мастер новой установки; после настройки закрыт</td></tr><tr><td align="left" valign="top" width="25%"><code>download.php</code></td><td align="left" valign="top" width="25%">Дис&shy;три&shy;бу&shy;тив</td><td align="left" valign="top" width="50%">Загрузка под&shy;го&shy;тов&shy;лен&shy;ного архива при наличии на сервере</td></tr><tr><td align="left" valign="top" width="25%"><code>robots.php</code></td><td align="left" valign="top" width="25%">Правила индек&shy;си&shy;ро&shy;ва&shy;ния</td><td align="left" valign="top" width="50%">Формирует robots.txt с адресом карты сайта</td></tr><tr><td align="left" valign="top" width="25%"><a href="api/cities-autocomplete.php" title="api/cities-autocomplete.php">cities autocomplete</a></td><td align="left" valign="top" width="25%">Города</td><td align="left" valign="top" width="50%">Поиск городов в суще&shy;ству&shy;ю&shy;щих лотах</td></tr><tr><td align="left" valign="top" width="25%"><a href="api/autocomplete_location.php" title="api/autocomplete_location.php">autocomplete location</a></td><td align="left" valign="top" width="25%">Адреса</td><td align="left" valign="top" width="50%">Поиск адресов участков</td></tr><tr><td align="left" valign="top" width="25%">help.html</td><td align="left" valign="top" width="25%">Руко&shy;вод&shy;ство</td><td align="left" valign="top" width="50%">Действия поль&shy;зо&shy;ва&shy;теля, доступ и установка</td></tr></tbody></table>
</details>

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="accounts"></a>
<a id="workspaces"></a>
<a id="-рабочие-разделы"></a>

## 👥 Кабинеты пользователей

Сотрудник ведёт карточки участков, публикации, обращения и разрешённые задачи. Календарь и список задач поддерживают назначение, срок, приоритет, статус оплаты и приватность. Приватная задача доступна автору и администратору; назначенный сотрудник видит неприватные задачи.

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="admin"></a>
<a id="administration"></a>
<a id="-администрирование"></a>

## 🔐 Администрирование

Администратор управляет настройками и доступом сервиса земельных торгов.

<details><summary>⚙️ Разделы, формы и действия · 22</summary>

<table width="100%"><thead><tr><th width="250" align="left">Файл</th><th width="250" align="left">Раздел</th><th width="500" align="left">Назна&shy;че&shy;ние</th></tr></thead><tbody><tr><td align="left" valign="top" width="25%"><a href="admin/index.php" title="admin/index.php">index</a></td><td align="left" valign="top" width="25%">Панель управ&shy;ле&shy;ния</td><td align="left" valign="top" width="50%">Пока&shy;за&shy;тели и последние обращения</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/objects.php" title="admin/objects.php">objects</a></td><td align="left" valign="top" width="25%">Объекты</td><td align="left" valign="top" width="50%">Поиск, фильтры, редак&shy;ти&shy;ро&shy;ва&shy;ние, удаление</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/create_object.php" title="admin/create_object.php">create object</a></td><td align="left" valign="top" width="25%">Новый объект</td><td align="left" valign="top" width="50%">Создание извещения и лота в тран&shy;зак&shy;ции</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/edit_object.php" title="admin/edit_object.php">edit object</a></td><td align="left" valign="top" width="25%">Редак&shy;ти&shy;ро&shy;ва&shy;ние</td><td align="left" valign="top" width="50%">Поля лота, суммы и сроки</td></tr><tr><td align="left" valign="top" width="25%"><code>admin/crm.php</code></td><td align="left" valign="top" width="25%">Задачи CRM</td><td align="left" valign="top" width="50%">Календарь, списки, статусы, при&shy;ват&shy;ность, назна&shy;че&shy;ние</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/articles.php" title="admin/articles.php">articles</a></td><td align="left" valign="top" width="25%">Статьи</td><td align="left" valign="top" width="50%">Создание, визу&shy;аль&shy;ный редактор, пуб&shy;ли&shy;ка&shy;ция, SEO</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/pages.php" title="admin/pages.php">pages</a></td><td align="left" valign="top" width="25%">Страницы</td><td align="left" valign="top" width="50%">Создание, редак&shy;ти&shy;ро&shy;ва&shy;ние, пуб&shy;ли&shy;ка&shy;ция, SEO</td></tr><tr><td align="left" valign="top" width="25%"><code>admin/news.php</code></td><td align="left" valign="top" width="25%">Новости</td><td align="left" valign="top" width="50%">Создание, изменение и пуб&shy;ли&shy;ка&shy;ция</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/reviews.php" title="admin/reviews.php">reviews</a></td><td align="left" valign="top" width="25%">Отзывы</td><td align="left" valign="top" width="50%">Модерация, оценка, ответ, редак&shy;ти&shy;ро&shy;ва&shy;ние</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/requests.php" title="admin/requests.php">requests</a></td><td align="left" valign="top" width="25%">Заявки</td><td align="left" valign="top" width="50%">Просмотр, статус, заметки, архив</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/messages.php" title="admin/messages.php">messages</a></td><td align="left" valign="top" width="25%">Сообщения</td><td align="left" valign="top" width="50%">Просмотр, статус, обратный звонок, заметки</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/statistics.php" title="admin/statistics.php">statistics</a></td><td align="left" valign="top" width="25%">Ста&shy;ти&shy;стика</td><td align="left" valign="top" width="50%">Периоды, устрой&shy;ства, браузеры, посещения</td></tr><tr><td align="left" valign="top" width="25%"><code>admin/seo.php</code></td><td align="left" valign="top" width="25%">SEO</td><td align="left" valign="top" width="50%">Мета-теги, ЧПУ, карта сайта, значок, иден&shy;ти&shy;фи&shy;ка&shy;торы аналитики</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/social.php" title="admin/social.php">social</a></td><td align="left" valign="top" width="25%">Ссылки проекта</td><td align="left" valign="top" width="50%">Соб&shy;ствен&shy;ные HTTPS-ссылки; в демо&shy;при&shy;мере не заданы</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/settings.php" title="admin/settings.php">settings</a></td><td align="left" valign="top" width="25%">Настройки</td><td align="left" valign="top" width="50%">Описание сайта, контакты и логотип</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/users.php" title="admin/users.php">users</a></td><td align="left" valign="top" width="25%">Сотруд&shy;ники</td><td align="left" valign="top" width="50%">Создание, роль, статус, смена пароля</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/security.php" title="admin/security.php">security</a></td><td align="left" valign="top" width="25%">Без&shy;опас&shy;ность</td><td align="left" valign="top" width="50%">Журналы, снимок файлов и проверка прав</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/import.php" title="admin/import.php">import</a></td><td align="left" valign="top" width="25%">Импорт и экспорт</td><td align="left" valign="top" width="50%">Переход к обра&shy;бот&shy;чику обмена JSON</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/exchange.php" title="admin/exchange.php">exchange</a></td><td align="left" valign="top" width="25%">Обмен JSON</td><td align="left" valign="top" width="50%">Атомарная загрузка и экспорт каталога</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/upload_image.php" title="admin/upload_image.php">upload image</a></td><td align="left" valign="top" width="25%">Изоб&shy;ра&shy;же&shy;ние редактора</td><td align="left" valign="top" width="50%">Проверка, пере&shy;ко&shy;ди&shy;ро&shy;ва&shy;ние и приватное сохра&shy;не&shy;ние</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/login.php" title="admin/login.php">login</a></td><td align="left" valign="top" width="25%">Вход</td><td align="left" valign="top" width="50%">Авто&shy;ри&shy;за&shy;ция или обзор демо&shy;вер&shy;сии</td></tr><tr><td align="left" valign="top" width="25%"><a href="admin/logout.php" title="admin/logout.php">logout</a></td><td align="left" valign="top" width="25%">Выход</td><td align="left" valign="top" width="50%">Под&shy;твер&shy;жде&shy;ние POST; в демо&shy;вер&shy;сии возврат на главную</td></tr></tbody></table>
</details>

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="components"></a>
<a id="backend"></a>
<a id="-сервер-и-сопровождение"></a>

## 🔧 Компоненты

Серверные компоненты выполняют основные операции сервиса земельных торгов.

[Установка](docs/INSTALL.md) · [Рабочие данные и резервирование](docs/OPERATIONS.md) · [Безопасность](SECURITY.md) · [Nginx](docs/nginx.conf.example)

Браузерный мастер проверяет окружение, пустую базу, права хранилища и данные администратора. При повторном запуске установленная система не переустанавливается. Обмен каталогом использует JSON без выполнения произвольного SQL и распаковки архивов.

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="stack"></a>
<a id="technologies"></a>
<a id="-технологии"></a>

## 🧰 Технологии

PHP формирует каталог и рабочие кабинеты, MySQL хранит участки и извещения, а JavaScript управляет интерактивными формами.

<p align="center"><picture>
  <source media="(max-width:600px)" srcset="docs/assets/technologies-mobile.svg">
  <img src="docs/assets/technologies.svg" width="1028" alt="Технологии проекта">
</picture></p>


<details>
<summary>Технология / Применение</summary>

<table width="100%"><thead><tr><th width="330" align="left">Тех&shy;но&shy;ло&shy;гия</th><th width="670" align="left">При&shy;ме&shy;не&shy;ние</th></tr></thead><tbody>
<tr><td align="left" valign="top" width="33%">PHP</td><td align="left" valign="top" width="67%">Формирует страницы и обра&shy;ба&shy;ты&shy;вает запросы на сервере.</td></tr>
<tr><td align="left" valign="top" width="33%">JavaScript</td><td align="left" valign="top" width="67%">Обра&shy;ба&shy;ты&shy;вает действия поль&shy;зо&shy;ва&shy;теля в браузере.</td></tr>
<tr><td align="left" valign="top" width="33%">HTML5</td><td align="left" valign="top" width="67%">Задаёт структуру страниц и форм.</td></tr>
<tr><td align="left" valign="top" width="33%">CSS3</td><td align="left" valign="top" width="67%">Оформляет интерфейс для ком&shy;пью&shy;тера и телефона.</td></tr>
<tr><td align="left" valign="top" width="33%">MySQL</td><td align="left" valign="top" width="67%">Хранит данные приложения.</td></tr>
<tr><td align="left" valign="top" width="33%">Linux</td><td align="left" valign="top" width="67%">Служит опе&shy;ра&shy;ци&shy;он&shy;ной средой веб-сервера.</td></tr>
<tr><td align="left" valign="top" width="33%">Nginx</td><td align="left" valign="top" width="67%">Принимает HTTP-запросы и обслу&shy;жи&shy;вает сайт.</td></tr>
</tbody></table>

[Версии, зависимости и условия использования](docs/DEPENDENCIES.md).

</details>

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="data"></a>
<a id="database"></a>
<a id="-база-данных"></a>

## 💾 Данные и хранение

Схема показывает, где хранятся данные сервиса земельных торгов.

<p align="center"><a href="docs/diagrams/er.svg"><picture><source media="(max-width:600px)" srcset="docs/diagrams/mobile/er.svg"><img src="docs/diagrams/er.svg" width="1000" alt="Основные связи 20 таблиц"></picture></a></p>

[Полный каталог 20 таблиц и всех столбцов](docs/DATABASE.md) · [Схема новой установки](database/schema.sql)

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="history"></a>
<a id="-история-изменений"></a>

## 🕘 История изменений

История выпусков помогает проследить изменения сервиса земельных торгов.

<details><summary>🕘 1.4.1 · 15.11.2026</summary>

- Исправлена подпись счётчика пользователей на панели управления: показатель учитывает все учётные записи.
- Исправлен вывод форматированного описания и характеристик JSON в карточке, редакторе и печати; сохранён прежний текстовый формат.
- Обновлены подсказки замены логотипа.
- Удалена устаревшая статическая карта сайта, добавлен маршрут динамического robots.txt в пример Nginx.
- Подготовлены мобильные схемы с явными направлениями связей, реестр снимков и автоматические проверки документации, PHP, JavaScript и обмена JSON.

</details>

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

[Полная история версий 1.0–1.4.1](CHANGELOG.md). Условия использования: [LICENSE](LICENSE), сведения о правообладателе: [NOTICE](NOTICE).

[Техническая история коммитов](https://github.com/pynikov/torgizemley-prod/commits/main) · [Выпуск 1.4.1](https://github.com/pynikov/torgizemley-prod/releases/tag/v1.4.1)

<p align="right"><a href="#sections">↑ К разделам</a></p>

---

<a id="docs"></a>

## 📚 Документация

В руководствах собраны инструкции для пользователей и сопровождающих сервиса земельных торгов.

[Оглавление руководств](docs/INDEX.md)

<p align="right"><a href="#sections">↑ К разделам</a></p>

<!-- wdsr-attribution:start -->


<hr>

<p align="center">
  <strong><a href="https://wdsr.ru/">Создание сайтов WDSR.RU</a></strong><br>
  © 2026 Общество с ограниченной ответственностью «Веб Девелопмент Систем Рус»<br>
  <strong>ИНН</strong> 5043091883 &nbsp;·&nbsp; <strong>КПП</strong> 504301001 &nbsp;·&nbsp; <strong>ОГРН</strong> 1255000092995
</p>

<p align="center">
  Разработчик<br>
  <strong>Пыников Дмитрий Дмитриевич</strong> &nbsp;·&nbsp; <a href="https://t.me/pynikovdd">@pynikovdd</a>
</p>

<p align="center">
  <a href="https://vk.com/pynikovdd"><img src="docs/assets/wdsr/vk.svg" width="112" height="32" alt="ВКонтакте — @pynikovdd"></a>
  <a href="https://dzen.ru/pynikovdd"><img src="docs/assets/wdsr/dzen.svg" width="112" height="32" alt="Дзен — @pynikovdd"></a>
  <a href="https://t.me/pynikovdd"><img src="docs/assets/wdsr/telegram.svg" width="112" height="32" alt="Telegram — @pynikovdd"></a>
  <a href="https://max.ru/pynikovdd"><img src="docs/assets/wdsr/max.svg" width="112" height="32" alt="MAX — @pynikovdd"></a>
  <a href="https://x.com/pynikovdd"><img src="docs/assets/wdsr/x.svg" width="112" height="32" alt="X — @pynikovdd"></a>
  <a href="https://www.youtube.com/@pynikovdd"><img src="docs/assets/wdsr/youtube.svg" width="112" height="32" alt="YouTube — @pynikovdd"></a>
  <a href="https://rutube.ru/u/pynikovdd/"><img src="docs/assets/wdsr/rutube.svg" width="112" height="32" alt="RUTUBE — @pynikovdd"></a>
</p>

<p align="center"><a href="NOTICE">Сведения о правообладателе</a></p>


<!-- wdsr-attribution:end -->

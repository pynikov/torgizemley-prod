"""Обновление реестров отслеживаемой поставки и SHA-256."""
from reference_tables import reference_widths
from pathlib import Path
import subprocess,json,re,hashlib,html
from pathlib import PurePosixPath
def noun(n,one,few,many):
 return str(n)+' '+(many if 11<=n%100<=14 else one if n%10==1 else few if n%10 in (2,3,4) else many)
R=Path(__file__).resolve().parents[1]

PURPOSES={
    "check_publication.py": "Поиск секретов в истории Git и публикуемых файлах",
    "functional.py": "Изолированная HTTP-проверка установки, входа, прав и восстановления",
    "http_support.py": "Временный PHP-сервер, HTTP-клиент и доступ только к тестовой БД",
    "start_ci_database.sh": "Одноразовая MySQL CI со случайным маскированным паролем",
    "documentation.py": "Проверка документации, версий, графики и реестров",
    "package.py": "Раздельная упаковка hosting и полного комплекта исходников",
    "app.js": "Переключение разделов, управление очередью и AJAX-вызовы MailSender",
    "attribution.css": "Оформление защищённого блока правообладателя",
    "entry.css": "Оформление страницы входа и публичного обзора",
    "help.css": "Оформление автономного пользовательского руководства",
    "help.js": "Навигация и поиск в пользовательском руководстве",
    "installer.css": "Оформление шагов мастера новой установки",
    "installer.js": "Клиентское взаимодействие с формами установщика",
    "public.css": "Общее оформление публичного входа MailSender",
    "refinement.css": "Адаптивная компоновка панели MailSender и состояний форм",
    "README.md": "Обзор продукта, навигация, ключевые функции и получение поставки",
    "NOTICE": "Правообладатель, реквизиты WDSR и сведения о разработчике",
    "LICENSE": "Условия использования собственного кода",
    "INDEX.md": "Индекс постоянной документации",
    "TESTING.md": "Среды, команды и границы воспроизводимых проверок",
    "INSTALL.md": "Первичная установка и безопасное создание владельца",
    "OPERATIONS.md": "Рабочие данные, обновление, резервирование и восстановление",
    "ROUTES.md": "Публичные и служебные маршруты с назначением обработчиков",
    "SCREENS.md": "Каталог экранов, ролей, состояний и покрытия снимками",
    "TOOLS.md": "Служебные инструменты, повторный запуск и восстановление",
    "DEPENDENCIES.md": "Версии, назначение и лицензии зависимостей",
    "DATA.md": "Файловая модель очереди, состояния, исключений и журналов",
    "DATABASE.md": "Таблицы, столбцы, ключи и границы модели данных",
    "FILES.md": "Полный каталог исходников и назначение файлов",
    "STRUCTURE.md": "Каталоги, прямые количества и полный состав Git",
    "CHANGELOG.md": "Подтверждённая история продукта и отдельные редакции документации",
    "SOURCES.json": "Источники и лицензии графических ресурсов",
    "add_review_handler.php": "Обработка публичного отзыва с проверкой полей и ограничений",
    "admin/articles.php": "Создание, редактирование и статусы публикаций-статей",
    "admin/create_object.php": "Форма и сохранение новой карточки участка",
    "admin/crm.php": "Календарь задач, статусы, назначение и проверка приватности",
    "admin/edit_object.php": "Редактирование участка, условий и связанного извещения",
    "admin/exchange.php": "Административный атомарный импорт и экспорт каталога JSON",
    "admin/fix_permissions.php": "Отключённый служебный маршрут изменения файловых прав",
    "admin/import.php": "Совместимый переход к безопасному обмену каталогом",
    "admin/includes/pagination.php": "Ссылки страниц административных списков",
    "admin/includes/sidebar.php": "Общая боковая навигация панели по действующим правам",
    "admin/index.php": "Панель администратора с подтверждёнными показателями базы",
    "admin/login.php": "Вход в рабочую установку и публичный режим обзора",
    "admin/logout.php": "Подтверждение выхода и завершение сессии",
    "admin/messages.php": "Просмотр и обработка сообщений посетителей",
    "admin/news.php": "Создание, редактирование и публикация новостей",
    "admin/objects.php": "Административный список участков и фильтры карточек",
    "admin/pages.php": "Редактирование публичных страниц и выбор главной",
    "admin/requests.php": "Обработка обращений и заявок на участие в торгах",
    "admin/reviews.php": "Модерация и ответы на отзывы",
    "admin/security.php": "Снимок файлов, контроль изменений и журнал ошибок",
    "admin/seo.php": "SEO-метаданные, индексация и параметры страниц",
    "admin/settings.php": "Название сайта, контакты, логотип и параметры оформления",
    "admin/social.php": "Управление ссылками на социальные сети",
    "admin/statistics.php": "Показатели фактически собранных посещений и активности",
    "admin/upload_image.php": "Авторизованная проверка и перекодирование изображений",
    "admin/users.php": "Создание и изменение администраторов и сотрудников moderator",
    "api/autocomplete_location.php": "Подсказки местоположения из доступных справочных данных",
    "api/cities-autocomplete.php": "Поиск города для формы без внешней геолокации",
    "article.php": "Публичная карточка опубликованной статьи",
    "articles.php": "Публичный список опубликованных статей",
    "catalog.php": "Каталог участков, фильтры и страницы результатов",
    "config/config.php": "Несекретная точка загрузки внешней конфигурации",
    "contacts.php": "Публичные контакты и форма обращения",
    "download.php": "Страница получения разрешённой поставки ТоргиЗемлей",
    "favicon.php": "Выдача проверенного значка сайта",
    "get_captcha.php": "Формирование проверочного задания публичной формы",
    "includes/analytics.php": "Учёт разрешённой активности вне публичного демо",
    "includes/auth.php": "Проверка текущего пользователя, ролей, входа и выхода",
    "includes/bootstrap.php": "Внешняя конфигурация, пути, сессии и общие защитные проверки",
    "includes/db.php": "Подключение MySQL и единые методы запросов",
    "includes/demo_seed.php": "Вымышленные учебные участки, обращения и случайные доступы",
    "includes/error_handler.php": "Обработка исключений и безопасные ответы посетителю",
    "includes/functions.php": "Публичные функции каталога, форматирование и параметры сайта",
    "includes/install_storage.php": "Безопасное внешнее или проверенное закрытое хранилище",
    "includes/installer.php": "Проверка среды, пустой БД и однократная установка 20 таблиц",
    "includes/installer_view.php": "HTML-шаги мастера и подтверждение создания администратора",
    "includes/lot_exchange.php": "Контракт обмена лотами JSON и транзакционный импорт",
    "includes/reviews_helper.php": "Выборка и представление опубликованных отзывов",
    "includes/security.php": "Очистка HTML, CSRF, права и валидация задач/участков",
    "includes/validation.php": "Проверка входных полей публичных и рабочих форм",
    "index.php": "Публичная главная с опубликованным содержимым и участками",
    "install.php": "HTTP-точка входа в мастер новой установки",
    "links-simple-list.php": "Закрытый устаревший служебный перечень ссылок, ответ 404",
    "logo.php": "Выдача разрешённого изображения логотипа",
    "lot.php": "Совместимый адрес карточки лота",
    "media.php": "Контролируемая выдача изображений из приватного хранилища",
    "news.php": "Публичный список новостей и карточка публикации",
    "object.php": "Карточка участка, извещение и доступные действия посетителя",
    "page.php": "Публичная страница по разрешённому адресу",
    "print.php": "Печатное представление разрешённой карточки участка",
    "resources/index.php": "Закрытая точка служебного каталога ресурсов",
    "reviews.php": "Публичные отзывы и форма их отправки",
    "robots.php": "Динамические правила индексации по настройкам сайта",
    "save_captcha.php": "Закрытый устаревший маршрут сохранения CAPTCHA, ответ 404",
    "search.php": "Поиск опубликованных материалов и участков",
    "sitemap-generate.php": "Совместимая точка генерации карты публичных адресов",
    "sitemap.php": "Динамическая XML-карта опубликованных страниц и карточек",
    "submit_request.php": "Валидация и сохранение обращения посетителя",
    "templates/default/faq_section.php": "Блок публичных вопросов и ответов",
    "templates/default/footer.php": "Подвал сайта с контактами и атрибуцией",
    "templates/default/header.php": "Общая шапка, метаданные и навигация публичных страниц",
    "templates/default/reviews_section.php": "Публичный блок отзывов",
    "tests/exchange.php": "Тест очистки HTML, экспорта, валидации и отката импорта",
    "tests/setup.php": "Создание строго выделенной пустой учебной базы CI",
    "upload.php": "Закрытый устаревший публичный загрузчик",
    "inventory.py": "Каталоги Git, схемы структуры и SHA-256 поставляемых исходников"
}

def describe(path):
    if '/menu/' in str(path).replace('\\','/') and str(path).endswith('.svg'):
        import xml.etree.ElementTree as ET
        _menu_title = ET.fromstring((R/str(path)).read_bytes()).find('{http://www.w3.org/2000/svg}title')
        return ('Мобильная графическая кнопка: ' if str(path).endswith('-mobile.svg') else 'Графическая кнопка: ') + (_menu_title.text or '')
    p=PurePosixPath(path)
    if path in PURPOSES:return PURPOSES[path]
    if p.name in PURPOSES:return PURPOSES[p.name]
    if path.startswith('assets/vendor/'):return 'Локальная сторонняя зависимость: '+str(p.parent).removeprefix('assets/vendor/')+' · '+p.name
    if path.startswith('docs/assets/wdsr/'):return 'Фирменная кнопка или источник WDSR: '+p.stem
    if 'screenshots/' in path:return 'Снимок интерфейса или реестр состояний: '+p.stem
    if path.startswith(('docs/diagrams/','docs/assets/')) and p.suffix=='.svg':return 'Схема продукта/структуры/данных: '+p.stem
    if p.suffix=='.php':raise ValueError('Уточните назначение PHP-файла: '+path)
    if p.suffix=='.md':return 'Постоянное руководство: '+p.stem
    if p.suffix in ['.yml','.yaml']:return 'Настройка CI: '+p.stem
    if p.suffix in ['.json','.sql']:return 'Реестр, схема или справочное наполнение: '+p.stem
    if p.suffix in ['.css','.js']:return 'Оформление или взаимодействие раздела '+p.stem+' · '+str(p.parent)
    if p.suffix in ['.svg','.png','.jpg','.jpeg','.webp','.ico']:return 'Графический ресурс '+p.stem+' · '+str(p.parent)
    if p.suffix in ['.woff','.woff2','.ttf']:return 'Локальный шрифт '+p.stem+' · '+p.suffix[1:]
    if 'LICENSE' in p.name:return 'Лицензионные условия компонента '+str(p.parent)
    if p.name.startswith('.') or path.startswith('deploy/'):return 'Правила доступа, окружения или инструментов: '+path
    return 'Ресурс/метаданные '+p.name+' · '+str(p.parent)

files=sorted(R/x for x in subprocess.check_output(['git','ls-files'],cwd=R,text=True).splitlines())
dirs=sorted({q for p in files for q in p.parents if q!=R and R in q.parents})
files=[p for p in files if p.is_file()]
# Учитываются все файлы Git; корень приводится отдельно.
count=len(files);dc=len(dirs)
p=R/'README.md';s=p.read_text(encoding='utf-8');s=re.sub(r'\*\*\d+ файл(?:ов|а)? и \d+ каталог(?:ов|а)?\*\*','**'+noun(count,'файл','файла','файлов')+' и '+noun(dc,'каталог','каталога','каталогов')+'**',s);p.write_text(s,encoding='utf-8',newline='\n')
for p in [R/'docs/diagrams/structure.svg',R/'docs/diagrams/mobile/structure.svg']:
 s=p.read_text(encoding='utf-8');s=re.sub(r'\d+ файл(?:ов|а)? · \d+ каталог(?:ов|а)?',noun(count,'файл','файла','файлов')+' · '+noun(dc,'каталог','каталога','каталогов'),s);p.write_text(s,encoding='utf-8',newline='\n')
rows=[];blocks=[]
for d in [R,*dirs]:
 rel='/' if d==R else d.relative_to(R).as_posix()+'/'
 own=[p for p in files if p.parent==d];children=[p for p in dirs if p.parent==d];recursive=[p for p in files if d in p.parents]
 rows.append([rel,len(own),len(children),len(recursive)])
 blocks.append('<details><summary>'+html.escape(rel)+' · '+str(len(own))+' файлов</summary>\n\n'+''.join('- `'+p.relative_to(R).as_posix()+'` — '+describe(p.relative_to(R).as_posix())+'\n' for p in own)+'\n</details>\n')
text=f'# Структура репозитория\n\n{count} файлов, {dc} каталогов. Считаются все отслеживаемые файлы ветки `main`, включая документацию, локальные зависимости, инструменты и CI; корень учтён отдельно. В реестре — прямые и рекурсивные количества. `.git`, приватная конфигурация, вложения, журналы и рабочая БД исключены. Версия программы — 1.4.1; состав hosting ZIP фиксируется собственным манифестом внутри выпуска.\n\n'
text+='<table width="100%"><thead><tr><th align="left">Каталог</th><th align="left">Файлов прямо</th><th align="left">Подкаталогов прямо</th><th align="left">Файлов рекурсивно</th></tr></thead><tbody>'+''.join('<tr>'+''.join(('<td align="right" valign="top">' if str(v).isdecimal() else '<td align="left" valign="top">')+html.escape(str(v))+'</td>' for v in row)+'</tr>' for row in rows)+'</tbody></table>\n\n'+''.join(blocks)
(R/'docs/STRUCTURE.md').write_text(reference_widths(text),encoding='utf-8',newline='\n')
data={p.relative_to(R).as_posix():hashlib.sha256(p.read_bytes()).hexdigest() for p in files if p.name!='RELEASE-MANIFEST.json'}
(R/'RELEASE-MANIFEST.json').write_text(json.dumps({'product':'ТоргиЗемлей','version':'1.4.1','scope':'git-main','file_count':count,'directory_count':dc,'sha256':data},ensure_ascii=False,indent=2)+'\n',encoding='utf-8',newline='\n')
print(f'Реестр: {count} файлов, {dc} каталогов')

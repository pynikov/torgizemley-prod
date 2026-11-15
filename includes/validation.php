<?php
/** Ограничения форм совпадают со схемой данных. */
function validateAdminInput(string $page): void {
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')return;
    $types=['articles.php'=>['draft','published'],'pages.php'=>['draft','published'],'news.php'=>['draft','published'],'reviews.php'=>['pending','approved','rejected'],'requests.php'=>['open','completed','archived','cancelled'],'messages.php'=>['open','completed','archived','cancelled']];
    if(isset($types[$page],$_POST['status'])&&!in_array($_POST['status'],$types[$page],true))appAbort(422,'Выберите допустимый статус.');
    $limits=['title'=>255,'subtitle'=>500,'slug'=>200,'short_content'=>16000,'full_content'=>16000,'content'=>1000000,'meta_title'=>255,'meta_description'=>255,'meta_keywords'=>255,'author'=>100,'name'=>100,'position'=>100,'full_name'=>255,'username'=>50,'email'=>255,'review_text'=>10000,'admin_reply'=>10000,'admin_notes'=>10000];
    foreach($limits as $key=>$limit)if(isset($_POST[$key])&&mb_strlen($_POST[$key])>$limit)appAbort(422,'Превышена допустимая длина поля.');
    if($page==='news.php'&&isset($_POST['content'])&&mb_strlen($_POST['content'])>16000)appAbort(422,'Новость не должна превышать 16000 символов.');
    if(isset($_POST['slug'])&&!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$_POST['slug']))appAbort(422,'Адрес страницы: латинские строчные буквы, цифры и дефисы.');
    if($page==='reviews.php'&&isset($_POST['rating'])&&(!ctype_digit($_POST['rating'])||(int)$_POST['rating']<1||(int)$_POST['rating']>5))appAbort(422,'Оценка должна быть от 1 до 5.');
    $tables=['articles.php'=>'articles','pages.php'=>'pages','news.php'=>'news','reviews.php'=>'reviews','requests.php'=>'contact_requests','messages.php'=>'contact_requests','users.php'=>'users'];
    if(isset($tables[$page])&&!in_array($_POST['action']??'',['add','create'],true)&&isset($_POST['id'])){
        if(!ctype_digit($_POST['id'])||!Database::getInstance()->fetchOne('SELECT id FROM '.$tables[$page].' WHERE id=?',[(int)$_POST['id']]))appAbort(404,'Запись не найдена.');
    }
    if($page==='settings.php'){
        if(!empty($_POST['company_email'])&&!filter_var($_POST['company_email'],FILTER_VALIDATE_EMAIL))appAbort(422,'Укажите корректную почту.');
        foreach(['site_name'=>100,'site_tagline'=>255,'company_address'=>500,'company_email'=>255,'company_phone'=>50,'company_legal_name'=>500] as $key=>$limit)if(isset($_POST[$key])&&mb_strlen($_POST[$key])>$limit)appAbort(422,'Превышена длина настройки.');
    }
}

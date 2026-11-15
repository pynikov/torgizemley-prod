<?php
declare(strict_types=1);
// Допускается только отдельная пустая база CI с заранее заданным именем.
if (getenv('TORGIZEMLEY_TEST_DATABASE') !== 'torgizemley_ci') {
    throw new RuntimeException('Не задана изолированная база тестов');
}
$root=dirname(__DIR__);
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=torgizemley_ci;charset=utf8mb4','root',getenv('TORGIZEMLEY_TEST_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if($db->query('SHOW TABLES')->fetchColumn()!==false)throw new RuntimeException('Тестовая база непустая');
$db->exec(file_get_contents($root.'/database/schema.sql'));
$db->prepare('INSERT INTO users (username,password,full_name,role,status) VALUES (?,?,?,?,?)')->execute(['test.admin',password_hash(bin2hex(random_bytes(24)),PASSWORD_BCRYPT),'Тестовый администратор','admin','active']);
require $root.'/includes/demo_seed.php';
TorgiDemoSeed::defaults($db);TorgiDemoSeed::seed($db,1);
$dir=sys_get_temp_dir().'/torgizemley-ci-'.bin2hex(random_bytes(8));mkdir($dir,0700);
$config=['app_url'=>'http://127.0.0.1:18000/','db_host'=>'127.0.0.1','db_port'=>3306,'db_name'=>'torgizemley_ci','db_user'=>'root','db_password'=>getenv('TORGIZEMLEY_TEST_PASSWORD'),'storage_dir'=>$dir,'read_only_demo'=>false];
file_put_contents($dir.'/config.php','<?php return '.var_export($config,true).';');chmod($dir.'/config.php',0600);
file_put_contents(getenv('GITHUB_ENV'),'TORGIZEMLEY_CONFIG='.$dir.'/config.php'.PHP_EOL,FILE_APPEND);
echo "Подготовлены пустая схема и учебные данные CI\n";

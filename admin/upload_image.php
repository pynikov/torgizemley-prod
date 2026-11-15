<?php
require_once dirname(__DIR__).'/config/config.php';require_once INCLUDES_PATH.'db.php';require_once INCLUDES_PATH.'auth.php';requireAuth();
header('Content-Type: application/json; charset=utf-8');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');echo json_encode(['error'=>'Нужен файл изображения.']);exit;}
try{
    $file=$_FILES['image']??null;if(!$file||$file['error']!==UPLOAD_ERR_OK||$file['size']>5*1024*1024||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Выберите изображение до 5 МБ.');
    $info=getimagesize($file['tmp_name']);if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>16000000||!extension_loaded('gd'))throw new InvalidArgumentException('Нужен PNG, JPEG или WebP до 4096×4096 пикселей.');
    $image=imagecreatefromstring((string)file_get_contents($file['tmp_name']));if(!$image)throw new InvalidArgumentException('Изображение повреждено.');
    $directory=PRIVATE_PATH.'media';if(!is_dir($directory)&&!mkdir($directory,0700,true))throw new RuntimeException('Хранилище недоступно.');
    $id=bin2hex(random_bytes(20));$path=$directory.'/'.$id.'.png';$handle=fopen($path,'xb');if(!$handle)throw new RuntimeException('Не удалось сохранить изображение.');chmod($path,0600);
    try{if(!imagepng($image,$handle))throw new RuntimeException('Не удалось обработать изображение.');}finally{fclose($handle);imagedestroy($image);}
    echo json_encode(['url'=>BASE_URL.'media.php?id='.$id],JSON_UNESCAPED_SLASHES);
}catch(Throwable $e){error_log('Изображение: '.$e->getMessage());http_response_code(422);echo json_encode(['error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Не удалось сохранить изображение.']);}

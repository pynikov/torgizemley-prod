<?php
function getCurrentUser(){
 if(!isset($_SESSION['user_id']))return null;
 static $user=null;if($user!==null)return $user;
 $user=Database::getInstance()->fetchOne("SELECT id,username,password,email,full_name,position,role,status FROM users WHERE id=? AND status='active' LIMIT 1",[(int)$_SESSION['user_id']]);
 if(!$user)return null;
 if(!PUBLIC_DEMO&&(!isset($_SESSION['auth_version'])||!hash_equals($_SESSION['auth_version'],hash('sha256',$user['password'].'|'.$user['role'].'|'.$user['status']))||(time()-($_SESSION['last_activity']??0))>SESSION_LIFETIME)){$_SESSION=[];return null;}
 $_SESSION['role']=$user['role'];$_SESSION['last_activity']=time();unset($user['password']);return $user;
}
function isLoggedIn(){return getCurrentUser()!==null;}
function requireAuth(){
 if(!isLoggedIn()){header('Location: '.BASE_URL.'admin/login.php');exit;}
 $page=basename($_SERVER['SCRIPT_FILENAME']??'');

 if(in_array($page,['users.php','settings.php','social.php','seo.php','security.php','import.php','exchange.php','statistics.php'],true)&&!isAdmin())appAbort(403,'Этот раздел доступен администратору.');
 require_once __DIR__.'/validation.php';validateAdminInput($page);
}
function login($username,$password){
 if(!is_string($username)||!is_string($password)||strlen($username)>50||strlen($password)>72)return false;
 $db=Database::getInstance();$user=$db->fetchOne("SELECT * FROM users WHERE username=? AND status='active' LIMIT 1",[$username]);
 if(!$user||!password_verify($password,$user['password'])){logAuthAttempt($db,$username,'failed');return false;}
 session_regenerate_id(true);$_SESSION=['user_id'=>(int)$user['id'],'username'=>$user['username'],'role'=>$user['role'],'login_time'=>time(),'last_activity'=>time(),'csrf_token'=>bin2hex(random_bytes(32)),'auth_version'=>hash('sha256',$user['password'].'|'.$user['role'].'|'.$user['status'])];
 $db->execute('UPDATE users SET last_login=NOW() WHERE id=?',[$user['id']]);logAuthAttempt($db,$username,'success');return true;
}
function logAuthAttempt($db,string $username,string $status):void{
 if(PUBLIC_DEMO)return;
 try{$db->execute('INSERT INTO admin_access_log(username,ip_address,user_agent,referer,status)VALUES(?,?,?,?,?)',[mb_substr($username,0,50),filter_var($_SERVER['REMOTE_ADDR']??'',FILTER_VALIDATE_IP)?:'127.0.0.1',mb_substr($_SERVER['HTTP_USER_AGENT']??'',0,500),'/admin/login.php',$status]);}catch(Throwable $error){error_log('Не удалось записать событие входа.');}
}
function logout(){if(PUBLIC_DEMO)return;$_SESSION=[];if(session_status()===PHP_SESSION_ACTIVE){$p=session_get_cookie_params();setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);session_destroy();}}
function checkRole($role){$user=getCurrentUser();return $user&&$user['role']===$role;}
function isAdmin(){return checkRole('admin');}

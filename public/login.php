<?php
require __DIR__.'/../includes/bootstrap.php';
// ĐĂNG XUẤT: chỉ nhận POST và token hợp lệ.
if(input('action',$_GET)==='logout') {

 require_post(); verify_csrf();
$_SESSION=[];
$params=session_get_cookie_params();
setcookie(session_name(),'',time()-42000,$params['path'],$params['domain'],$params['secure'],$params['httponly']);
session_destroy(); redirect('login.php');

}

if(!empty($_SESSION['user_id'])) redirect('dashboard.php');
$errors=[]; $username='';
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf(); $username=input('username',$_POST);
    // Giới hạn thử sai trong phiên hiện tại; không thay thế rate limit khi triển khai thật.
    if(($_SESSION['login_locked_until'] ?? 0)>time()) $errors[]='Bạn đã thử sai nhiều lần. Hãy đợi 60 giây.';
    else {
        $user=one($pdo,'SELECT * FROM users WHERE username=?',[$username]);
        if($user && password_verify(input('password',$_POST),$user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION=['user_id'=>$user['id'],'full_name'=>$user['full_name']];
            redirect('dashboard.php');
        }
        $_SESSION['login_attempts']=($_SESSION['login_attempts'] ?? 0)+1;
        if($_SESSION['login_attempts']>=5) {$_SESSION['login_locked_until']=time()+60;$_SESSION['login_attempts']=0;}
        $errors[]='Tên đăng nhập hoặc mật khẩu không đúng.';
    }
}
?><!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng nhập · SupplyDesk</title><link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__.'/assets/css/style.css') ?>"></head>
<body class="login-page"><main class="login-card"><h1>Đăng nhập</h1><?php show_errors($errors); ?>
<form method="post"><?php csrf_field(); ?><label>Tên đăng nhập<input name="username" value="<?= e($username) ?>" required maxlength="50" autocomplete="username" autofocus></label>
<label>Mật khẩu<input type="password" name="password" required autocomplete="current-password"></label><button class="btn primary full">Đăng nhập</button></form><p class="login-back"><a href="index.php">Về trang khách hàng</a></p></main></body></html>

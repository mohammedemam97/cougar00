<?php
require_once __DIR__ . '/../inc/auth.php';
if (admin_user()) { header('Location: '.(is_full_admin() ? 'index.php' : 'products.php')); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $login=trim((string)($_POST['login']??'')); $pass=(string)($_POST['password']??'');
        $identity = client_ip() . '|' . strtolower($login);
        if (!rate_limit('admin_login', $identity, 5, 900)) throw new RuntimeException('Too many sign-in attempts. Please wait 15 minutes and try again.');
        $stmt=db()->prepare('SELECT * FROM admins WHERE username=? OR email=? LIMIT 1'); $stmt->execute([$login, strtolower($login)]); $admin=$stmt->fetch();
        if (!$admin || !password_verify($pass,$admin['password_hash'])) throw new RuntimeException('Invalid username/email or password.');
        clear_rate_limit('admin_login', $identity); session_regenerate_id(true); $_SESSION['admin']=['id'=>(int)$admin['id'],'name'=>$admin['name'],'email'=>$admin['email'],'role'=>(string)($admin['role'] ?? 'admin')]; $_SESSION['last_activity']=time(); csrf_token();
        header('Location: '.(((string)($admin['role'] ?? 'admin')) === 'admin' ? 'index.php' : 'products.php')); exit;
    } catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>COUGAR Admin Login</title><link rel="stylesheet" href="style.css"><link rel="icon" type="image/png" href="../assets/images/favicon.png"><link rel="apple-touch-icon" href="../assets/images/favicon.png"><link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700;800&family=Oswald:wght@400;500;600;700&display=swap" rel="stylesheet"></head><body><div class="login-wrap"><form class="login" method="post"><div class="brand" style="color:#0b1220;padding:0 0 22px"><span class="brand-badge brand-logo-image" style="background:#eef2f7"><img src="../assets/images/cougar-logo-source.png" alt="COUGAR logo"></span> COUGAR Admin</div><h1>Welcome back</h1><p class="muted" style="margin-top:4px">Sign in to manage products, orders and store settings.</p><?php if($error):?><div class="notice err"><?=h($error)?></div><?php endif?><div class="field"><label>Username or Email</label><input type="text" name="login" required autocomplete="username" autocapitalize="none" spellcheck="false"></div><div class="field" style="margin-top:14px"><label>Password</label><input type="password" name="password" required autocomplete="current-password"></div><button class="btn btn-green" style="width:100%;justify-content:center;margin-top:18px" type="submit">Sign In</button></form></div></body></html>

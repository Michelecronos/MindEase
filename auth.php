<?php
require __DIR__.'/bootstrap.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $mode=(string)($_POST['mode']??'');
 try {
  if($mode==='logout') { unset($_SESSION['user_id'],$_SESSION['first_name'],$_SESSION['admin']);session_regenerate_id(true);header('Location: auth.php');exit; }
  $email=strtolower(trim((string)($_POST['email']??'')));
  $identifier=trim((string)($_POST['identifier']??$email));
  $password=(string)($_POST['password']??'');
  if($mode==='register'){
   $name=trim((string)($_POST['first_name']??''));
   if(mb_strlen($name)<1||mb_strlen($name)>80||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190||strlen($password)<12)throw new Exception('Enter a first name, valid email and password of at least 12 characters.');
   $q=$db->prepare('INSERT INTO users(first_name,email,password_hash) VALUES(?,?,?)');
   $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
   $id=(int)$db->lastInsertId();
  }elseif($mode==='login' && strtolower($identifier)===strtolower((string)($config['admin_email']??'')) && !empty($config['admin_email'])){
    if(empty($config['admin_password_hash'])||!password_verify($password,$config['admin_password_hash']))throw new Exception('Incorrect account name or password.');
    session_regenerate_id(true);unset($_SESSION['user_id'],$_SESSION['first_name']);$_SESSION['admin']=true;$_SESSION['csrf']=bin2hex(random_bytes(24));
    header('Location: admin/index.php');exit;
   }elseif($mode==='login'){
   $email=strtolower($identifier);
   $q=$db->prepare('SELECT * FROM users WHERE email=?');$q->execute([$email]);$user=$q->fetch();
   if(!$user||!password_verify($password,$user['password_hash']))throw new Exception('Incorrect email or password.');
   $id=(int)$user['id'];$name=$user['first_name'];
  }else throw new Exception('Invalid action.');
  session_regenerate_id(true);unset($_SESSION['admin']);$_SESSION['user_id']=$id;$_SESSION['first_name']=$name;$_SESSION['csrf']=bin2hex(random_bytes(24));
  header('Location: index.php');exit;
 }catch(Throwable $e){$error=$e instanceof PDOException?'Could not create account. The email may already be registered.':$e->getMessage();}
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Welcome | MindEase</title><link rel="stylesheet" href="assets/style.css"></head><body><main class="wrap"><section class="hero"><h1>Welcome to MindEase</h1><p>Your personal space for stress management and wellbeing.</p></section><?php if(!empty($error)):?><p class="notice" role="alert"><?=h($error)?></p><?php endif;?><div class="cards"><section class="panel"><h2>Create your account</h2><form method="post"><?=csrf()?><input type="hidden" name="mode" value="register"><label>First name<input name="first_name" maxlength="80" autocomplete="given-name" required></label><label>Email<input type="email" name="email" maxlength="190" autocomplete="email" required></label><label>Password (at least 12 characters)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label><button>Create account</button></form></section><section class="panel"><h2>Already registered?</h2><form method="post"><?=csrf()?><input type="hidden" name="mode" value="login"><label>Email<input type="text" name="identifier" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button>Log in</button></form></section></div><p class="small">Your wellbeing notes are stored with your account and may be accessible to authorised administrators. Use a strong, unique password.</p></main></body></html>

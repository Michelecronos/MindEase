<?php
declare(strict_types=1);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:");
$configFile=__DIR__.'/config.php';
if (!file_exists($configFile)) { http_response_code(503); exit('Setup required: copy config.example.php to config.php and configure MySQL.'); }
$config=require $configFile;
try {$db=new PDO('mysql:host='.$config['host'].';dbname='.$config['database'].';charset=utf8mb4',$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}catch(PDOException $e){http_response_code(503);exit('Database unavailable. Check configuration.');}
if(!isset($_SESSION['user_key'])) $_SESSION['user_key']=bin2hex(random_bytes(24));
if(!isset($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(24));
function h($s):string{return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function csrf():string{return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
function verify_csrf():void{if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){http_response_code(403);exit('Invalid request token');}}
function redirect($anchor=''):void{header('Location: index.php'.$anchor);exit;}
function get_activity_list(PDO $db):array{return $db->query('SELECT * FROM activities WHERE active=1 ORDER BY id DESC')->fetchAll();}
function require_user():int{if(empty($_SESSION['user_id'])){header('Location: auth.php');exit;}return (int)$_SESSION['user_id'];}
function current_key():string{return 'account:'.require_user();}
function valid_date($date):bool{$d=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$date);return $d && $d->format('Y-m-d')===$date;}

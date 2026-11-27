<?php
// Konfigurasi database (default XAMPP)
const DB_HOST='localhost', DB_NAME='db_jajannusantara', DB_USER='root', DB_PASS='';
ob_start();
session_start();
function dbfail($m){http_response_code(500);$tip=stripos($m,'could not find driver')!==false?'Extension <b>pdo_mysql</b> belum aktif di PHP. Pakai PHP dari XAMPP (C:\\xampp\\php\\php.exe) atau aktifkan <b>extension=pdo_mysql</b> di php.ini.':'Pastikan <b>MySQL</b> di XAMPP Control Panel sudah <b>Start</b> (hijau), lalu refresh halaman ini.';die('<div style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:20px;border:1px solid #ddd;border-radius:8px"><h3>Database belum bisa diakses</h3><p>'.$tip.'</p><p style="color:#888;font-size:13px">'.htmlspecialchars($m).'</p></div>');}
function db(){static $c;if(!$c){try{$c=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
catch(PDOException $x){if(($x->errorInfo[1]??0)==1049){header('Location: install.php');exit;}dbfail($x->getMessage());}
if(empty($_SESSION['dbv'])&&basename($_SERVER['SCRIPT_NAME'])!=='install.php'){try{foreach(['products'=>'terjual','orders'=>'pay_status','cart'=>'variant_id','order_items'=>'varian','order_log'=>'id','variants'=>'id','reviews'=>'id'] as $t=>$col)$c->query("SELECT $col FROM $t LIMIT 0");$_SESSION['dbv']=1;}catch(PDOException $x){header('Location: install.php');exit;}}}return $c;}
function q($sql,$a=[]){try{$s=db()->prepare($sql);$s->execute($a);return $s;}catch(PDOException $x){if(($x->errorInfo[1]??0)==1146){header('Location: install.php');exit;}throw $x;}}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function rp($n){return 'Rp'.number_format((float)$n,0,',','.');}
function me(){static $u=false;if($u===false){$u=isset($_SESSION['uid'])?q('SELECT * FROM users WHERE id=?',[$_SESSION['uid']])->fetch():null;}return $u?:null;}
function flash($m=null){if($m!==null){$_SESSION['f']=$m;return null;}$x=$_SESSION['f']??'';unset($_SESSION['f']);return $x;}
function go($p){header('Location: index.php?p='.$p);exit;}
function tok(){if(empty($_SESSION['t']))$_SESSION['t']=bin2hex(random_bytes(16));return '<input type="hidden" name="t" value="'.$_SESSION['t'].'">';}
function need($roles=null){$u=me();if(!$u){$_SESSION['back']=$_SERVER['REQUEST_URI'];flash('Silakan masuk dulu untuk melanjutkan.');go('masuk');}
if($roles&&!in_array($u['role'],$roles,true))go($u['role']==='pembeli'?'beranda':'dash');return $u;}

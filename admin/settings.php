<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$error=null;$message=null;
if($_SERVER['REQUEST_METHOD']==='POST'&&$pdo){
 if(!csrf_validate()){$error='Sesi formulir tidak valid.';}else{
  $name=trim((string)($_POST['name']??''));
  $currentPassword=(string)($_POST['current_password']??'');
  $newPassword=(string)($_POST['new_password']??'');
  if(strlen($name)<3||strlen($name)>100){$error='Nama harus memiliki 3–100 karakter.';}else{
   $statement=$pdo->prepare('SELECT password_hash FROM users WHERE id=? AND role="admin"');
   $statement->execute([(int)current_user()['id']]);
   $hash=$statement->fetchColumn();
   if($newPassword!==''&&(!$hash||!password_verify($currentPassword,$hash)||strlen($newPassword)<8)){
    $error='Password saat ini harus benar dan password baru minimal 8 karakter.';
   }else{
    $sql='UPDATE users SET name=?,updated_at=CURRENT_TIMESTAMP';$params=[$name];
    if($newPassword!==''){$sql.=',password_hash=?';$params[]=password_hash($newPassword,PASSWORD_DEFAULT);}
    $sql.=' WHERE id=? AND role="admin"';$params[]=(int)current_user()['id'];
    $pdo->prepare($sql)->execute($params);$_SESSION['user']['name']=$name;
    log_activity($pdo,'update_admin_settings','user',(int)current_user()['id']);
    $message='Pengaturan akun tersimpan.';
   }
  }
 }
}
$dashboardRole='admin';$activePage='settings';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Settings | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head><body><div class="dashboard-shell"><?php require dirname(__DIR__).'/includes/dashboard-sidebar.php';?><main class="dashboard-main"><header class="dashboard-head"><div><span class="eyebrow">Admin Studio</span><h1>Settings</h1></div></header><?php if($message):?><div class="form-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="form-alert"><?=e($error)?></div><?php endif;?><section class="panel" style="max-width:650px"><h2>Pengaturan akun administrator</h2><form method="post" class="auth-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Nama tampilan<input name="name" value="<?=e(current_user()['name'])?>" maxlength="100" required></label><label>Password saat ini<input type="password" name="current_password" autocomplete="current-password"></label><label>Password baru<input type="password" name="new_password" minlength="8" autocomplete="new-password"></label><button class="button" type="submit">Simpan settings</button></form></section></main></div></body></html>

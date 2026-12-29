<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('student');

$userId=(int)current_user()['id'];
$message=null;
$error=null;
if($_SERVER['REQUEST_METHOD']==='POST'&&$pdo){
 if(!csrf_validate()){$error='Sesi formulir tidak valid.';}else{
  $name=trim((string)($_POST['name']??''));
  $universityId=filter_var($_POST['university_id']??null,FILTER_VALIDATE_INT);
  $sleepTarget=filter_var($_POST['daily_sleep_target_minutes']??null,FILTER_VALIDATE_INT);
  $activityTarget=filter_var($_POST['weekly_activity_target_minutes']??null,FILTER_VALIDATE_INT);
  $screenTarget=filter_var($_POST['daily_screen_target_minutes']??null,FILTER_VALIDATE_INT);
  $mealTarget=filter_var($_POST['weekly_meal_logging_target']??null,FILTER_VALIDATE_INT);
  $currentPassword=(string)($_POST['current_password']??'');
  $newPassword=(string)($_POST['new_password']??'');
  if(strlen($name)<3||strlen($name)>100||$sleepTarget===false||$sleepTarget<240||$sleepTarget>720||$activityTarget===false||$activityTarget<30||$activityTarget>600||$screenTarget===false||$screenTarget<30||$screenTarget>960||$mealTarget===false||$mealTarget<1||$mealTarget>35){$error='Periksa nama dan target kebiasaan personal pada rentang yang tersedia.';}else{
   try{
    $pdo->beginTransaction();
    $statement=$pdo->prepare('SELECT password_hash FROM users WHERE id=? AND role="student"');
    $statement->execute([$userId]);
    $passwordHash=$statement->fetchColumn();
    if($newPassword!==''&&(!$passwordHash||!password_verify($currentPassword,$passwordHash)||strlen($newPassword)<8)){
     $pdo->rollBack();$error='Untuk mengganti password, masukkan password saat ini dan password baru minimal 8 karakter.';
    }else{
     $sql='UPDATE users SET name=?,university_id=?,updated_at=CURRENT_TIMESTAMP';
     $params=[$name,$universityId?:null];
     if($newPassword!==''){$sql.=',password_hash=?';$params[]=password_hash($newPassword,PASSWORD_DEFAULT);}
     $sql.=' WHERE id=? AND role="student"';$params[]=$userId;
     $pdo->prepare($sql)->execute($params);
     $pdo->prepare(
      'INSERT INTO student_profiles (user_id,daily_sleep_target_minutes,weekly_activity_target_minutes,daily_screen_target_minutes,weekly_meal_logging_target)
       VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE daily_sleep_target_minutes=VALUES(daily_sleep_target_minutes),
       weekly_activity_target_minutes=VALUES(weekly_activity_target_minutes),daily_screen_target_minutes=VALUES(daily_screen_target_minutes),
       weekly_meal_logging_target=VALUES(weekly_meal_logging_target),updated_at=CURRENT_TIMESTAMP'
     )->execute([$userId,$sleepTarget,$activityTarget,$screenTarget,$mealTarget]);
     $pdo->commit();
     $_SESSION['user']['name']=$name;
     log_activity($pdo,'update_student_profile','user',$userId);
     $message='Profil berhasil diperbarui.';
    }
   }catch(PDOException $exception){if($pdo->inTransaction()){$pdo->rollBack();}$error='Profil gagal diperbarui.';}
  }
 }
}
$statement=$pdo?$pdo->prepare('SELECT u.name,u.email,u.university_id,sp.daily_sleep_target_minutes,sp.weekly_activity_target_minutes,sp.daily_screen_target_minutes,sp.weekly_meal_logging_target FROM users u LEFT JOIN student_profiles sp ON sp.user_id=u.id WHERE u.id=?'):null;
if($statement){$statement->execute([$userId]);$profile=$statement->fetch();}else{$profile=[];}
$universities=$pdo?$pdo->query('SELECT id,name FROM universities ORDER BY name')->fetchAll():[];
$dashboardRole='student';
$activePage='profile';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Profile & Settings | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head><body><div class="dashboard-shell"><?php require dirname(__DIR__).'/includes/dashboard-sidebar.php';?><main class="dashboard-main">
<header class="dashboard-head"><div><span class="eyebrow">Account settings</span><h1>Profile & Settings</h1><p class="form-hint">Informasi profil hanya digunakan untuk akun dan konteks universitas.</p></div></header><?php if($message):?><div class="form-success" role="status"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="form-alert" role="alert"><?=e($error)?></div><?php endif;?>
<section class="panel" style="max-width:760px"><h2>Profil mahasiswa</h2><form method="post" class="auth-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Nama tampilan<input type="text" name="name" maxlength="100" value="<?=e($profile['name']??'')?>" required></label><label>Email<input type="email" value="<?=e($profile['email']??'')?>" disabled></label><label>Universitas<select name="university_id"><option value="">Belum dipilih</option><?php foreach($universities as $university):?><option value="<?= (int)$university['id']?>" <?= (int)($profile['university_id']??0)===(int)$university['id']?'selected':''?>><?=e($university['name'])?></option><?php endforeach;?></select></label><hr class="soft-divider"><h2>Target pribadi wellness</h2><p class="form-hint">Target ini dipakai untuk normalisasi skor kebiasaan, bukan target medis. Sesuaikan dengan kebutuhanmu.</p><div class="form-grid-two"><label>Durasi tidur harian (menit)<input type="number" name="daily_sleep_target_minutes" min="240" max="720" step="15" value="<?= (int)($profile['daily_sleep_target_minutes']??480)?>" required></label><label>Aktivitas mingguan (menit)<input type="number" name="weekly_activity_target_minutes" min="30" max="600" step="10" value="<?= (int)($profile['weekly_activity_target_minutes']??150)?>" required></label><label>Screen time harian (menit)<input type="number" name="daily_screen_target_minutes" min="30" max="960" step="15" value="<?= (int)($profile['daily_screen_target_minutes']??240)?>" required></label><label>Pencatatan makan mingguan<input type="number" name="weekly_meal_logging_target" min="1" max="35" value="<?= (int)($profile['weekly_meal_logging_target']??14)?>" required></label></div><hr class="soft-divider"><h2>Ubah password (opsional)</h2><label>Password saat ini<input type="password" name="current_password" autocomplete="current-password"></label><label>Password baru<input type="password" name="new_password" minlength="8" autocomplete="new-password"></label><button class="button" type="submit">Simpan profil & target</button></form></section>
</main></div></body></html>

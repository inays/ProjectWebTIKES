<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$message = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!csrf_validate()) {
        $error = 'Sesi formulir tidak valid.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if ($action === 'delete' && $id && $id > 0) {
                $statement = $pdo->prepare('DELETE FROM health_articles WHERE id=?');
                $statement->execute([$id]);
                $message = $statement->rowCount() ? 'Artikel dihapus.' : 'Artikel tidak ditemukan.';
            } else {
                $title = trim((string) ($_POST['title'] ?? ''));
                $summary = trim((string) ($_POST['summary'] ?? ''));
                $content = trim((string) ($_POST['content'] ?? ''));
                $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
                $status = (string) ($_POST['status'] ?? 'draft');
                $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-'));
                if (!in_array($action, ['create','update'], true) || strlen($title) < 3 || strlen($title) > 180 || strlen($summary) < 5 || strlen($summary) > 255 || strlen($content) < 20 || !in_array($status, ['draft','published'], true)) {
                    $error = 'Periksa judul, ringkasan, isi, dan status artikel.';
                } elseif ($action === 'create') {
                    $statement = $pdo->prepare('INSERT INTO health_articles (category_id,author_id,title,slug,summary,content,status,published_at) VALUES (?,?,?,?,?,?,?,IF(?="published",NOW(),NULL))');
                    $statement->execute([$categoryId ?: null,(int)current_user()['id'],$title,$slug,$summary,$content,$status,$status]);
                    log_activity($pdo, 'create_health_article', 'health_article', (int)$pdo->lastInsertId());
                    $message = 'Artikel tersimpan.';
                } elseif ($id && $id > 0) {
                    $statement = $pdo->prepare('UPDATE health_articles SET category_id=?,title=?,slug=?,summary=?,content=?,status=?,published_at=IF(?="published",COALESCE(published_at,NOW()),NULL),updated_at=CURRENT_TIMESTAMP WHERE id=?');
                    $statement->execute([$categoryId ?: null,$title,$slug,$summary,$content,$status,$status,$id]);
                    log_activity($pdo, 'update_health_article', 'health_article', $id);
                    $message = 'Artikel diperbarui.';
                } else {
                    $error = 'Artikel yang dipilih tidak valid.';
                }
            }
        } catch (PDOException $exception) {
            $error = 'Artikel gagal disimpan. Pastikan slug/judul belum digunakan.';
        }
    }
}
$categories = $pdo ? $pdo->query('SELECT id,name FROM article_categories ORDER BY name')->fetchAll() : [];
$articles = $pdo ? $pdo->query('SELECT ha.id,ha.title,ha.slug,ha.summary,ha.content,ha.category_id,ha.status,ac.name AS category FROM health_articles ha LEFT JOIN article_categories ac ON ac.id=ha.category_id ORDER BY ha.created_at DESC')->fetchAll() : [];
$dashboardRole='admin';
$activePage='articles';
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Wellness Library | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body><div class="dashboard-shell"><?php require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?><main class="dashboard-main">
<header class="dashboard-head"><div><span class="eyebrow">Admin Studio · Content</span><h1>Wellness Library</h1></div></header>
<?php if($message):?><div class="form-success" role="status"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="form-alert" role="alert"><?=e($error)?></div><?php endif;?>
<section class="panel-grid">
<article class="panel"><h2>Tulis artikel</h2><form method="post" class="auth-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><label>Judul<input name="title" maxlength="180" required></label><label>Kategori<select name="category_id"><option value="">Pilih kategori</option><?php foreach($categories as $category):?><option value="<?= (int)$category['id']?>"><?=e($category['name'])?></option><?php endforeach;?></select></label><label>Ringkasan<textarea name="summary" rows="2" maxlength="255" required></textarea></label><label>Isi artikel<textarea name="content" rows="8" minlength="20" required></textarea></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published">Terbitkan</option></select></label><button class="button" type="submit">Simpan artikel</button></form></article>
<article class="panel"><h2>Konten terkini</h2><?php if(!$articles):?><div class="empty-state">Belum ada artikel.</div><?php else:?><div class="article-admin-list"><?php foreach($articles as $article):?><details class="article-admin-item"><summary><span><strong><?=e($article['title'])?></strong><small><?=e($article['category']??'Tanpa kategori')?> · <?=e($article['status'])?></small></span><span class="text-button">Edit</span></summary><form method="post" class="auth-form compact-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$article['id']?>"><label>Judul<input name="title" value="<?=e($article['title'])?>" maxlength="180" required></label><label>Kategori<select name="category_id"><option value="">Pilih kategori</option><?php foreach($categories as $category):?><option value="<?= (int)$category['id']?>" <?= (int)$article['category_id']===(int)$category['id']?'selected':''?>><?=e($category['name'])?></option><?php endforeach;?></select></label><label>Ringkasan<textarea name="summary" maxlength="255" required><?=e($article['summary'])?></textarea></label><label>Isi artikel<textarea name="content" rows="5" required><?=e($article['content'])?></textarea></label><label>Status<select name="status"><option value="draft" <?=$article['status']==='draft'?'selected':''?>>Draft</option><option value="published" <?=$article['status']==='published'?'selected':''?>>Terbitkan</option></select></label><button class="button button-small" type="submit">Simpan perubahan</button></form><form method="post" class="delete-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$article['id']?>"><button type="submit" class="text-button danger-text" data-confirm="Hapus artikel ini dari Wellness Library?">Hapus artikel</button></form></details><?php endforeach;?></div><?php endif;?></article>
</section></main></div></body></html>

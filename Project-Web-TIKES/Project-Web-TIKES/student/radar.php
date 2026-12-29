<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('student');

$userId = (int) current_user()['id'];
$message = null;
$error = null;
$categories = ['Toilet tidak bersih', 'Sampah menumpuk', 'Saluran air tersumbat', 'Genangan air', 'Masalah air bersih', 'Kebersihan lingkungan kos', 'Lainnya'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!csrf_validate()) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } else {
        $category = trim((string) ($_POST['category'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $location = trim((string) ($_POST['location_description'] ?? ''));
        $latitudeRaw = trim((string) ($_POST['latitude'] ?? ''));
        $longitudeRaw = trim((string) ($_POST['longitude'] ?? ''));
        $latitude = $latitudeRaw === '' ? null : filter_var($latitudeRaw, FILTER_VALIDATE_FLOAT);
        $longitude = $longitudeRaw === '' ? null : filter_var($longitudeRaw, FILTER_VALIDATE_FLOAT);
        $photoPath = null;
        $uploadPath = null;

        if (!in_array($category, $categories, true) || strlen($description) < 10 || strlen($description) > 4000 || strlen($location) > 255) {
            $error = 'Pilih kategori, tulis deskripsi minimal 10 karakter, dan periksa lokasi.';
        } elseif (($latitudeRaw !== '' && ($latitude === false || $latitude < -90 || $latitude > 90))
            || ($longitudeRaw !== '' && ($longitude === false || $longitude < -180 || $longitude > 180))
            || (($latitude === null) !== ($longitude === null))) {
            $error = 'Koordinat harus valid dan lintang/bujur diisi berpasangan.';
        } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['photo'];
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > 5 * 1024 * 1024) {
                $error = 'Foto tidak valid atau melebihi batas 5 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extensions[$mime])) {
                    $error = 'Format foto yang didukung: JPEG, PNG, atau WebP.';
                } else {
                    $privateDirectory = dirname(__DIR__) . '/storage/app/private/reports';
                    if (!is_dir($privateDirectory) && !mkdir($privateDirectory, 0750, true) && !is_dir($privateDirectory)) {
                        $error = 'Penyimpanan foto tidak tersedia.';
                    } else {
                        $fileName = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
                        $uploadPath = $privateDirectory . '/' . $fileName;
                        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                            $error = 'Foto gagal disimpan.';
                        } else {
                            $photoPath = $fileName;
                        }
                    }
                }
            }
        }

        if (!$error) {
            try {
                $statement = $pdo->prepare(
                    'INSERT INTO health_reports (user_id,category,description,photo_path,latitude,longitude,location_description,report_date)
                     VALUES (?,?,?,?,?,?,?,CURDATE())'
                );
                $statement->execute([$userId, $category, $description, $photoPath, $latitude, $longitude, $location ?: null]);
                log_activity($pdo, 'create_health_report', 'health_report', (int) $pdo->lastInsertId());
                $message = 'Laporan terkirim. Status awal: pending.';
            } catch (PDOException $exception) {
                if ($uploadPath && is_file($uploadPath)) {
                    unlink($uploadPath);
                }
                $error = 'Laporan gagal disimpan. Coba lagi.';
            }
        }
    }
}

$statement = $pdo ? $pdo->prepare('SELECT id,category,description,location_description,latitude,longitude,report_date,status,photo_path FROM health_reports WHERE user_id=? ORDER BY created_at DESC LIMIT 50') : null;
if ($statement) {
    $statement->execute([$userId]);
    $reports = $statement->fetchAll();
} else {
    $reports = [];
}
$mapReports = array_values(array_filter(array_map(static function (array $report): array|null {
    if ($report['latitude'] === null || $report['longitude'] === null) {
        return null;
    }
    return [
        'lat' => (float) $report['latitude'],
        'lng' => (float) $report['longitude'],
        'category' => $report['category'],
        'status' => $report['status'],
    ];
}, $reports)));
$dashboardRole = 'student';
$activePage = 'radar';
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Campus Health Radar | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""></head>
<body>
<div class="dashboard-shell">
  <?php require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?>
  <main class="dashboard-main">
    <header class="dashboard-head"><div><span class="eyebrow">Campus & living environment</span><h1>Campus Health Radar</h1><p class="form-hint">Laporkan kondisi lingkungan untuk membantu proses tindak lanjut.</p></div></header>
    <?php if ($message): ?><div class="form-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <section class="panel-grid">
      <article class="panel"><h2>Buat laporan lingkungan</h2><form method="post" enctype="multipart/form-data" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Kategori<select name="category" required><option value="">Pilih kategori</option><?php foreach ($categories as $category): ?><option><?= e($category) ?></option><?php endforeach; ?></select></label>
        <label>Deskripsi<textarea name="description" rows="4" minlength="10" maxlength="4000" required></textarea></label>
        <label>Lokasi<input type="text" name="location_description" maxlength="255" placeholder="Gedung, area, atau lingkungan kos"></label>
        <div class="form-grid-two"><label>Latitude<input type="number" step="any" min="-90" max="90" name="latitude"></label><label>Longitude<input type="number" step="any" min="-180" max="180" name="longitude"></label></div>
        <button class="button button-ghost button-small" type="button" data-geolocate>Gunakan lokasi perangkat</button>
        <label>Foto (JPEG, PNG, WebP · maks. 5 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <button class="button" type="submit">Kirim laporan</button>
      </form></article>
      <article class="panel"><div class="panel-heading-row"><div><h2>Peta laporanmu</h2><p class="form-hint">Hanya laporan milik akun ini yang tampil.</p></div><label class="sr-only" for="map-category-filter">Filter kategori peta</label><select class="map-filter" id="map-category-filter" data-map-filter><option value="">Semua kategori</option><?php foreach($categories as $category):?><option value="<?=e($category)?>"><?=e($category)?></option><?php endforeach;?></select></div><div id="campus-map" class="campus-map" data-report-map aria-label="Peta koordinat laporan lingkungan"></div><div class="map-fallback" data-map-fallback hidden>Peta interaktif tidak tersedia saat ini. Daftar laporan tetap dapat digunakan.</div></article>
    </section>
    <section class="panel" style="margin-top:14px"><h2>Riwayat dan status</h2>
      <?php if (!$reports): ?><div class="empty-state">Belum ada laporan. Lokasi dan deskripsi laporan akan tersedia di sini setelah dikirim.</div>
      <?php else: ?><div class="table-scroll"><table class="data-table"><thead><tr><th>Kategori</th><th>Lokasi</th><th>Tanggal</th><th>Status</th><th>Foto</th></tr></thead><tbody><?php foreach ($reports as $report): ?><tr><td><?= e($report['category']) ?></td><td><?= e($report['location_description'] ?: 'Tidak ditentukan') ?></td><td><?= e($report['report_date']) ?></td><td><span class="status-pill <?= e($report['status']) ?>"><?= e(str_replace('_',' ',$report['status'])) ?></span></td><td><?php if ($report['photo_path']): ?><a class="text-button" href="report-photo.php?id=<?= (int)$report['id'] ?>" target="_blank" rel="noopener">Lihat foto</a><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
  </main>
</div>
<script type="application/json" id="report-map-data"><?= json_encode($mapReports, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="../assets/js/campus-radar.js" defer></script>
</body>
</html>

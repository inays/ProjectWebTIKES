<?php

declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$articleCount = 0;
$challengeCount = 0;
if ($pdo) {
    $articleCount = (int) $pdo->query("SELECT COUNT(*) FROM health_articles WHERE status='published'")->fetchColumn();
    $challengeCount = (int) $pdo->query("SELECT COUNT(*) FROM challenges WHERE status='active'")->fetchColumn();
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CampusWell | Student Wellness Intelligence</title>
  <meta name="description" content="Platform kesehatan dan kesejahteraan mahasiswa Indonesia.">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <nav class="landing-nav" aria-label="Navigasi utama">
    <a class="brand" href="index.php" aria-label="CampusWell beranda">
      <span class="brand-mark">CW</span><span>CAMPUS<b>WELL</b></span>
    </a>
    <button class="nav-toggle" type="button" data-nav-toggle aria-controls="public-navigation" aria-expanded="false" aria-label="Buka navigasi">
      <span></span><span></span><span></span>
    </button>
    <div class="nav-links" id="public-navigation">
      <a href="#features">Fitur</a>
      <a href="#privacy">Privasi</a>
      <?php if (current_user()): ?>
        <a class="button button-small" href="<?= current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php' ?>">Dashboard</a>
      <?php else: ?>
        <a href="login.php">Masuk</a>
        <a class="button button-small" href="register.php">Daftar gratis</a>
      <?php endif; ?>
    </div>
  </nav>

  <main>
    <section class="hero">
      <div class="hero-copy">
        <span class="eyebrow">Student Health &amp; Wellness Intelligence</span>
        <h1>Wujudkan kebiasaan sehat, <span>pahami dirimu.</span></h1>
        <p>CampusWell membantu mahasiswa memantau tidur, aktivitas, nutrisi, mood, dan keseimbangan digital dalam satu dashboard privat.</p>
        <div class="hero-actions">
          <?php if (current_user()): ?>
            <a class="button" href="<?= current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php' ?>">Buka dashboard</a>
          <?php else: ?>
            <a class="button" href="register.php">Mulai check-in</a>
            <a class="button button-ghost" href="login.php">Saya sudah punya akun</a>
          <?php endif; ?>
        </div>
        <?php if (isset($databaseError)): ?>
          <p class="setup-alert"><?= e($databaseError) ?></p>
        <?php endif; ?>
      </div>
      <div class="hero-visual" aria-label="Ilustrasi dashboard wellness">
        <div class="hero-blob hero-blob-one"></div>
        <div class="hero-blob hero-blob-two"></div>
        <div class="wellness-scene scene-universe" data-wellness-scene="universe" role="img" aria-label="Planet wellness 3D bergerak dengan orbit dan satelit pastel">
          <div class="scene-fallback" aria-hidden="true">
            <span class="fallback-planet"></span><span class="fallback-orbit"></span><span class="fallback-moon"></span>
          </div>
          <div class="scene-caption"><span class="scene-caption-mark" aria-hidden="true">✦</span><div><strong>Ruang wellness-mu</strong><small>Explore your own rhythm</small></div></div>
          <span class="scene-tag">YOUR WELLNESS UNIVERSE</span>
        </div>
      </div>
    </section>

    <section class="feature-section" id="features">
      <div class="section-heading"><span class="eyebrow">Ruang untuk bertumbuh</span><h2>Wellness yang menyatu dengan keseharianmu</h2><p>Kenali kebiasaan secara bertahap lewat alat yang sederhana, personal, dan mudah digunakan.</p></div>
      <div class="feature-strip">
        <article><span class="feature-icon lavender" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span><h3>Daily Check-in</h3><p>Catat kebiasaan harian dan lihat kembali perkembangannya.</p></article>
        <article><span class="feature-icon mint" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg></span><h3>MindSpace</h3><p>Ruang refleksi pribadi untuk mengenali mood dan stres.</p></article>
        <article><span class="feature-icon peach" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 22V4m0 1c6-4 10 4 16 0v12c-6 4-10-4-16 0"/></svg></span><h3>Wellness Challenges</h3><p>Bangun rutinitas kecil bersama tantangan yang terarah.</p></article>
        <article><span class="feature-icon sky" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span><h3>Campus Action</h3><p>Bantu wujudkan lingkungan kampus dan hunian yang lebih sehat.</p></article>
      </div>
    </section>

    <section class="how-section">
      <div class="section-heading"><span class="eyebrow">Mulai dengan ringan</span><h2>Tiga langkah menuju kebiasaan lebih sadar</h2></div>
      <div class="steps-grid">
        <article class="step-card"><span class="step-number">01</span><h3>Catat apa adanya</h3><p>Mulai dari check-in singkat. Tidak perlu mengejar angka sempurna.</p></article>
        <article class="step-card"><span class="step-number">02</span><h3>Amati polanya</h3><p>Lihat catatanmu dari waktu ke waktu untuk mengenali ritme pribadi.</p></article>
        <article class="step-card"><span class="step-number">03</span><h3>Pilih langkah kecil</h3><p>Gunakan insight sebagai dukungan edukatif, bukan diagnosis medis.</p></article>
      </div>
    </section>

    <section class="privacy-section" id="privacy">
      <div><span class="eyebrow">Privasi adalah bagian dari wellness</span><h2>Ruang personalmu tetap menjadi milikmu.</h2></div>
      <div><p>Jurnal pribadi dan detail mood hanya dapat diakses oleh pemilik akun. Administrator mengelola platform tanpa membaca jurnal pribadi atau catatan kesehatan individual.</p><p class="privacy-note">Statistik komunitas hanya ditampilkan secara agregat ketika jumlah responden mencukupi. CampusWell bukan layanan diagnosis atau pengganti konsultasi profesional.</p></div>
    </section>
  </main>
  <footer class="site-footer"><div class="footer-inner"><a class="brand" href="index.php"><span class="brand-mark">CW</span><span>CAMPUS<b>WELL</b></span></a><span>Menemani mahasiswa membangun kebiasaan sehat, satu langkah kecil.</span><span>© <?= date('Y') ?> CampusWell</span></div></footer>
  <script src="assets/js/app.js" defer></script>
  <script type="module" src="assets/js/wellness-3d.js"></script>
</body>
</html>

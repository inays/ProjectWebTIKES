<?php

declare(strict_types=1);

$dashboardLinks = $dashboardRole === 'admin'
    ? [
        'dashboard' => ['Overview', 'dashboard.php', 'grid'],
        'users' => ['Pengguna', 'users.php', 'users'],
        'universities' => ['Universitas', 'universities.php', 'school'],
        'articles' => ['Wellness Library', 'articles.php', 'book'],
        'challenges' => ['Wellness Quest', 'challenges.php', 'flag'],
        'reports' => ['Campus Radar', 'reports.php', 'pin'],
        'community' => ['Community Insights', 'community.php', 'chart'],
        'audit' => ['Audit Log', 'audit.php', 'list'],
        'settings' => ['Settings', 'settings.php', 'settings'],
    ]
    : [
        'dashboard' => ['Dashboard', 'dashboard.php', 'grid'],
        'twin' => ['My Wellness Twin', 'twin.php', 'twin'],
        'planet' => ['Wellness Planet', 'planet.php', 'planet'],
        'patterns' => ['Life Patterns', 'patterns.php', 'chart'],
        'insights' => ['Habit Intelligence', 'insights.php', 'spark'],
        'quests' => ['Wellness Quest', 'quests.php', 'flag'],
        'radar' => ['Campus Health Radar', 'radar.php', 'pin'],
        'library' => ['Wellness Library', 'library.php', 'book'],
        'checkin' => ['Daily Check-in', 'checkin.php', 'check'],
        'mindspace' => ['MindSpace', 'mindspace.php', 'heart'],
        'sleep' => ['Sleep Analytics', 'sleep.php', 'moon'],
        'digital' => ['Digital Balance', 'digital.php', 'screen'],
        'activity' => ['Activity Tracker', 'activity.php', 'activity'],
        'nutrition' => ['NutriBudget', 'nutrition.php', 'meal'],
        'profile' => ['Profile & Settings', 'profile.php', 'settings'],
    ];

$dashboardIcons = [
    'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'check' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
    'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/>',
    'flag' => '<path d="M4 22V4m0 1c6-4 10 4 16 0v12c-6 4-10-4-16 0"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'book' => '<path d="M12 7v14"/><path d="M3 18V5a2 2 0 0 1 2-2h4a3 3 0 0 1 3 3 3 3 0 0 1 3-3h4a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2h-4a3 3 0 0 0-3 2 3 3 0 0 0-3-2H5a2 2 0 0 1-2-2Z"/>',
    'pin' => '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
    'school' => '<path d="m22 10-10-5L2 10l10 5 10-5Z"/><path d="M6 12v5c3.5 3 8.5 3 12 0v-5M22 10v6"/>',
    'chart' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/>',
    'list' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
    'twin' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/><path d="M19 8v4M17 10h4"/>',
    'planet' => '<circle cx="12" cy="12" r="8"/><path d="M4.5 9.5c2.5 1 5 .8 7.5-.5s5-1.5 7.5-.5M8 19c.5-2 2-3.5 4-4.5s4-2.5 4.5-4.5"/>',
    'spark' => '<path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-2-5.8L4 11l6-2.2L12 3Z"/><path d="m19 14 1 2.5 2 1-2 1L19 21l-1-2.5-2-1 2-1 1-2.5Z"/>',
    'moon' => '<path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"/>',
    'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.8.2l-.2.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.5-1h-.2a1.7 1.7 0 0 0-1.8.9l-.1.2-3-1.7.1-.2a1.7 1.7 0 0 0-.2-1.8l-.1-.2v-3.4l.2-.1a1.7 1.7 0 0 0 1-1.5v-.2a1.7 1.7 0 0 0-.9-1.8l-.2-.1 1.7-3 .2.1a1.7 1.7 0 0 0 1.8-.2l.2-.1h3.4l.1.2a1.7 1.7 0 0 0 1.5 1h.2a1.7 1.7 0 0 0 1.8-.9l.1-.2 3 1.7-.1.2a1.7 1.7 0 0 0 .2 1.8l.1.2v3.4l-.2.1a1.7 1.7 0 0 0-.6.7Z"/>',
    'screen' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
    'meal' => '<path d="M3 2v7a3 3 0 0 0 3 3v10M6 2v6M9 2v6M15 14a4 4 0 0 0 4-4V2c-2 2-4 5-4 8v12"/>',
];
$hasFeatured3dScene = $dashboardRole === 'student' && in_array($activePage, ['dashboard', 'twin', 'planet'], true);
?>
<?php if (!$hasFeatured3dScene): ?>
<div class="wellness-scene ambient-3d-scene" data-wellness-scene="ambient" aria-hidden="true"><div class="scene-fallback"><span class="fallback-planet"></span><span class="fallback-orbit"></span><span class="fallback-moon"></span></div></div>
<?php endif; ?>
<aside class="sidebar">
  <a class="brand" href="../index.php" aria-label="CampusWell beranda"><span class="brand-mark">CW</span><span>CAMPUS<b>WELL</b></span></a>
  <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-expanded="true"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg><span>Collapse menu</span></button>
  <nav class="side-nav" aria-label="<?= $dashboardRole === 'admin' ? 'Navigasi admin' : 'Navigasi mahasiswa' ?>">
    <?php foreach ($dashboardLinks as $key => [$label, $href, $icon]): ?>
      <a href="<?= e($href) ?>" class="<?= $activePage === $key ? 'active' : '' ?>" aria-label="<?= e($label) ?>" <?= $activePage === $key ? 'aria-current="page"' : '' ?>><svg aria-hidden="true" viewBox="0 0 24 24"><?= $dashboardIcons[$icon] ?></svg><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-user"><strong><?= e(current_user()['name']) ?></strong><span><?= $dashboardRole === 'admin' ? 'Administrator' : 'Student account' ?></span><a class="signout-link" href="../logout.php"><svg aria-hidden="true" viewBox="0 0 24 24"><?= $dashboardIcons['logout'] ?></svg><span>Keluar</span></a></div>
</aside>
<script src="../assets/js/app.js" defer></script>
<?php if (!$hasFeatured3dScene): ?><script type="module" src="../assets/js/wellness-3d.js"></script><?php endif; ?>

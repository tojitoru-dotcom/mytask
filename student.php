<?php
require __DIR__ . '/config.php';
require_role('student');
$courses = db()->query('SELECT c.id,c.name,COUNT(s.id) total FROM courses c LEFT JOIN submissions s ON s.course_id=c.id AND s.user_id='.(int)current_user()['id'].' GROUP BY c.id ORDER BY c.id')->fetchAll();
$stmt = db()->prepare('SELECT s.*,c.name course_name FROM submissions s JOIN courses c ON c.id=s.course_id WHERE s.user_id=? ORDER BY s.updated_at DESC LIMIT 8');
$stmt->execute([current_user()['id']]);
$recent = $stmt->fetchAll();
$total = array_sum(array_column($courses,'total'));
$pageTitle = 'Dashboard Mahasiswa';
require __DIR__ . '/partials/header.php';
?>
<section class="hero"><h1>Halo, <?= e(current_user()['name']) ?>!</h1><p>Semua tugas kuliahmu bisa dikumpulkan dan dikelola dari satu tempat.</p></section>
<div class="stats">
  <div class="stat"><small>Mata kuliah</small><strong>8</strong></div>
  <div class="stat"><small>Tugas terkumpul</small><strong><?= (int)$total ?></strong></div>
  <div class="stat"><small>Status akun</small>s<strong style="font-size:20px">Aktif</strong></div>
</div>
<div class="section-head"><h2>Mata Kuliah</h2></div>
<div class="course-grid">
<?php foreach ($courses as $course): ?>
  <article class="course-card"><div><h3><?= e($course['name']) ?></h3><p><?= (int)$course['total'] ?> tugas dikumpulkan</p></div><a class="btn secondary" href="upload.php?course=<?= (int)$course['id'] ?>">Upload tugas</a></article>
<?php endforeach; ?>
</div>
<div class="section-head"><h2>Pengumpulan terbaru</h2><a href="my_submissions.php">Lihat semua</a></div>
<div class="table-wrap"><table><thead><tr><th>Mata kuliah</th><th>Nama tugas</th><th>Terakhir diperbarui</th><th>File</th></tr></thead><tbody>
<?php if (!$recent): ?><tr><td colspan="4" class="empty">Belum ada tugas yang dikumpulkan.</td></tr><?php endif; ?>
<?php foreach ($recent as $s): ?><tr><td><?= e($s['course_name']) ?></td><td><?= e($s['title']) ?></td><td><?= e(date('d/m/Y H:i',strtotime($s['updated_at']))) ?></td><td><a href="download.php?id=<?= (int)$s['id'] ?>">Unduh</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php
require __DIR__ . '/config.php';
require_role('lecturer');
$courses = db()->query('SELECT id,name FROM courses ORDER BY name')->fetchAll();
$courseFilter = (int)($_GET['course'] ?? 0);
$sql = 'SELECT s.*,u.name student_name,u.email,c.name course_name FROM submissions s JOIN users u ON u.id=s.user_id JOIN courses c ON c.id=s.course_id';
$params = [];
if ($courseFilter) { $sql .= ' WHERE s.course_id=?'; $params[] = $courseFilter; }
$sql .= ' ORDER BY s.submitted_at DESC';
$stmt = db()->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();
$total = (int)db()->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
$students = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$pageTitle = 'Dashboard Dosen';
require __DIR__ . '/partials/header.php';
?>
<section class="hero"><h1>Dashboard Dosen</h1><p>Pantau pengumpulan tugas mahasiswa berdasarkan mata kuliah.</p></section>
<div class="readonly-note"><span aria-hidden="true">◉</span><span><strong>Mode lihat saja.</strong> Akun dosen hanya dapat melihat daftar pengumpulan dan mengunduh berkas. Tidak tersedia fitur untuk menambah, mengubah, atau menghapus tugas.</span></div>
<div class="stats"><div class="stat"><small>Total pengumpulan</small><strong><?= $total ?></strong></div><div class="stat"><small>Akun mahasiswa</small><strong><?= $students ?></strong></div><div class="stat"><small>Mata kuliah</small><strong>8</strong></div></div>
<div class="section-head"><h2>Daftar pengumpulan</h2></div>
<form class="toolbar" method="get" style="margin-bottom:14px"><select name="course"><option value="0">Semua mata kuliah</option><?php foreach($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $courseFilter===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><button class="btn">Filter</button><a class="btn secondary" href="lecturer.php">Reset</a></form>
<div class="table-wrap"><table><thead><tr><th>Mahasiswa</th><th>Mata kuliah</th><th>Judul tugas</th><th>File</th><th>Waktu kumpul</th><th>Unduh</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada tugas yang dikumpulkan.</td></tr><?php endif; ?>
<?php foreach ($rows as $s): ?><tr><td><strong><?= e($s['student_name']) ?></strong><br><span class="muted"><?= e($s['email']) ?></span></td><td><?= e($s['course_name']) ?></td><td><?= e($s['title']) ?></td><td><?= e($s['original_name']) ?><br><span class="muted"><?= number_format($s['file_size']/1024,1) ?> KB</span></td><td><?= e(date('d/m/Y H:i',strtotime($s['submitted_at']))) ?></td><td><a class="btn small secondary" href="download.php?id=<?= (int)$s['id'] ?>">Unduh</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php
require __DIR__ . '/config.php';
require_role('student');
$stmt = db()->prepare('SELECT s.*,c.name course_name FROM submissions s JOIN courses c ON c.id=s.course_id WHERE s.user_id=? ORDER BY s.updated_at DESC');
$stmt->execute([current_user()['id']]);
$rows = $stmt->fetchAll();
$pageTitle = 'Tugas Saya';
require __DIR__ . '/partials/header.php';
?>
<div class="section-head"><div><h2>Semua tugas saya</h2><p class="muted">Daftar tugas yang sudah kamu kumpulkan.</p></div><a class="btn" href="student.php">Dashboard</a></div>
<div class="table-wrap"><table><thead><tr><th>Mata kuliah</th><th>Judul</th><th>Nama file</th><th>Diperbarui</th><th>Aksi</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada tugas.</td></tr><?php endif; ?>
<?php foreach ($rows as $s): ?><tr><td><?= e($s['course_name']) ?></td><td><?= e($s['title']) ?></td><td><?= e($s['original_name']) ?></td><td><?= e(date('d/m/Y H:i',strtotime($s['updated_at']))) ?></td><td><a href="download.php?id=<?= (int)$s['id'] ?>">Unduh</a> · <a href="upload.php?course=<?= (int)$s['course_id'] ?>&edit=<?= (int)$s['id'] ?>">Edit</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

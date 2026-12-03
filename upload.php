<?php
require __DIR__ . '/config.php';
require_role('student');

$courseId = (int)($_GET['course'] ?? $_POST['course_id'] ?? 0);
$courseStmt = db()->prepare('SELECT id,name FROM courses WHERE id=?');
$courseStmt->execute([$courseId]);
$course = $courseStmt->fetch();
if (!$course) { flash('Mata kuliah tidak ditemukan.','error'); redirect('student.php'); }

$submissionId = (int)($_GET['edit'] ?? 0);
$existing = null;
if ($submissionId) {
    $stmt = db()->prepare('SELECT * FROM submissions WHERE id=? AND user_id=?');
    $stmt->execute([$submissionId,current_user()['id']]);
    $existing = $stmt->fetch();
    if (!$existing || (int)$existing['course_id'] !== $courseId) exit('Tugas tidak ditemukan.');
}
$error = '';
$allowed = [
 'pdf'=>['application/pdf'],
 'doc'=>['application/msword','application/octet-stream'],
 'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
 'ppt'=>['application/vnd.ms-powerpoint','application/octet-stream'],
 'pptx'=>['application/vnd.openxmlformats-officedocument.presentationml.presentation','application/zip'],
 'xls'=>['application/vnd.ms-excel','application/octet-stream'],
 'xlsx'=>['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip'],
 'zip'=>['application/zip','application/x-zip-compressed','application/octet-stream'],
 'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'png'=>['image/png']
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($title === '' || mb_strlen($title) > 180) $error = 'Judul tugas wajib diisi (maksimal 180 karakter).';
    $newFile = isset($_FILES['assignment']) && $_FILES['assignment']['error'] !== UPLOAD_ERR_NO_FILE;
    $fileData = null;
    if (!$error && $newFile) {
        $f = $_FILES['assignment'];
        if ($f['error'] !== UPLOAD_ERR_OK) $error = 'Upload gagal. Coba pilih file kembali.';
        elseif ($f['size'] > MAX_UPLOAD_BYTES) $error = 'Ukuran file maksimal 10 MB.';
        else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset($allowed[$ext]) || !in_array($mime,$allowed[$ext],true)) $error = 'Format file tidak diizinkan atau tipe file tidak cocok.';
            else $fileData = ['tmp'=>$f['tmp_name'],'name'=>basename($f['name']),'ext'=>$ext,'mime'=>$mime,'size'=>(int)$f['size']];
        }
    } elseif (!$error && !$existing) $error = 'Pilih file tugas terlebih dahulu.';

    if (!$error) {
        $uploadDir = __DIR__ . '/storage/uploads';
        if (!is_dir($uploadDir)) mkdir($uploadDir,0700,true);
        $pdo = db();
        if ($existing) {
            if ($fileData) {
                $stored = bin2hex(random_bytes(18)).'.'.$fileData['ext'];
                if (!move_uploaded_file($fileData['tmp'],$uploadDir.'/'.$stored)) $error = 'File tidak dapat disimpan.';
                else {
                    $stmt = $pdo->prepare('UPDATE submissions SET title=?,description=?,original_name=?,stored_name=?,mime_type=?,file_size=? WHERE id=? AND user_id=?');
                    $stmt->execute([$title,$description,$fileData['name'],$stored,$fileData['mime'],$fileData['size'],$submissionId,current_user()['id']]);
                    if (!empty($existing['stored_name']) && is_file($uploadDir.'/'.$existing['stored_name'])) @unlink($uploadDir.'/'.$existing['stored_name']);
                }
            } else {
                $stmt = $pdo->prepare('UPDATE submissions SET title=?,description=? WHERE id=? AND user_id=?');
                $stmt->execute([$title,$description,$submissionId,current_user()['id']]);
            }
        } else {
            $stored = bin2hex(random_bytes(18)).'.'.$fileData['ext'];
            if (!move_uploaded_file($fileData['tmp'],$uploadDir.'/'.$stored)) $error = 'File tidak dapat disimpan.';
            else {
                $stmt = $pdo->prepare('INSERT INTO submissions(user_id,course_id,title,description,original_name,stored_name,mime_type,file_size) VALUES(?,?,?,?,?,?,?,?)');
                $stmt->execute([current_user()['id'],$courseId,$title,$description,$fileData['name'],$stored,$fileData['mime'],$fileData['size']]);
            }
        }
        if (!$error) { flash('Tugas berhasil disimpan.'); redirect('my_submissions.php'); }
    }
}
$pageTitle = $existing ? 'Edit Tugas' : 'Upload Tugas';
require __DIR__ . '/partials/header.php';
?>
<div class="section-head"><div><h2><?= $existing ? 'Perbarui tugas' : 'Upload tugas' ?></h2><p class="muted"><?= e($course['name']) ?></p></div><a href="student.php">← Dashboard</a></div>
<section class="panel">
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="course_id" value="<?= (int)$courseId ?>">
<div class="field"><label>Judul tugas</label><input name="title" maxlength="180" required value="<?= e($existing['title'] ?? ($_POST['title'] ?? '')) ?>" placeholder="Contoh: Praktikum Pertemuan 3"></div>
<div class="field"><label>Keterangan (opsional)</label><textarea name="description" placeholder="Tambahkan keterangan tugas..."><?= e($existing['description'] ?? ($_POST['description'] ?? '')) ?></textarea></div>
<div class="field"><label>File tugas <?= $existing ? '(kosongkan jika tidak ingin mengganti file)' : '' ?></label><input type="file" name="assignment" <?= $existing ? '' : 'required' ?> accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.jpg,.jpeg,.png"><span class="file-note">Maksimal 10 MB. Format: PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, ZIP, JPG, PNG.</span>
<?php if ($existing): ?><span class="file-note">File saat ini: <?= e($existing['original_name']) ?></span><?php endif; ?></div>
<button class="btn"><?= $existing ? 'Simpan perubahan' : 'Kumpulkan tugas' ?></button>
</form></section>
<?php require __DIR__ . '/partials/footer.php'; ?>

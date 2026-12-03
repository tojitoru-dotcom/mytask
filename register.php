<?php
require __DIR__ . '/config.php';
http_response_code(403);
$pageTitle = 'Pendaftaran Ditutup';
require __DIR__ . '/partials/header.php';
?>
<section class="auth-wrap"><div class="auth-card">
  <h1>Pendaftaran ditutup</h1>
  <p class="muted">MyTask ini hanya digunakan oleh satu akun mahasiswa yang dibuat oleh pengelola website. Silakan masuk menggunakan akun yang sudah disiapkan.</p>
  <a class="btn" style="width:100%" href="login.php">Kembali ke login</a>
</div></section>
<?php require __DIR__ . '/partials/footer.php'; ?>

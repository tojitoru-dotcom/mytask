<?php
require __DIR__ . '/config.php';
if (!is_logged_in()) redirect('login.php');
$user = current_user();
redirect($user['role'] === 'lecturer' ? 'lecturer.php' : 'student.php');

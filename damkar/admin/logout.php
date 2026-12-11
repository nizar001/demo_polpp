<?php
require __DIR__ . '/../includes/bootstrap.php';
if (auto_login_aktif()) redirect(url('admin/'));
if (is_logged()) logout();
session_start(); flash('Anda telah keluar.', 'ok');
redirect(url('admin/login.php'));

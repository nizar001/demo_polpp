<?php
declare(strict_types=1);
/* Survei kepuasan masyarakat diisi lewat Google Form. Tautannya ada di portal/fitur.php. */
require __DIR__ . '/portal/bootstrap.php';
require_once __DIR__ . '/portal/fitur.php';
header('Location: ' . SURVEI_FORM_URL, true, 302);
exit;

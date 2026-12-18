<?php
require_once __DIR__ . '/../src/portal_layout.php';
$db = mulai_portal();
$viewer = user_aktif($db);
wajib_peran($viewer, 'hrd');
$pengujianSimulator = false;
require __DIR__ . '/../src/tampilan_pengujian.php';

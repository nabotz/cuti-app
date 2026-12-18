<?php
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function tampil_header(string $judul, string $aktif): void
{
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> · Sistem Persetujuan Cuti</title>
<link rel="stylesheet" href="assets/simulator.css?v=<?= filemtime(__DIR__ . '/../public/assets/simulator.css') ?>">
</head>
<body class="halaman-<?= e($aktif) ?>">
<header class="topbar">
  <div class="wrap topbar-in">
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <a class="brand" href="simulasi.php">Simulator Cuti</a>
    <nav aria-label="Navigasi utama">
      <a href="simulasi.php" <?= $aktif === 'pengajuan' ? 'aria-current="page"' : '' ?>>Pengajuan</a>
      <a href="simulasi-pengujian.php" <?= $aktif === 'pengujian' ? 'aria-current="page"' : '' ?>>Pengujian</a>
      <a href="index.php">Portal karyawan</a>
    </nav>
  </div>
</header>
<main class="wrap" id="main">
<?php
}

function tampil_footer(): void
{
    ?>
</main>
<footer class="wrap footer">Prototype UAS Implementasi dan Pengujian Sistem</footer>
</body>
</html>
<?php
}

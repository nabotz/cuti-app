<?php
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/portal_auth.php';

const NAMA_PERAN = ['karyawan' => 'Karyawan', 'atasan' => 'Atasan', 'hrd' => 'HRD'];
const STATUS_PENGAJUAN = ['menunggu' => 'Menunggu atasan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];

function portal_header(string $judul, ?array $user, string $aktif = 'utama'): void
{
    ?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | Persetujuan Cuti</title>
  <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/../public/assets/style.css') ?>">
</head>
<body class="portal <?= $aktif === 'pengujian' ? 'halaman-pengujian' : '' ?>">
<header class="topbar">
  <div class="wrap topbar-in portal-topbar">
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <a class="brand" href="index.php">Persetujuan Cuti</a>
    <?php if (!$user): ?>
      <nav aria-label="Versi aplikasi"><a href="simulasi.php">Simulator</a></nav>
    <?php endif; ?>
    <?php if ($user): ?>
      <nav aria-label="Navigasi utama">
        <?php if ($user['role'] === 'karyawan'): ?>
          <a href="index.php#pengajuan" aria-current="page">Pengajuan</a>
          <a href="index.php#riwayat">Riwayat</a>
        <?php elseif ($user['role'] === 'atasan'): ?>
          <a href="index.php#persetujuan" aria-current="page">Persetujuan</a>
          <a href="index.php#jadwal">Jadwal tim</a>
        <?php else: ?>
          <a href="index.php" <?= $aktif === 'utama' ? 'aria-current="page"' : '' ?>>Kepegawaian</a>
          <a href="pengujian.php" <?= $aktif === 'pengujian' ? 'aria-current="page"' : '' ?>>Pengujian</a>
        <?php endif; ?>
      </nav>
      <div class="akun">
        <span><?= e($user['nama']) ?><small><?= e(NAMA_PERAN[$user['role']]) ?></small></span>
        <form method="post" action="index.php">
          <?= csrf_input() ?>
          <button class="btn btn-secondary" name="aksi" value="keluar">Keluar</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</header>
<main class="wrap" id="main">
<?php
}

function portal_footer(): void
{
    ?>
</main>
<footer class="wrap footer">Sistem persetujuan cuti karyawan</footer>
</body>
</html>
<?php
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
}

function tanggal_tampil(string $date): string
{
    return (new DateTimeImmutable($date))->format('d/m/Y');
}

function rentang_tampil(array $p): string
{
    $mulai = tanggal_tampil($p['tgl_mulai']);
    return $p['tgl_mulai'] === $p['tgl_selesai'] ? $mulai : $mulai . ' – ' . tanggal_tampil($p['tgl_selesai']);
}

function status_portal(string $status): string
{
    return '<span class="status ' . e($status) . '">' . e(STATUS_PENGAJUAN[$status]) . '</span>';
}

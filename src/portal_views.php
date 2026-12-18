<?php

function tampil_login(string $error): void
{
    portal_header('Masuk', null);
    ?>
<div class="login-layout">
  <section class="login-panel">
    <h1>Masuk ke akun</h1>
    <p class="sub">Sistem pengajuan cuti karyawan.</p>
    <?php if (demo_publik()): ?>
      <p class="sub">Demo bersama untuk UAS. Gunakan data fiktif.</p>
    <?php endif; ?>
    <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="index.php" class="login-form">
      <?= csrf_input() ?>
      <label>Nama pengguna
        <input type="text" name="username" autocomplete="username" value="<?= e(post_teks('username')) ?>" required autofocus>
      </label>
      <label>Kata sandi
        <input type="password" name="password" autocomplete="current-password" required>
      </label>
      <button class="btn" name="aksi" value="masuk">Masuk</button>
    </form>
  </section>
  <details class="rincian demo-akun">
    <summary>Akun demo</summary>
    <dl class="detail">
      <dt>Karyawan</dt><dd>karyawan / karyawan2</dd>
      <dt>Atasan</dt><dd>atasan</dd>
      <dt>HRD</dt><dd>hrd</dd>
      <dt>Kata sandi</dt><dd>cuti12345</dd>
    </dl>
  </details>
</div>
<?php portal_footer();
}

function tampil_pesan(string $pesan, string $error): void
{
    if ($pesan): ?><p class="notice success" role="status"><?= e($pesan) ?></p><?php endif;
    if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif;
}

function tampil_riwayat(array $rows, array $user, string $judul, string $anchor): void
{
    $personal = $user['role'] === 'karyawan';
    ?>
<section id="<?= e($anchor) ?>" class="panel">
  <h2><?= e($judul) ?></h2>
  <?php if (!$rows): ?>
    <p class="muted">Belum ada pengajuan.</p>
  <?php else: ?>
    <div class="scroll" tabindex="0" role="region" aria-label="<?= e($judul) ?>">
      <table class="tbl portal-history">
        <thead><tr>
          <?php if (!$personal): ?><th>Karyawan</th><?php endif; ?>
          <th>Jenis cuti</th><th>Tanggal cuti</th><th>Lama</th><th>Alasan</th><th>Status</th><th>Keterangan</th>
          <?php if ($personal): ?><th>Tindakan</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $p): ?>
          <tr>
            <?php if (!$personal): ?><td><strong><?= e($p['nama']) ?></strong><small class="cell-note"><?= e($p['nik']) ?></small></td><?php endif; ?>
            <td><?= e($p['jenis']) ?></td>
            <td><?= e(rentang_tampil($p)) ?></td>
            <td class="nowrap"><?= e($p['durasi']) ?> hari</td>
            <td class="break-text"><?= e($p['alasan']) ?></td>
            <td><?= status_portal($p['status']) ?></td>
            <td class="break-text">
              <?= e($p['alasan_keputusan'] ?? 'Menunggu peninjauan atasan.') ?>
              <?php if ($p['catatan_atasan']): ?><small class="cell-note"><?= e($p['catatan_atasan']) ?></small><?php endif; ?>
              <?php if ($p['nama_surat'] && in_array($user['role'], ['karyawan', 'hrd'], true)): ?>
                <a class="cell-note" href="dokumen.php?id=<?= e($p['id']) ?>">Unduh surat dokter</a>
              <?php endif; ?>
            </td>
            <?php if ($personal): ?>
              <td>
                <?php if ($p['status'] === 'menunggu'): ?>
                  <form method="post" action="index.php" onsubmit="return confirm('Batalkan pengajuan ini?')">
                    <?= csrf_input() ?><input type="hidden" name="id" value="<?= e($p['id']) ?>">
                    <button class="btn-link" name="aksi" value="batalkan">Batalkan</button>
                  </form>
                <?php else: ?>–<?php endif; ?>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php
}

function tampil_karyawan(array $user, array $rows, string $pesan, string $error): void
{
    $jenis = post_teks('jenis') === 'Sakit' ? 'Sakit' : 'Tahunan';
    portal_header('Pengajuan cuti', $user);
    ?>
<header class="page-head employee-head">
  <div>
    <h1>Pengajuan cuti</h1>
    <p class="sub"><?= e($user['nama']) ?> · <?= e($user['nik']) ?> · <?= e($user['divisi']) ?></p>
  </div>
  <div class="saldo-ringkas"><span>Sisa cuti tahunan</span><strong><?= e($user['saldo']) ?> <small>hari kerja</small></strong></div>
</header>
<?php tampil_pesan($pesan, $error); ?>
<section class="employee-form-section" id="pengajuan">
  <div class="employee-form">
    <h2>Ajukan cuti</h2>
    <form method="post" action="index.php" <?= demo_publik() ? '' : 'enctype="multipart/form-data"' ?> id="form-portal">
      <?= csrf_input() ?>
      <fieldset class="jenis">
        <legend>Jenis cuti</legend>
        <label class="inline"><input type="radio" name="jenis" value="Tahunan" <?= $jenis === 'Tahunan' ? 'checked' : '' ?>> Cuti tahunan</label>
        <label class="inline"><input type="radio" name="jenis" value="Sakit" <?= $jenis === 'Sakit' ? 'checked' : '' ?>> Cuti sakit</label>
      </fieldset>
      <div class="row2">
        <label>Tanggal mulai
          <input type="date" name="tgl_mulai" value="<?= e(post_teks('tgl_mulai')) ?>" required>
        </label>
        <label>Tanggal selesai
          <input type="date" name="tgl_selesai" value="<?= e(post_teks('tgl_selesai')) ?>" required>
        </label>
      </div>
      <p class="duration-note" id="durasi-portal" aria-live="polite">Pilih tanggal untuk menghitung hari kerja.</p>
      <label>Alasan pengajuan
        <textarea name="alasan" maxlength="500" rows="4" required><?= e(post_teks('alasan')) ?></textarea>
      </label>
      <div class="dokumen-field" <?= $jenis !== 'Sakit' ? 'hidden' : '' ?>>
        <?php if (demo_publik()): ?>
          <label class="inline"><input type="checkbox" name="surat" value="contoh" <?= post_teks('surat') === 'contoh' ? 'checked' : '' ?>> Lampirkan contoh surat dokter</label>
        <?php else: ?>
          <label>Surat keterangan dokter
            <input type="file" name="surat" accept="application/pdf,image/jpeg,image/png">
          </label>
          <p class="field-hint">PDF, JPG atau PNG, maksimal 5 MB.</p>
        <?php endif; ?>
      </div>
      <button class="btn" name="aksi" value="buat">Kirim pengajuan</button>
    </form>
  </div>
  <aside class="employee-info">
    <h2>Informasi cuti</h2>
    <dl class="detail">
      <dt>Tanggal masuk</dt><dd><?= e(tanggal_tampil($user['tanggal_masuk'])) ?></dd>
      <dt>Masa kerja</dt><dd><?= masa_kerja($user['tanggal_masuk'], date('Y-m-d')) ?> bulan</dd>
      <dt>Atasan</dt><dd><?= e($user['nama_atasan'] ?? 'Belum ditetapkan') ?></dd>
    </dl>
    <h3>Ketentuan pengajuan</h3>
    <ul class="rules-list">
      <li>Cuti tahunan diajukan minimal tiga hari kerja sebelum tanggal mulai.</li>
      <li>Pengajuan cuti tahunan diproses oleh atasan. Saldo berkurang setelah persetujuan.</li>
      <li>Cuti sakit memerlukan surat dokter dan tidak mengurangi saldo tahunan.</li>
    </ul>
  </aside>
</section>
<?php tampil_riwayat($rows, $user, 'Riwayat pengajuan', 'riwayat'); ?>
<script>
(function () {
  const form = document.getElementById('form-portal');
  const mulai = form.elements.tgl_mulai;
  const selesai = form.elements.tgl_selesai;
  const durasi = document.getElementById('durasi-portal');
  function perbarui() {
    const sakit = form.elements.jenis.value === 'Sakit';
    form.querySelector('.dokumen-field').hidden = !sakit;
    form.elements.surat.disabled = !sakit;
    const a = new Date(mulai.value + 'T00:00:00Z');
    const b = new Date(selesai.value + 'T00:00:00Z');
    if (!mulai.value || !selesai.value) {
      durasi.textContent = 'Pilih tanggal untuk menghitung hari kerja.';
      return;
    }
    if (a > b || (b - a) / 86400000 > 366) {
      durasi.textContent = 'Pilih rentang tanggal yang valid.';
      return;
    }
    let jumlah = 0;
    for (let hari = new Date(a); hari <= b; hari.setUTCDate(hari.getUTCDate() + 1)) {
      if (hari.getUTCDay() !== 0 && hari.getUTCDay() !== 6) jumlah++;
    }
    durasi.textContent = 'Durasi pengajuan: ' + jumlah + ' hari kerja.';
  }
  form.addEventListener('change', perbarui);
  perbarui();
})();
</script>
<?php portal_footer();
}

function tampil_atasan(array $user, array $rows, string $pesan, string $error): void
{
    $menunggu = array_filter($rows, fn($p) => $p['status'] === 'menunggu');
    $diproses = array_filter($rows, fn($p) => $p['status'] !== 'menunggu');
    $jadwal = array_filter($rows, fn($p) => $p['status'] === 'disetujui' && $p['tgl_selesai'] >= date('Y-m-d'));
    usort($jadwal, fn($a, $b) => strcmp($a['tgl_mulai'], $b['tgl_mulai']));
    portal_header('Persetujuan cuti', $user);
    ?>
<header class="page-head"><h1>Persetujuan cuti</h1><p class="sub">Tim <?= e($user['divisi']) ?></p></header>
<?php tampil_pesan($pesan, $error); ?>
<section class="panel first-panel" id="persetujuan">
  <div class="panel-head"><h2>Menunggu persetujuan</h2><span class="section-meta"><?= count($menunggu) ?> pengajuan</span></div>
  <?php if (!$menunggu): ?><p class="muted">Tidak ada pengajuan yang menunggu.</p><?php endif; ?>
  <?php foreach ($menunggu as $p): ?>
    <article class="request-row">
      <div>
        <h3><?= e($p['nama']) ?> <span class="muted request-nik"><?= e($p['nik']) ?></span></h3>
        <p><?= e($p['jenis']) ?> · <?= e(rentang_tampil($p)) ?> · <?= e($p['durasi']) ?> hari kerja</p>
        <p class="request-reason"><?= e($p['alasan']) ?></p>
        <p class="muted">Diajukan <?= e(tanggal_tampil($p['dibuat'])) ?></p>
      </div>
      <form method="post" action="index.php">
        <?= csrf_input() ?><input type="hidden" name="id" value="<?= e($p['id']) ?>">
        <label>Catatan (opsional)<textarea name="catatan" maxlength="500" rows="2"></textarea></label>
        <div class="button-row">
          <button class="btn" name="aksi" value="setuju">Setujui</button>
          <button class="btn btn-secondary" name="aksi" value="tolak">Tolak</button>
        </div>
      </form>
    </article>
  <?php endforeach; ?>
</section>
<section class="panel" id="jadwal">
  <h2>Jadwal cuti tim</h2>
  <?php if (!$jadwal): ?><p class="muted">Belum ada jadwal cuti yang akan datang.</p><?php else: ?>
    <div class="scroll" tabindex="0" role="region" aria-label="Jadwal cuti tim"><table class="tbl jadwal-table">
      <thead><tr><th>Karyawan</th><th>Jenis cuti</th><th>Tanggal</th><th>Durasi</th></tr></thead>
      <tbody><?php foreach ($jadwal as $p): ?><tr><td><?= e($p['nama']) ?></td><td><?= e($p['jenis']) ?></td><td><?= e(rentang_tampil($p)) ?></td><td><?= e($p['durasi']) ?> hari</td></tr><?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</section>
<?php tampil_riwayat($diproses, $user, 'Riwayat keputusan tim', 'riwayat'); ?>
<?php portal_footer();
}

function tampil_hrd(PDO $db, array $user, array $rows, string $pesan, string $error): void
{
    $karyawan = $db->query("SELECT u.*, m.nama AS nama_atasan FROM users u LEFT JOIN users m ON m.id = u.manager_id WHERE u.role = 'karyawan' ORDER BY u.nama")->fetchAll();
    $audit = $db->query('SELECT a.*, u.nama FROM audit a JOIN users u ON u.id = a.aktor_id ORDER BY a.id DESC LIMIT 30')->fetchAll();
    portal_header('Kepegawaian', $user);
    ?>
<header class="page-head"><h1>Kepegawaian</h1><p class="sub">Data karyawan dan pengajuan cuti</p></header>
<?php tampil_pesan($pesan, $error); ?>
<section class="panel first-panel" id="karyawan">
  <h2>Data karyawan</h2>
  <div class="scroll" tabindex="0" role="region" aria-label="Data karyawan"><table class="tbl employees-table">
    <thead><tr><th>Karyawan</th><th>Divisi</th><th>Atasan</th><th>Tanggal masuk</th><th>Saldo (hari kerja)</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($karyawan as $k): $form = 'data-' . $k['id']; ?>
        <tr>
          <td><strong><?= e($k['nama']) ?></strong><small class="cell-note"><?= e($k['nik']) ?></small></td>
          <td><?= e($k['divisi']) ?></td><td><?= e($k['nama_atasan']) ?></td>
          <td><input type="date" form="<?= e($form) ?>" name="tanggal_masuk" value="<?= e($k['tanggal_masuk']) ?>" aria-label="Tanggal masuk <?= e($k['nama']) ?>" required></td>
          <td><input type="number" form="<?= e($form) ?>" name="saldo" value="<?= e($k['saldo']) ?>" min="0" max="365" aria-label="Saldo cuti <?= e($k['nama']) ?>" required></td>
          <td><form method="post" action="index.php" id="<?= e($form) ?>"><?= csrf_input() ?><input type="hidden" name="id" value="<?= e($k['id']) ?>"><button class="btn btn-secondary" name="aksi" value="ubah_karyawan">Simpan</button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php tampil_riwayat($rows, $user, 'Seluruh pengajuan', 'pengajuan'); ?>
<section class="panel" id="aktivitas">
  <h2>Aktivitas terakhir</h2>
  <?php if (!$audit): ?><p class="muted">Belum ada aktivitas.</p><?php else: ?>
    <div class="scroll" tabindex="0" role="region" aria-label="Aktivitas terakhir"><table class="tbl audit-table">
      <thead><tr><th>Waktu</th><th>Pengguna</th><th>Kegiatan</th><th>Rincian</th></tr></thead>
      <tbody><?php foreach ($audit as $a): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($a['waktu']))) ?></td><td><?= e($a['nama']) ?></td><td><?= e($a['kegiatan']) ?></td><td><?= e($a['rincian']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</section>
<?php portal_footer();
}

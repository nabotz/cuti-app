<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../src/portal_auth.php';
require_once __DIR__ . '/../src/layout.php';

session_name('CUTISIMULATOR');
session_set_cookie_params(opsi_cookie_cuti());
session_start();
header('Cache-Control: no-store');

$_SESSION['riwayat'] = $_SESSION['riwayat'] ?? [];
$hariIni = date('Y-m-d');
$old = [
    'nama' => '', 'jenis' => 'Tahunan', 'masa_kerja' => '', 'surat' => '',
    'sisa_cuti' => '', 'lama_cuti' => '', 'tgl_pengajuan' => $hariIni,
    'tgl_mulai' => '', 'bentrok' => 'tidak', 'atasan' => 'ya',
];
$errors = [];
$hasil = null;

function ambil_int(array $data, string $nama, int $min, int $max, string $label, array &$errors, bool $wajib = true): ?int
{
    $v = $data[$nama] ?? '';
    if ($v === '' && !$wajib) {
        return null;
    }
    if ($v === '' || filter_var($v, FILTER_VALIDATE_INT) === false) {
        $errors[$nama] = "$label wajib diisi dengan bilangan bulat.";
        return null;
    }
    $v = (int) $v;
    if ($v < $min || $v > $max) {
        $errors[$nama] = "$label harus di antara $min dan $max.";
        return null;
    }
    return $v;
}

function tanggal_valid(string $v): bool
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $v);
    return $d !== false && $d->format('Y-m-d') === $v;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksa_csrf();
    if (isset($_POST['hapus_riwayat'])) {
        $_SESSION['riwayat'] = [];
        header('Location: simulasi.php');
        exit;
    }
    foreach (array_keys($old) as $field) {
        if (array_key_exists($field, $_POST)) {
            $old[$field] = is_string($_POST[$field]) ? trim($_POST[$field]) : '';
        }
    }
    $old['surat'] = ($_POST['surat'] ?? '') === '1' ? '1' : '';

    $nama = $old['nama'];
    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors['nama'] = 'Nama karyawan wajib diisi (maksimal 100 karakter).';
    }
    $jenis = in_array($old['jenis'], ['Sakit', 'Tahunan'], true) ? $old['jenis'] : null;
    if ($jenis === null) {
        $errors['jenis'] = 'Pilih jenis cuti.';
    }
    $masa = ambil_int($old, 'masa_kerja', 0, 600, 'Masa kerja', $errors, $jenis === 'Tahunan');
    $lama = ambil_int($old, 'lama_cuti', 1, 365, 'Lama cuti', $errors);
    $sisa = ambil_int($old, 'sisa_cuti', 0, 365, 'Sisa cuti', $errors, $jenis === 'Tahunan');

    $surat = $jarak = $bentrok = $atasan = null;
    if ($jenis === 'Sakit') {
        $surat = $old['surat'] === '1';
    } elseif ($jenis === 'Tahunan') {
        if (!tanggal_valid($old['tgl_pengajuan'])) {
            $errors['tgl_pengajuan'] = 'Tanggal pengajuan tidak valid.';
        }
        if (!tanggal_valid($old['tgl_mulai'])) {
            $errors['tgl_mulai'] = 'Tanggal mulai cuti wajib diisi.';
        }
        if (!isset($errors['tgl_pengajuan']) && !isset($errors['tgl_mulai'])) {
            if ($old['tgl_mulai'] < $old['tgl_pengajuan']) {
                $errors['tgl_mulai'] = 'Tanggal mulai cuti tidak boleh sebelum tanggal pengajuan.';
            } else {
                $jarak = hitung_jarak_hari_kerja($old['tgl_pengajuan'], $old['tgl_mulai']);
            }
        }
        if (!isset($_POST['bentrok']) || !in_array($old['bentrok'], ['ya', 'tidak'], true)) {
            $errors['bentrok'] = 'Pilih kondisi jadwal tim.';
        }
        if (!isset($_POST['atasan']) || !in_array($old['atasan'], ['ya', 'tidak'], true)) {
            $errors['atasan'] = 'Pilih keputusan atasan.';
        }
        $bentrok = $old['bentrok'] === 'ya';
        $atasan = $old['atasan'] === 'ya';
    }

    if (!$errors) {
        $hasil = putuskan_cuti($masa, $jenis, $surat, $sisa, $lama, $jarak, $bentrok, $atasan);
        $hasil['nama'] = $nama;
        $hasil['jenis'] = $jenis;
        $hasil['lama'] = $lama;
        $hasil['sisa_awal'] = $sisa;
        $hasil['jarak'] = $jarak;
        $hasil['waktu'] = date('d/m/Y H:i');
        array_unshift($_SESSION['riwayat'], $hasil);
        $_SESSION['riwayat'] = array_slice($_SESSION['riwayat'], 0, 20);
    }
}

function err(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
}

tampil_header('Pengajuan Cuti', 'pengajuan');
?>
<header class="page-head">
  <h1>Simulator persetujuan cuti</h1>
  <p class="sub">Gunakan data fiktif untuk mencoba aturan cuti tahunan dan cuti sakit.</p>
</header>

<div class="grid">
  <section class="form-panel" aria-labelledby="form-title">
    <h2 id="form-title">Data pengajuan</h2>
    <form method="post" id="form-cuti" novalidate>
      <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
      <label>Nama karyawan
        <input type="text" name="nama" value="<?= e($old['nama']) ?>" maxlength="100">
      </label><?= err($errors, 'nama') ?>

      <fieldset class="jenis">
        <legend>Jenis cuti</legend>
        <label class="inline"><input type="radio" name="jenis" value="Tahunan" <?= $old['jenis'] === 'Tahunan' ? 'checked' : '' ?>> Cuti tahunan</label>
        <label class="inline"><input type="radio" name="jenis" value="Sakit" <?= $old['jenis'] === 'Sakit' ? 'checked' : '' ?>> Cuti sakit</label>
      </fieldset><?= err($errors, 'jenis') ?>

      <div class="row2">
        <div>
          <label>Masa kerja (bulan) <span class="optional khusus-sakit">opsional</span>
            <input type="number" name="masa_kerja" min="0" value="<?= e($old['masa_kerja']) ?>">
          </label><?= err($errors, 'masa_kerja') ?>
        </div>
        <div>
          <label>Lama cuti (hari kerja)
            <input type="number" name="lama_cuti" min="1" value="<?= e($old['lama_cuti']) ?>">
          </label><?= err($errors, 'lama_cuti') ?>
        </div>
      </div>

      <label>Sisa cuti tahunan (hari kerja) <span class="optional khusus-sakit">opsional</span>
        <input type="number" name="sisa_cuti" min="0" value="<?= e($old['sisa_cuti']) ?>">
      </label><?= err($errors, 'sisa_cuti') ?>

      <div class="khusus-sakit">
        <label class="inline cek"><input type="checkbox" name="surat" value="1" <?= $old['surat'] === '1' ? 'checked' : '' ?>> Surat keterangan dokter dilampirkan</label>
      </div>

      <div class="khusus-tahunan">
        <div class="row2">
          <div>
            <label>Tanggal pengajuan
              <input type="date" name="tgl_pengajuan" value="<?= e($old['tgl_pengajuan']) ?>">
            </label><?= err($errors, 'tgl_pengajuan') ?>
          </div>
          <div>
            <label>Tanggal mulai cuti
              <input type="date" name="tgl_mulai" value="<?= e($old['tgl_mulai']) ?>">
            </label><?= err($errors, 'tgl_mulai') ?>
          </div>
        </div>
        <div class="row2">
          <div>
            <label>Jadwal tim bentrok?
              <select name="bentrok">
                <option value="tidak" <?= $old['bentrok'] === 'tidak' ? 'selected' : '' ?>>Tidak</option>
                <option value="ya" <?= $old['bentrok'] === 'ya' ? 'selected' : '' ?>>Ya</option>
              </select>
            </label><?= err($errors, 'bentrok') ?>
          </div>
          <div>
            <label>Keputusan atasan
              <select name="atasan">
                <option value="ya" <?= $old['atasan'] === 'ya' ? 'selected' : '' ?>>Setuju</option>
                <option value="tidak" <?= $old['atasan'] === 'tidak' ? 'selected' : '' ?>>Tidak setuju</option>
              </select>
            </label><?= err($errors, 'atasan') ?>
          </div>
        </div>
      </div>

      <button type="submit" class="btn">Ajukan cuti</button>
    </form>
  </section>

  <section class="result-panel" aria-labelledby="hasil-title">
    <h2 id="hasil-title">Hasil keputusan</h2>
    <?php if ($hasil): $ok = $hasil['aksi'] === 'A7'; ?>
      <div class="hasil <?= $ok ? 'ok' : 'tolak' ?>" role="status">
        <div class="hasil-judul"><?= e($hasil['label']) ?></div>
        <p><?= e(ALASAN[$hasil['aksi']]) ?></p>
      </div>
      <dl class="detail">
        <dt>Kode aksi</dt><dd class="mono"><?= e($hasil['aksi']) ?></dd>
        <dt>Karyawan</dt><dd><?= e($hasil['nama']) ?></dd>
        <dt>Jenis cuti</dt><dd><?= e($hasil['jenis']) ?>, <?= e($hasil['lama']) ?> hari kerja</dd>
        <?php if ($hasil['jenis'] === 'Tahunan'): ?>
          <dt>Jarak pengajuan</dt><dd>H-<?= e($hasil['jarak']) ?> (hari kerja)</dd>
          <dt>Sisa cuti</dt><dd><?php if ($hasil['sisa_akhir'] === $hasil['sisa_awal']): ?><?= e($hasil['sisa_awal']) ?> hari kerja (tidak berubah)<?php else: ?><?= e($hasil['sisa_awal']) ?> → <?= e($hasil['sisa_akhir']) ?> hari kerja<?php endif; ?></dd>
        <?php else: ?>
          <dt>Sisa cuti</dt><dd><?= $hasil['sisa_akhir'] === null ? 'Tidak dipotong' : e($hasil['sisa_akhir']) . ' hari kerja (tidak berubah)' ?></dd>
        <?php endif; ?>
        <dt>Jalur CFG</dt><dd class="mono"><?= e(implode(' → ', $hasil['jalur'])) ?></dd>
      </dl>
    <?php elseif ($errors): ?>
      <p class="muted">Periksa kembali data yang ditandai pada formulir.</p>
    <?php else: ?>
      <p class="muted">Belum ada pengajuan.</p>
    <?php endif; ?>
    <details class="rincian scope">
      <summary>Ruang lingkup prototype</summary>
      <p>Model mengikuti laporan yang merujuk UU No. 27 Tahun 2026. Istirahat panjang, cuti bersama, dan penghitungan upah berada di luar model.</p>
    </details>
  </section>
</div>

<section class="panel history-panel">
  <div class="panel-head">
    <h2>Riwayat pengajuan</h2>
    <?php if ($_SESSION['riwayat']): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
        <button name="hapus_riwayat" value="1" class="btn-link">Hapus riwayat</button>
      </form>
    <?php endif; ?>
  </div>
  <?php if (!$_SESSION['riwayat']): ?>
    <p class="empty-note">Belum ada riwayat pengajuan.</p>
  <?php else: ?>
  <div class="scroll" tabindex="0" role="region" aria-label="Riwayat pengajuan">
    <table class="tbl history">
      <thead><tr><th>Waktu</th><th>Karyawan</th><th>Jenis</th><th>Lama</th><th>Keputusan</th><th class="c">Kode</th></tr></thead>
      <tbody>
      <?php foreach ($_SESSION['riwayat'] as $r): ?>
        <tr>
          <td><?= e($r['waktu']) ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['jenis']) ?></td>
          <td><?= e($r['lama']) ?> hari</td>
          <td><span class="status-text <?= $r['aksi'] === 'A7' ? 'b-ok' : 'b-tolak' ?>"><?= e($r['label']) ?></span></td>
          <td class="c"><?= e($r['aksi']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<script>
(function () {
  var form = document.getElementById('form-cuti');
  function atur() {
    var jenis = form.querySelector('input[name=jenis]:checked');
    var sakit = jenis && jenis.value === 'Sakit';
    form.querySelectorAll('.khusus-sakit').forEach(function (el) { el.style.display = sakit ? '' : 'none'; });
    form.querySelector('.khusus-tahunan').style.display = sakit ? 'none' : '';
  }
  form.querySelectorAll('input[name=jenis]').forEach(function (r) { r.addEventListener('change', atur); });
  atur();
})();
</script>
<?php tampil_footer();

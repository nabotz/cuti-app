<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/pengujian.php';
require_once __DIR__ . '/layout.php';

$bb = jalankan_blackbox();
$wb = jalankan_whitebox();
$ks = cek_konsistensi();
$mutasi = jalankan_uji_kepekaan();
$lulusBB = count(array_filter($bb, fn($r) => $r['lulus']));
$lulusWB = count(array_filter($wb['hasil'], fn($r) => $r['lulus']));
$lulusKS = $ks['total'] - $ks['konflik'] - $ks['beda'];
$lulusMutasi = count(array_filter($mutasi['hasil'], fn($r) => $r['lulus']));
$nodeTotal = count(array_unique(array_merge(array_column(EDGE_CFG, 0), array_column(EDGE_CFG, 1))));
$kompleksitas = $wb['edge_total'] - $nodeTotal + 2;

function v($x): string
{
    if ($x === null) return '–';
    if ($x === true) return 'Ya';
    if ($x === false) return 'Tidak';
    return (string) $x;
}

function hasil_txt(string $aksi, $sisa, $harapSisa, string $jenis): string
{
    $t = AKSI[$aksi] . " ($aksi)";
    if ($harapSisa !== null) {
        $t .= ($jenis === 'Sakit' ? '; sisa tetap ' : '; sisa menjadi ') . $sisa;
    }
    return $t;
}

function status($lulus): string
{
    return $lulus ? '<span class="status-text">Lulus</span>' : '<span class="status-text b-tolak">Gagal</span>';
}

if ($pengujianSimulator) {
    tampil_header('Pengujian', 'pengujian');
} else {
    portal_header('Pengujian', $viewer, 'pengujian');
}
?>
<header class="page-head page-head-actions">
  <div>
    <h1>Pengujian otomatis</h1>
    <p class="sub">Terakhir dijalankan <?= e(date('d/m/Y H:i')) ?> WIB</p>
  </div>
  <a class="btn btn-secondary" href="<?= $pengujianSimulator ? 'simulasi-pengujian.php' : 'pengujian.php' ?>">Jalankan ulang</a>
</header>

<nav class="section-nav" aria-label="Bagian pengujian">
  <a href="#rekap">Rekapitulasi</a>
  <a href="#decision-table">Decision table</a>
  <a href="#black-box">Black-box</a>
  <a href="#white-box">White-box</a>
  <a href="#konsistensi">Konsistensi</a>
  <a href="#kepekaan">Uji kepekaan</a>
</nav>
<p class="table-hint">Geser tabel secara horizontal untuk melihat semua kolom.</p>

<section class="panel" id="rekap">
  <h2>Rekapitulasi</h2>
  <div class="scroll" tabindex="0" role="region" aria-label="Rekapitulasi pengujian">
  <table class="tbl rekap">
    <thead><tr><th>Jenis pengujian</th><th class="c">Jumlah</th><th class="c">Lulus</th><th class="c">Gagal</th><th class="c">Status</th></tr></thead>
    <tbody>
      <tr><td>Black-box</td><td class="c"><?= count($bb) ?></td><td class="c"><?= $lulusBB ?></td><td class="c"><?= count($bb) - $lulusBB ?></td><td class="c"><?= status($lulusBB === count($bb)) ?></td></tr>
      <tr><td>White-box</td><td class="c"><?= count($wb['hasil']) ?></td><td class="c"><?= $lulusWB ?></td><td class="c"><?= count($wb['hasil']) - $lulusWB ?></td><td class="c"><?= status($lulusWB === count($wb['hasil'])) ?></td></tr>
      <tr><td>Cakupan edge CFG</td><td class="c"><?= $wb['edge_total'] ?></td><td class="c"><?= $wb['edge_tercakup'] ?></td><td class="c"><?= $wb['edge_total'] - $wb['edge_tercakup'] ?></td><td class="c"><?= status($wb['edge_tercakup'] === $wb['edge_total']) ?></td></tr>
      <tr><td>Konsistensi decision table</td><td class="c"><?= $ks['total'] ?></td><td class="c"><?= $lulusKS ?></td><td class="c"><?= $ks['konflik'] + $ks['beda'] ?></td><td class="c"><?= status($lulusKS === $ks['total']) ?></td></tr>
      <tr><td>Uji kepekaan</td><td class="c"><?= count($mutasi['hasil']) ?></td><td class="c"><?= $lulusMutasi ?></td><td class="c"><?= count($mutasi['hasil']) - $lulusMutasi ?></td><td class="c"><?= status($lulusMutasi === count($mutasi['hasil'])) ?></td></tr>
    </tbody>
  </table>
  </div>
</section>

<section class="panel" id="decision-table">
  <div class="panel-head">
    <h2>Decision table</h2>
    <span class="section-meta">Tabel 3</span>
  </div>
  <details class="rincian">
    <summary>Identifikasi kondisi C1–C7</summary>
    <dl class="detail kondisi">
      <?php foreach (KONDISI as $kode => $kondisi): ?>
        <dt><?= e($kode) ?></dt><dd><?= e($kondisi) ?></dd>
      <?php endforeach; ?>
    </dl>
  </details>
  <p>Y = Ya, N = Tidak, dan – = kondisi tidak memengaruhi keputusan. C6 bernilai Y ketika jadwal tim tidak bentrok.</p>
  <div class="scroll" tabindex="0" role="region" aria-label="Decision table">
    <table class="tbl kecil decision">
      <thead><tr><th class="c">Rule</th><?php foreach (KONDISI as $kode => $kondisi): ?><th class="c"><abbr title="<?= e($kondisi) ?>"><?= e($kode) ?></abbr></th><?php endforeach; ?><th>Aksi</th><th class="c">Kombinasi</th></tr></thead>
      <tbody>
      <?php foreach (DECISION_TABLE as [$rule, $kondisi, $aksi]): ?>
        <tr>
          <td class="c"><?= e($rule) ?></td>
          <?php foreach ($kondisi as $nilai): ?><td class="c"><?= $nilai === null ? '–' : ($nilai ? 'Y' : 'N') ?></td><?php endforeach; ?>
          <td><?= e($aksi . ' (' . AKSI[$aksi] . ')') ?></td>
          <td class="c"><?= e($ks['per_rule'][$rule]) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr><th colspan="9">Total kombinasi dengan satu rule yang cocok</th><th class="c"><?= array_sum($ks['per_rule']) ?></th></tr>
      </tbody>
    </table>
  </div>
</section>

<section class="panel" id="black-box">
  <div class="panel-head">
    <h2>Black-box</h2>
    <span class="section-meta"><?= $lulusBB ?>/<?= count($bb) ?> lulus</span>
  </div>
  <div class="scroll" tabindex="0" role="region" aria-label="Test case black-box">
  <table class="tbl kecil blackbox">
    <thead><tr>
      <th class="c">TC</th><th class="c">Masa kerja<br>(bulan)</th><th>Jenis</th><th class="c">Surat dokter</th><th class="c">Sisa<br>(hari kerja)</th><th class="c">Lama<br>(hari kerja)</th>
      <th class="c">Diajukan</th><th class="c">Bentrok</th><th class="c">Atasan</th><th>Expected result</th><th>Actual result</th><th class="c">Status</th><th>Catatan</th>
    </tr></thead>
    <tbody>
    <?php $ruleSebelumnya = null; foreach ($bb as $r):
        [$tc, $masa, $jenis, $surat, $sisa, $lama, $jarak, $bentrok, $atasan, $harap, $harapSisa] = $r['data'];
        [$rule, $catatan] = TEST_BLACKBOX_RINCIAN[$tc];
        $exp = AKSI[$harap] . " ($harap)";
        if ($harapSisa !== null) $exp .= ($jenis === 'Sakit' ? '; sisa tetap ' : '; sisa menjadi ') . $harapSisa;
    ?>
      <?php if ($rule !== $ruleSebelumnya): $ruleSebelumnya = $rule; ?>
        <tr class="rule-group"><th colspan="13" scope="rowgroup"><?= e($rule . '. ' . RULE_KETERANGAN[$rule]) ?></th></tr>
      <?php endif; ?>
      <tr>
        <td class="c"><?= e($tc) ?></td><td class="c"><?= e($masa) ?></td><td><?= e($jenis) ?></td>
        <td class="c"><?= $surat === null ? '–' : ($surat ? 'Ada' : 'Tidak ada') ?></td>
        <td class="c"><?= e(v($sisa)) ?></td><td class="c"><?= e(v($lama)) ?></td>
        <td class="c"><?= $jarak === null ? '–' : 'H-' . e($jarak) ?></td>
        <td class="c"><?= e(v($bentrok)) ?></td><td class="c"><?= e(v($atasan)) ?></td>
        <td><?= e($exp) ?></td>
        <td><?= e(hasil_txt($r['aktual']['aksi'], $r['aktual']['sisa_akhir'], $harapSisa, $jenis)) ?></td>
        <td class="c"><?= status($r['lulus']) ?></td>
        <td><?= e($catatan) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>

<section class="panel" id="white-box">
  <div class="panel-head">
    <h2>White-box</h2>
    <span class="section-meta"><?= $lulusWB ?>/<?= count($wb['hasil']) ?> lulus · <?= $wb['edge_tercakup'] ?>/<?= $wb['edge_total'] ?> edge</span>
  </div>
  <div class="scroll" tabindex="0" role="region" aria-label="Test case white-box">
  <table class="tbl kecil whitebox">
    <thead><tr><th class="c">TC-WB</th><th class="c">Jalur</th><th class="c">Data uji</th><th>Expected result</th><th>Actual result</th><th>Jalur diharapkan</th><th>Jalur aktual</th><th class="c">Status</th></tr></thead>
    <tbody>
    <?php foreach ($wb['hasil'] as $r): ?>
      <tr>
        <td class="c"><?= e($r['id']) ?></td><td class="c"><?= e($r['jalur_id']) ?></td><td class="c"><?= e($r['tc']) ?></td>
        <td><?= e(AKSI[$r['aksi_harap']] . ' (' . $r['aksi_harap'] . ')') ?></td>
        <td><?= e(AKSI[$r['aksi']] . ' (' . $r['aksi'] . ')') ?></td>
        <td class="mono"><?= e(implode('-', $r['harap'])) ?></td>
        <td class="mono"><?= e(implode('-', $r['aktual'])) ?></td>
        <td class="c"><?= status($r['lulus']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="section-note">CFG memiliki <?= $nodeTotal ?> node dan <?= $wb['edge_total'] ?> edge. V(G) = <?= $kompleksitas ?>.</p>
  <details class="rincian">
    <summary>Rincian cakupan <?= $wb['edge_tercakup'] ?>/<?= $wb['edge_total'] ?> edge CFG</summary>
    <table class="tbl kecil edge-detail">
      <thead><tr><th>No.</th><th>Dari</th><th>Ke</th><th>Terlewati</th></tr></thead>
      <tbody>
      <?php foreach ($wb['edge_rinci'] as $i => $edge): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e($edge['dari']) ?></td><td><?= e($edge['ke']) ?></td><td><?= $edge['tercakup'] ? 'Ya' : 'Tidak' ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </details>
</section>

<section class="panel" id="konsistensi">
  <h2>Konsistensi decision table</h2>
  <p>Seluruh <?= $ks['total'] ?> kombinasi kondisi C1–C7 diuji terhadap 8 rule.</p>
  <dl class="detail consistency-detail">
    <dt>Kombinasi dengan konflik rule</dt><dd><?= $ks['konflik'] ?></dd>
    <dt>Keputusan berbeda dari decision table</dt><dd><?= $ks['beda'] ?></dd>
  </dl>
</section>

<section class="panel" id="kepekaan">
  <div class="panel-head">
    <h2>Uji kepekaan test case</h2>
    <span class="section-meta">Tabel 14</span>
  </div>
  <p>Setiap mutasi M1–M6 diuji dengan 30 test case black-box. Salinan tanpa mutasi sesuai fungsi keputusan: <b><?= $mutasi['salinan_sesuai'] ? 'Ya' : 'Tidak' ?></b>.</p>
  <div class="scroll" tabindex="0" role="region" aria-label="Uji kepekaan test case">
    <table class="tbl kecil mutasi">
      <thead><tr><th class="c">Kode</th><th>Kesalahan yang disisipkan</th><th>Test case gagal (harapan)</th><th>Test case gagal (aktual)</th><th class="c">Terdeteksi</th><th class="c">Status</th></tr></thead>
      <tbody>
      <?php foreach ($mutasi['hasil'] as $r): ?>
        <tr>
          <td class="c"><?= e($r['id']) ?></td><td><?= e($r['kesalahan']) ?></td>
          <td><?= e(implode(', ', $r['harap'])) ?></td><td><?= e(implode(', ', $r['gagal']) ?: '–') ?></td>
          <td class="c"><?= $r['terdeteksi'] ? 'Ya' : 'Tidak' ?></td><td class="c"><?= status($r['lulus']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php
if ($pengujianSimulator) {
    tampil_footer();
} else {
    portal_footer();
}

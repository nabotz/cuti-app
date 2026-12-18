<?php
/**
 * Jalankan dari folder cuti-app:  php tests/run_tests.php
 */
require_once __DIR__ . '/../src/pengujian.php';

$gagal = 0;

echo "=== Pengujian black-box ===\n";
$bb = jalankan_blackbox();
foreach ($bb as $r) {
    $t = $r['data'];
    printf("%s  harapan=%s  aktual=%s  sisa_akhir=%s  %s\n",
        $t[0], $t[9], $r['aktual']['aksi'],
        $r['aktual']['sisa_akhir'] === null ? '-' : $r['aktual']['sisa_akhir'],
        $r['lulus'] ? 'LULUS' : 'GAGAL');
    $gagal += $r['lulus'] ? 0 : 1;
}
printf("Lulus %d/%d\n\n", count(array_filter($bb, fn($r) => $r['lulus'])), count($bb));

echo "=== Pengujian white-box ===\n";
$wb = jalankan_whitebox();
foreach ($wb['hasil'] as $r) {
    printf("%s %s (%s): %s  %s/%s  %s\n", $r['id'], $r['jalur_id'], $r['tc'],
        implode('-', $r['aktual']), $r['aksi_harap'], $r['aksi'], $r['lulus'] ? 'LULUS' : 'GAGAL');
    $gagal += $r['lulus'] ? 0 : 1;
}
printf("Lulus %d/%d\n", count(array_filter($wb['hasil'], fn($r) => $r['lulus'])), count($wb['hasil']));
printf("Edge tercakup %d/%d\n\n", $wb['edge_tercakup'], $wb['edge_total']);
$gagal += $wb['edge_tercakup'] === $wb['edge_total'] ? 0 : 1;

echo "=== Konsistensi decision table ===\n";
$ks = cek_konsistensi();
printf("%d kombinasi, konflik rule=%d, keputusan berbeda=%d\n\n", $ks['total'], $ks['konflik'], $ks['beda']);
$gagal += $ks['konflik'] + $ks['beda'];

echo "=== Uji kepekaan test case (Tabel 14) ===\n";
$mutasi = jalankan_uji_kepekaan();
printf("Salinan tanpa mutasi sesuai fungsi keputusan: %s\n", $mutasi['salinan_sesuai'] ? 'YA' : 'TIDAK');
$gagal += $mutasi['salinan_sesuai'] ? 0 : 1;
foreach ($mutasi['hasil'] as $r) {
    printf("%s  harapan=%s  aktual=%s  %s\n", $r['id'],
        implode(', ', $r['harap']), implode(', ', $r['gagal']), $r['lulus'] ? 'LULUS' : 'GAGAL');
    $gagal += $r['lulus'] ? 0 : 1;
}
printf("Terdeteksi %d/%d, sesuai Tabel 14 %d/%d\n\n",
    count(array_filter($mutasi['hasil'], fn ($r) => $r['terdeteksi'])), count($mutasi['hasil']),
    count(array_filter($mutasi['hasil'], fn ($r) => $r['lulus'])), count($mutasi['hasil']));

echo "=== Perhitungan jarak hari kerja ===\n";
$kasus = [
    ['2026-12-14', '2026-12-17', 3, 'Senin -> Kamis'],
    ['2026-12-11', '2026-12-14', 1, 'Jumat -> Senin'],
    ['2026-12-14', '2026-12-14', 0, 'Hari yang sama'],
    ['2026-12-11', '2026-12-16', 3, 'Jumat -> Rabu'],
];
foreach ($kasus as [$a, $b, $harap, $ket]) {
    $hasil = hitung_jarak_hari_kerja($a, $b);
    $ok = $hasil === $harap;
    printf("%-15s %s s.d. %s = %d (harapan %d)  %s\n", $ket, $a, $b, $hasil, $harap, $ok ? 'LULUS' : 'GAGAL');
    $gagal += $ok ? 0 : 1;
}

echo $gagal === 0 ? "\nSemua pengujian LULUS.\n" : "\nAda $gagal pengujian GAGAL.\n";
exit($gagal === 0 ? 0 : 1);

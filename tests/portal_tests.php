<?php
require_once __DIR__ . '/../src/portal_service.php';
date_default_timezone_set('Asia/Jakarta');

$db = buka_database(':memory:');
siapkan_database($db);
$atasan = cari_user($db, 1);
$hrd = cari_user($db, 2);
$karyawan = cari_user($db, 3);
$karyawan2 = cari_user($db, 4);

function cek(bool $kondisi, string $nama): void
{
    if (!$kondisi) {
        throw new RuntimeException('GAGAL: ' . $nama);
    }
    echo 'LULUS: ', $nama, PHP_EOL;
}

function input_cuti(DateTimeImmutable $mulai, int $hari = 1, string $jenis = 'Tahunan'): array
{
    return ['jenis' => $jenis, 'tgl_mulai' => $mulai->format('Y-m-d'), 'tgl_selesai' => $mulai->modify('+' . ($hari - 1) . ' days')->format('Y-m-d'), 'alasan' => 'Data uji'];
}

$senin = (new DateTimeImmutable('today'))->modify('next monday')->modify('+7 days');
$input = input_cuti($senin, 3);
$p1 = buat_pengajuan($db, $karyawan, $input, null);
cek($p1['status'] === 'menunggu' && cari_user($db, 3)['saldo'] === 12, 'Pengajuan tahunan menunggu, saldo belum berubah');
$p2 = buat_pengajuan($db, $karyawan2, $input, null);
cek($p2['status'] === 'menunggu', 'Pengajuan tim yang belum disetujui dapat antre');
cek(periksa_pengajuan($db, $atasan, $p1['id'], true, '')['aksi'] === 'A7' && cari_user($db, 3)['saldo'] === 9, 'Atasan menyetujui dan saldo berkurang 3 hari');
cek(periksa_pengajuan($db, $atasan, $p2['id'], true, '')['aksi'] === 'A5' && cari_user($db, 4)['saldo'] === 8, 'Bentrok jadwal diperiksa kembali saat keputusan');
try {
    periksa_pengajuan($db, $atasan, $p1['id'], true, '');
    throw new RuntimeException('Pengajuan dapat diproses ulang');
} catch (DomainException $e) {
    cek(cari_user($db, 3)['saldo'] === 9, 'Pengajuan final tidak dapat diproses ulang');
}
$p = buat_pengajuan($db, $karyawan2, input_cuti($senin->modify('+7 days')), null);
cek(periksa_pengajuan($db, $atasan, $p['id'], false, 'Keperluan operasional')['aksi'] === 'A6' && cari_user($db, 4)['saldo'] === 8, 'Penolakan atasan tidak memotong saldo');
$p = buat_pengajuan($db, $karyawan, input_cuti($senin->modify('+14 days'), 1, 'Sakit'), ['nama' => 'surat.pdf', 'mime' => 'application/pdf', 'isi' => 'data uji']);
cek($p['status'] === 'disetujui' && $p['aksi'] === 'A7' && cari_user($db, 3)['saldo'] === 9, 'Cuti sakit dengan surat disetujui tanpa pemotongan saldo');
$p = buat_pengajuan($db, $karyawan, input_cuti($senin->modify('+21 days'), 1, 'Sakit'), null);
cek($p['status'] === 'ditolak' && $p['aksi'] === 'A3', 'Cuti sakit tanpa surat ditolak');
$hari = new DateTimeImmutable('today');
while ((int) $hari->format('N') > 5) { $hari = $hari->modify('+1 day'); }
$p = buat_pengajuan($db, $karyawan, input_cuti($hari), null);
cek($p['status'] === 'ditolak' && $p['aksi'] === 'A4', 'Pengajuan tahunan dengan jarak kurang dari H-3 ditolak');
$p = buat_pengajuan($db, $karyawan, input_cuti($senin->modify('+28 days')), null);
batalkan_pengajuan($db, $karyawan, $p['id']);
cek(daftar_pengajuan($db, $karyawan)[0]['status'] === 'dibatalkan' && cari_user($db, 3)['saldo'] === 9, 'Karyawan membatalkan pengajuan yang menunggu');
perbarui_karyawan($db, $hrd, 4, '2024-02-05', 0);
$p = buat_pengajuan($db, $karyawan2, input_cuti($senin->modify('+35 days')), null);
cek($p['aksi'] === 'A2', 'Saldo yang dikelola HRD digunakan untuk keputusan');
perbarui_karyawan($db, $hrd, 4, date('Y-m-d'), 0);
$p = buat_pengajuan($db, $karyawan2, input_cuti($senin->modify('+42 days')), null);
cek($p['aksi'] === 'A1', 'Masa kerja diperiksa sebelum saldo');
cek(count(daftar_pengajuan($db, $hrd)) > count(daftar_pengajuan($db, $karyawan)), 'Karyawan hanya melihat pengajuannya, HRD melihat semua');
cek((int) $db->query('SELECT COUNT(*) FROM audit')->fetchColumn() >= 12, 'Audit mencatat kegiatan pengajuan dan perubahan data');
echo 'Semua pengujian alur portal LULUS.', PHP_EOL;

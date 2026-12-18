<?php
require_once __DIR__ . '/../src/portal_layout.php';
require_once __DIR__ . '/../src/portal_views.php';

$db = mulai_portal();
$user = user_aktif($db);
$pesan = $_SESSION['pesan'] ?? '';
$error = $_SESSION['pesan_error'] ?? '';
unset($_SESSION['pesan'], $_SESSION['pesan_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksa_csrf();
    $aksi = post_teks('aksi');
    if ($aksi === 'masuk' && !$user) {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (login_portal($db, post_teks('username'), $password)) {
            header('Location: index.php');
            exit;
        }
        $error = 'Nama pengguna atau kata sandi tidak sesuai.';
    } elseif ($user) {
        try {
            switch ($aksi) {
                case 'keluar':
                    $_SESSION = [];
                    session_regenerate_id(true);
                    header('Location: index.php');
                    exit;
                case 'buat':
                    wajib_peran($user, 'karyawan');
                    $input = [
                        'jenis' => post_teks('jenis'), 'tgl_mulai' => post_teks('tgl_mulai'),
                        'tgl_selesai' => post_teks('tgl_selesai'), 'alasan' => post_teks('alasan'),
                    ];
                    $surat = $input['jenis'] === 'Sakit' ? baca_surat($_FILES['surat'] ?? null) : null;
                    $hasil = buat_pengajuan($db, $user, $input, $surat);
                    kembali('Pengajuan tercatat. Status: ' . STATUS_PENGAJUAN[$hasil['status']] . '.', $hasil['status'] === 'ditolak');
                case 'batalkan':
                    wajib_peran($user, 'karyawan');
                    batalkan_pengajuan($db, $user, post_id('id'));
                    kembali('Pengajuan dibatalkan.');
                case 'setuju':
                case 'tolak':
                    wajib_peran($user, 'atasan');
                    $hasil = periksa_pengajuan($db, $user, post_id('id'), $aksi === 'setuju', post_teks('catatan'));
                    kembali('Pengajuan telah diproses. Status: ' . STATUS_PENGAJUAN[$hasil['status']] . '.', $hasil['status'] === 'ditolak');
                case 'ubah_karyawan':
                    wajib_peran($user, 'hrd');
                    $saldo = filter_var(post_teks('saldo'), FILTER_VALIDATE_INT);
                    if ($saldo === false) {
                        throw new DomainException('Saldo cuti harus berupa bilangan bulat.');
                    }
                    perbarui_karyawan($db, $user, post_id('id'), post_teks('tanggal_masuk'), $saldo);
                    kembali('Data karyawan diperbarui.');
                default:
                    throw new DomainException('Tindakan tidak tersedia.');
            }
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    } else {
        $error = 'Silakan masuk terlebih dahulu.';
    }
}

if (!$user) {
    tampil_login($error);
    exit;
}
$user = user_aktif($db);
$rows = daftar_pengajuan($db, $user);
switch ($user['role']) {
    case 'karyawan': tampil_karyawan($user, $rows, $pesan, $error); break;
    case 'atasan': tampil_atasan($user, $rows, $pesan, $error); break;
    case 'hrd': tampil_hrd($db, $user, $rows, $pesan, $error); break;
}

<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/persetujuan_cuti.php';

function cari_user(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT u.*, m.nama AS nama_atasan FROM users u LEFT JOIN users m ON m.id = u.manager_id WHERE u.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function data_tanggal(string $nilai): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $nilai) || $nilai < '1900-01-01' || $nilai > '2100-12-31') {
        return null;
    }
    $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);
    return $tanggal && $tanggal->format('Y-m-d') === $nilai ? $tanggal : null;
}

function durasi_cuti(string $mulai, string $selesai): int
{
    $a = data_tanggal($mulai);
    $b = data_tanggal($selesai);
    if (!$a || !$b || $a > $b || $a->diff($b)->days > 366) {
        throw new DomainException('Rentang tanggal cuti tidak valid atau melebihi satu tahun.');
    }
    return hitung_jarak_hari_kerja($mulai, $selesai) + ((int) $a->format('N') <= 5 ? 1 : 0);
}

function masa_kerja(string $masuk, string $acuan): int
{
    $awal = new DateTimeImmutable($masuk);
    $akhir = new DateTimeImmutable($acuan);
    if ($akhir < $awal) {
        return 0;
    }
    $selisih = $awal->diff($akhir);
    return $selisih->y * 12 + $selisih->m;
}

function ada_bentrok(PDO $db, array $user, string $mulai, string $selesai, bool $tim): bool
{
    if ($tim && $user['manager_id'] === null) {
        return false;
    }
    $filter = $tim
        ? "u.manager_id = ? AND u.id <> ? AND p.status = 'disetujui'"
        : "u.id = ? AND p.status IN ('menunggu', 'disetujui')";
    $params = $tim ? [$user['manager_id'], $user['id']] : [$user['id']];
    $stmt = $db->prepare("SELECT p.tgl_mulai, p.tgl_selesai FROM pengajuan p JOIN users u ON u.id = p.karyawan_id WHERE $filter AND p.tgl_mulai <= ? AND p.tgl_selesai >= ?");
    $stmt->execute(array_merge($params, [$selesai, $mulai]));
    foreach ($stmt as $r) {
        if (durasi_cuti(max($mulai, $r['tgl_mulai']), min($selesai, $r['tgl_selesai'])) > 0) {
            return true;
        }
    }
    return false;
}

function catat_audit(PDO $db, int $aktor, ?int $id, string $kegiatan, string $rincian): void
{
    $stmt = $db->prepare('INSERT INTO audit (aktor_id, pengajuan_id, kegiatan, rincian, waktu) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$aktor, $id, $kegiatan, $rincian, date('Y-m-d H:i:s')]);
}

function evaluasi_pengajuan(PDO $db, array $user, array $pengajuan, bool $setuju): array
{
    $tanggalAjuan = substr($pengajuan['dibuat'], 0, 10);
    $jarak = $pengajuan['tgl_mulai'] < $tanggalAjuan ? 0 : hitung_jarak_hari_kerja($tanggalAjuan, $pengajuan['tgl_mulai']);
    $sakit = $pengajuan['jenis'] === 'Sakit';
    return putuskan_cuti(
        masa_kerja($user['tanggal_masuk'], $tanggalAjuan),
        $pengajuan['jenis'],
        $sakit ? $pengajuan['nama_surat'] !== null : null,
        (int) $user['saldo'],
        (int) $pengajuan['durasi'],
        $jarak,
        !$sakit && ada_bentrok($db, $user, $pengajuan['tgl_mulai'], $pengajuan['tgl_selesai'], true),
        $setuju
    );
}

function buat_pengajuan(PDO $db, array $user, array $input, ?array $surat): array
{
    if ($user['role'] !== 'karyawan') {
        throw new DomainException('Pengajuan hanya dapat dibuat oleh karyawan.');
    }
    $jenis = $input['jenis'] ?? '';
    $mulai = $input['tgl_mulai'] ?? '';
    $selesai = $input['tgl_selesai'] ?? '';
    $alasan = trim($input['alasan'] ?? '');
    if (!in_array($jenis, ['Tahunan', 'Sakit'], true)) {
        throw new DomainException('Pilih jenis cuti.');
    }
    if ($alasan === '' || mb_strlen($alasan) > 500) {
        throw new DomainException('Isi alasan pengajuan dengan maksimal 500 karakter.');
    }
    $durasi = durasi_cuti($mulai, $selesai);
    if ($durasi < 1) {
        throw new DomainException('Rentang cuti harus mencakup minimal satu hari kerja.');
    }
    if ($jenis === 'Tahunan') {
        $surat = null;
    }

    return transaksi($db, function () use ($db, $user, $jenis, $mulai, $selesai, $alasan, $durasi, $surat) {
        $karyawan = cari_user($db, (int) $user['id']);
        if ($jenis === 'Tahunan' && ada_bentrok($db, $karyawan, $mulai, $selesai, false)) {
            throw new DomainException('Tanggal tersebut beririsan dengan pengajuan cuti Anda yang masih menunggu atau telah disetujui.');
        }
        $pengajuan = [
            'jenis' => $jenis, 'tgl_mulai' => $mulai, 'tgl_selesai' => $selesai,
            'durasi' => $durasi, 'dibuat' => date('Y-m-d H:i:s'),
            'nama_surat' => $surat['nama'] ?? null,
        ];
        $hasil = evaluasi_pengajuan($db, $karyawan, $pengajuan, true);
        $menunggu = $jenis === 'Tahunan' && $hasil['aksi'] === 'A7';
        $status = $menunggu ? 'menunggu' : ($hasil['aksi'] === 'A7' ? 'disetujui' : 'ditolak');
        if ($menunggu && $karyawan['manager_id'] === null) {
            throw new DomainException('Akun belum memiliki atasan yang ditetapkan. Hubungi HRD.');
        }
        $stmt = $db->prepare('INSERT INTO pengajuan (karyawan_id, jenis, tgl_mulai, tgl_selesai, durasi, alasan, dibuat, status, aksi, alasan_keputusan, jalur_cfg, nama_surat, mime_surat, isi_surat, diperiksa) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $values = [$karyawan['id'], $jenis, $mulai, $selesai, $durasi, $alasan, $pengajuan['dibuat'], $status,
            $menunggu ? null : $hasil['aksi'], $menunggu ? null : ALASAN[$hasil['aksi']], $menunggu ? null : implode('-', $hasil['jalur']),
            $surat['nama'] ?? null, $surat['mime'] ?? null, $surat['isi'] ?? null, $menunggu ? null : date('Y-m-d H:i:s')];
        foreach ($values as $i => $value) {
            $stmt->bindValue($i + 1, $value, $value === null ? PDO::PARAM_NULL : ($i === 13 ? PDO::PARAM_LOB : (is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR)));
        }
        $stmt->execute();
        $id = (int) $db->lastInsertId();
        catat_audit($db, (int) $karyawan['id'], $id, 'Pengajuan dibuat', $status);
        return ['id' => $id, 'status' => $status, 'aksi' => $menunggu ? null : $hasil['aksi']];
    });
}

function periksa_pengajuan(PDO $db, array $atasan, int $id, bool $setuju, string $catatan): array
{
    if ($atasan['role'] !== 'atasan' || mb_strlen($catatan) > 500) {
        throw new DomainException('Keputusan atau catatan atasan tidak valid.');
    }
    return transaksi($db, function () use ($db, $atasan, $id, $setuju, $catatan) {
        $stmt = $db->prepare("SELECT p.* FROM pengajuan p JOIN users u ON u.id = p.karyawan_id WHERE p.id = ? AND u.manager_id = ? AND p.status = 'menunggu'");
        $stmt->execute([$id, $atasan['id']]);
        $p = $stmt->fetch();
        if (!$p) {
            throw new DomainException('Pengajuan tidak tersedia atau sudah diproses.');
        }
        $karyawan = cari_user($db, (int) $p['karyawan_id']);
        $hasil = evaluasi_pengajuan($db, $karyawan, $p, $setuju);
        $status = $hasil['aksi'] === 'A7' ? 'disetujui' : 'ditolak';
        if ($status === 'disetujui') {
            $stmt = $db->prepare('UPDATE users SET saldo = ? WHERE id = ?');
            $stmt->execute([$hasil['sisa_akhir'], $karyawan['id']]);
        }
        $stmt = $db->prepare('UPDATE pengajuan SET status = ?, aksi = ?, alasan_keputusan = ?, jalur_cfg = ?, diperiksa_oleh = ?, diperiksa = ?, catatan_atasan = ? WHERE id = ?');
        $stmt->execute([$status, $hasil['aksi'], ALASAN[$hasil['aksi']], implode('-', $hasil['jalur']), $atasan['id'], date('Y-m-d H:i:s'), trim($catatan), $id]);
        catat_audit($db, (int) $atasan['id'], $id, 'Pengajuan diperiksa', $status . ' (' . $hasil['aksi'] . ')');
        return ['status' => $status, 'aksi' => $hasil['aksi']];
    });
}

function batalkan_pengajuan(PDO $db, array $user, int $id): void
{
    transaksi($db, function () use ($db, $user, $id) {
        $stmt = $db->prepare("UPDATE pengajuan SET status = 'dibatalkan', alasan_keputusan = 'Dibatalkan oleh karyawan.' WHERE id = ? AND karyawan_id = ? AND status = 'menunggu'");
        $stmt->execute([$id, $user['id']]);
        if ($user['role'] !== 'karyawan' || $stmt->rowCount() !== 1) {
            throw new DomainException('Pengajuan tidak dapat dibatalkan.');
        }
        catat_audit($db, (int) $user['id'], $id, 'Pengajuan dibatalkan', 'Dibatalkan oleh pemohon.');
    });
}

function perbarui_karyawan(PDO $db, array $hrd, int $id, string $tanggalMasuk, int $saldo): void
{
    if ($hrd['role'] !== 'hrd' || !data_tanggal($tanggalMasuk) || $tanggalMasuk > date('Y-m-d') || $saldo < 0 || $saldo > 365) {
        throw new DomainException('Data masa kerja atau saldo cuti tidak valid.');
    }
    transaksi($db, function () use ($db, $hrd, $id, $tanggalMasuk, $saldo) {
        $lama = cari_user($db, $id);
        if (!$lama || $lama['role'] !== 'karyawan') {
            throw new DomainException('Karyawan tidak ditemukan.');
        }
        $stmt = $db->prepare('UPDATE users SET tanggal_masuk = ?, saldo = ? WHERE id = ?');
        $stmt->execute([$tanggalMasuk, $saldo, $id]);
        catat_audit($db, (int) $hrd['id'], null, 'Data karyawan diperbarui', $lama['nama'] . ': masa kerja ' . $lama['tanggal_masuk'] . ' → ' . $tanggalMasuk . ', saldo ' . $lama['saldo'] . ' → ' . $saldo);
    });
}

function daftar_pengajuan(PDO $db, array $user): array
{
    $filter = match ($user['role']) {
        'karyawan' => 'WHERE p.karyawan_id = ?',
        'atasan' => 'WHERE u.manager_id = ?',
        'hrd' => '',
        default => throw new DomainException('Peran tidak valid.'),
    };
    $stmt = $db->prepare("SELECT p.id, p.karyawan_id, p.jenis, p.tgl_mulai, p.tgl_selesai, p.durasi, p.alasan, p.dibuat, p.status, p.aksi, p.alasan_keputusan, p.nama_surat, p.diperiksa, p.catatan_atasan, u.nama, u.nik, u.divisi, m.nama AS nama_atasan FROM pengajuan p JOIN users u ON u.id = p.karyawan_id LEFT JOIN users m ON m.id = u.manager_id $filter ORDER BY p.id DESC");
    $stmt->execute($filter === '' ? [] : [$user['id']]);
    return $stmt->fetchAll();
}

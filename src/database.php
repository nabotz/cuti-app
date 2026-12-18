<?php

function buka_database(?string $path = null): PDO
{
    $path = $path ?? (getenv('CUTI_DB_PATH') ?: __DIR__ . '/../storage/cuti.sqlite');
    $db = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');
    return $db;
}

function transaksi(PDO $db, callable $pekerjaan)
{
    $db->exec('BEGIN IMMEDIATE');
    try {
        $hasil = $pekerjaan();
        $db->exec('COMMIT');
        return $hasil;
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}

function siapkan_database(PDO $db): void
{
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    nama TEXT NOT NULL,
    nik TEXT NOT NULL UNIQUE,
    role TEXT NOT NULL CHECK(role IN ('karyawan', 'atasan', 'hrd')),
    divisi TEXT NOT NULL,
    manager_id INTEGER REFERENCES users(id),
    tanggal_masuk TEXT NOT NULL,
    saldo INTEGER NOT NULL CHECK(saldo >= 0)
);
CREATE TABLE IF NOT EXISTS pengajuan (
    id INTEGER PRIMARY KEY,
    karyawan_id INTEGER NOT NULL REFERENCES users(id),
    jenis TEXT NOT NULL CHECK(jenis IN ('Tahunan', 'Sakit')),
    tgl_mulai TEXT NOT NULL,
    tgl_selesai TEXT NOT NULL,
    durasi INTEGER NOT NULL CHECK(durasi > 0),
    alasan TEXT NOT NULL,
    dibuat TEXT NOT NULL,
    status TEXT NOT NULL CHECK(status IN ('menunggu', 'disetujui', 'ditolak', 'dibatalkan')),
    aksi TEXT,
    alasan_keputusan TEXT,
    jalur_cfg TEXT,
    nama_surat TEXT,
    mime_surat TEXT,
    isi_surat BLOB,
    diperiksa_oleh INTEGER REFERENCES users(id),
    diperiksa TEXT,
    catatan_atasan TEXT
);
CREATE INDEX IF NOT EXISTS idx_pengajuan_karyawan ON pengajuan(karyawan_id, status);
CREATE INDEX IF NOT EXISTS idx_pengajuan_tanggal ON pengajuan(status, tgl_mulai, tgl_selesai);
CREATE TABLE IF NOT EXISTS audit (
    id INTEGER PRIMARY KEY,
    aktor_id INTEGER NOT NULL REFERENCES users(id),
    pengajuan_id INTEGER REFERENCES pengajuan(id),
    kegiatan TEXT NOT NULL,
    rincian TEXT NOT NULL,
    waktu TEXT NOT NULL
);
SQL);
    if ((int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0) {
        return;
    }

    transaksi($db, function () use ($db) {
        if ((int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0) {
            return;
        }
        $data = [
            [1, 'atasan', 'Bagus Santoso', 'ST001', 'atasan', 'Operasional', null, '2019-03-11', 12],
            [2, 'hrd', 'Sari Lestari', 'HR001', 'hrd', 'SDM', null, '2020-08-03', 12],
            [3, 'karyawan', 'Rina Wulandari', 'KR001', 'karyawan', 'Operasional', 1, '2023-06-12', 12],
            [4, 'karyawan2', 'Dimas Pratama', 'KR002', 'karyawan', 'Operasional', 1, '2024-02-05', 8],
        ];
        $stmt = $db->prepare('INSERT INTO users (id, username, password_hash, nama, nik, role, divisi, manager_id, tanggal_masuk, saldo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($data as [$id, $username, $nama, $nik, $role, $divisi, $manager, $masuk, $saldo]) {
            $stmt->execute([$id, $username, password_hash('cuti12345', PASSWORD_DEFAULT), $nama, $nik, $role, $divisi, $manager, $masuk, $saldo]);
        }
    });
}

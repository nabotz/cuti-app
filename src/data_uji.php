<?php
/**
 * Data uji dari laporan: Tabel 4 (black-box), Tabel 9 (white-box),
 * Tabel 7–8 (edge dan jalur CFG), Tabel 3 (decision table),
 * serta Tabel 14 (uji kepekaan).
 * null = data tidak relevan untuk jenis cuti tersebut.
 */

// [id, masa kerja, jenis, surat dokter, sisa, lama, jarak hari, bentrok,
//  atasan setuju, aksi diharapkan, sisa akhir diharapkan atau null]
const TEST_BLACKBOX = [
    ['CK01', 12, 'Sakit', false, null, null, null, null, null, 'A3', null],
    ['CK02', 6, 'Sakit', false, null, null, null, null, null, 'A3', null],
    ['CK03', 24, 'Sakit', false, 0, 3, 5, false, true, 'A3', null],
    ['CK04', 12, 'Sakit', true, null, 2, null, null, null, 'A7', null],
    ['CK05', 6, 'Sakit', true, null, 2, null, null, null, 'A7', null],
    ['CK06', 24, 'Sakit', true, 0, 3, null, null, null, 'A7', 0],
    ['CK07', 18, 'Sakit', true, null, 2, 0, true, null, 'A7', null],
    ['CK08', 60, 'Sakit', true, null, 4, null, null, false, 'A7', null],
    ['CK09', 11, 'Tahunan', null, 10, 3, 7, false, true, 'A1', null],
    ['CK10', 0, 'Tahunan', null, 12, 2, 14, false, true, 'A1', null],
    ['CK11', 11, 'Tahunan', null, 0, 5, 1, true, false, 'A1', null],
    ['CK12', 12, 'Tahunan', null, 4, 5, 7, false, true, 'A2', null],
    ['CK13', 24, 'Tahunan', null, 0, 1, 10, false, true, 'A2', null],
    ['CK14', 36, 'Tahunan', null, 2, 12, 14, false, true, 'A2', null],
    ['CK15', 12, 'Tahunan', null, 4, 5, 1, true, false, 'A2', null],
    ['CK16', 12, 'Tahunan', null, 5, 5, 2, false, true, 'A4', null],
    ['CK17', 24, 'Tahunan', null, 10, 3, 0, false, true, 'A4', null],
    ['CK18', 18, 'Tahunan', null, 8, 2, 1, true, true, 'A4', null],
    ['CK19', 30, 'Tahunan', null, 12, 4, 2, false, false, 'A4', null],
    ['CK20', 12, 'Tahunan', null, 5, 5, 3, true, true, 'A5', null],
    ['CK21', 24, 'Tahunan', null, 10, 3, 14, true, true, 'A5', null],
    ['CK22', 36, 'Tahunan', null, 15, 7, 30, true, false, 'A5', null],
    ['CK23', 120, 'Tahunan', null, 20, 1, 5, true, true, 'A5', null],
    ['CK24', 12, 'Tahunan', null, 5, 5, 3, false, false, 'A6', null],
    ['CK25', 24, 'Tahunan', null, 10, 4, 10, false, false, 'A6', null],
    ['CK26', 48, 'Tahunan', null, 20, 1, 21, false, false, 'A6', null],
    ['CK27', 12, 'Tahunan', null, 5, 5, 3, false, true, 'A7', 0],
    ['CK28', 24, 'Tahunan', null, 12, 3, 7, false, true, 'A7', 9],
    ['CK29', 36, 'Tahunan', null, 12, 12, 14, false, true, 'A7', 0],
    ['CK30', 60, 'Tahunan', null, 20, 1, 30, false, true, 'A7', 19],
];

// Kelompok rule dan catatan pada Tabel 4 laporan.
const TEST_BLACKBOX_RINCIAN = [
    'CK01' => ['R1', 'Kondisi normal'],
    'CK02' => ['R1', 'Masa kerja < 12 bln tidak memicu A1'],
    'CK03' => ['R1', 'Data cuti tahunan diabaikan'],
    'CK04' => ['R2', 'Kondisi normal'],
    'CK05' => ['R2', 'Masa kerja < 12 bln tetap disetujui'],
    'CK06' => ['R2', 'Sisa cuti tidak dipotong'],
    'CK07' => ['R2', 'Tidak terkena aturan H-3 dan bentrok'],
    'CK08' => ['R2', 'Tidak butuh persetujuan atasan'],
    'CK09' => ['R3', 'Boundary 11 bulan'],
    'CK10' => ['R3', 'Nilai ekstrem'],
    'CK11' => ['R3', 'R3 mengalahkan R4–R7'],
    'CK12' => ['R4', 'Boundary 12 bulan; sisa 4 vs 5'],
    'CK13' => ['R4', 'Sisa cuti habis'],
    'CK14' => ['R4', 'Pengajuan jauh melebihi sisa'],
    'CK15' => ['R4', 'R4 mengalahkan R5–R7'],
    'CK16' => ['R5', 'Boundary H-2'],
    'CK17' => ['R5', 'Diajukan di hari yang sama'],
    'CK18' => ['R5', 'R5 mengalahkan R6'],
    'CK19' => ['R5', 'R5 mengalahkan R7'],
    'CK20' => ['R6', 'Semua tepat di batas'],
    'CK21' => ['R6', 'Kondisi normal'],
    'CK22' => ['R6', 'R6 mengalahkan R7'],
    'CK23' => ['R6', 'Masa kerja panjang tetap kena aturan bentrok'],
    'CK24' => ['R7', 'Semua tepat di batas'],
    'CK25' => ['R7', 'Kondisi normal'],
    'CK26' => ['R7', 'Syarat lain terpenuhi semua'],
    'CK27' => ['R8', 'Semua tepat di batas'],
    'CK28' => ['R8', 'Kondisi normal'],
    'CK29' => ['R8', 'Sisa cuti habis tepat'],
    'CK30' => ['R8', 'Diajukan jauh hari'],
];

const RULE_KETERANGAN = [
    'R1' => 'Cuti sakit tanpa surat dokter',
    'R2' => 'Cuti sakit dengan surat dokter',
    'R3' => 'Masa kerja kurang dari 12 bulan (hard constraint)',
    'R4' => 'Sisa cuti tidak cukup (hard constraint)',
    'R5' => 'Pengajuan terlambat',
    'R6' => 'Jadwal tim bentrok',
    'R7' => 'Atasan tidak menyetujui',
    'R8' => 'Cuti tahunan disetujui',
];

// [id, jalur, test case acuan, jalur node yang diharapkan]
const TEST_WHITEBOX = [
    ['WB-01', 'Jalur 1', 'CK01', ['N1', 'N2', 'N3', 'N4', 'N5', 'N17']],
    ['WB-02', 'Jalur 2', 'CK04', ['N1', 'N2', 'N3', 'N4', 'N6', 'N17']],
    ['WB-03', 'Jalur 3', 'CK09', ['N1', 'N2', 'N3', 'N7', 'N8', 'N17']],
    ['WB-04', 'Jalur 4', 'CK12', ['N1', 'N2', 'N3', 'N7', 'N9', 'N10', 'N17']],
    ['WB-05', 'Jalur 5', 'CK16', ['N1', 'N2', 'N3', 'N7', 'N9', 'N11', 'N12', 'N17']],
    ['WB-06', 'Jalur 6', 'CK20', ['N1', 'N2', 'N3', 'N7', 'N9', 'N11', 'N13', 'N14', 'N17']],
    ['WB-07', 'Jalur 7', 'CK24', ['N1', 'N2', 'N3', 'N7', 'N9', 'N11', 'N13', 'N15', 'N16', 'N17']],
    ['WB-08', 'Jalur 8', 'CK27', ['N1', 'N2', 'N3', 'N7', 'N9', 'N11', 'N13', 'N15', 'N6', 'N17']],
];

const EDGE_CFG = [
    ['N1', 'N2'], ['N2', 'N3'], ['N3', 'N4'], ['N3', 'N7'], ['N4', 'N5'],
    ['N4', 'N6'], ['N7', 'N8'], ['N7', 'N9'], ['N9', 'N10'], ['N9', 'N11'],
    ['N11', 'N12'], ['N11', 'N13'], ['N13', 'N14'], ['N13', 'N15'],
    ['N15', 'N16'], ['N15', 'N6'], ['N5', 'N17'], ['N6', 'N17'],
    ['N8', 'N17'], ['N10', 'N17'], ['N12', 'N17'], ['N14', 'N17'],
    ['N16', 'N17'],
];

// [rule, [C1..C7] (null = "-"), aksi]
const DECISION_TABLE = [
    ['R1', [true, false, null, null, null, null, null], 'A3'],
    ['R2', [true, true, null, null, null, null, null], 'A7'],
    ['R3', [false, null, false, null, null, null, null], 'A1'],
    ['R4', [false, null, true, false, null, null, null], 'A2'],
    ['R5', [false, null, true, true, false, null, null], 'A4'],
    ['R6', [false, null, true, true, true, false, null], 'A5'],
    ['R7', [false, null, true, true, true, true, false], 'A6'],
    ['R8', [false, null, true, true, true, true, true], 'A7'],
];

const KONDISI = [
    'C1' => 'Jenis cuti = cuti sakit?',
    'C2' => 'Ada surat keterangan dokter?',
    'C3' => 'Masa kerja ≥ 12 bulan?',
    'C4' => 'Sisa cuti ≥ lama cuti yang diajukan?',
    'C5' => 'Diajukan ≥ 3 hari kerja sebelum tanggal cuti (H-3)?',
    'C6' => 'Jadwal tim tidak bentrok?',
    'C7' => 'Atasan menyetujui tanggal cuti?',
];

// Uji kepekaan pada Tabel 14: kode mutasi, kesalahan, test case yang gagal.
const TEST_MUTASI = [
    ['M1', 'Masa kerja diperiksa sebelum jenis cuti (berlaku untuk semua cuti)', ['CK02', 'CK05']],
    ['M2', 'Batas masa kerja ditulis > 12, bukan ≥ 12', ['CK12', 'CK15', 'CK16', 'CK20', 'CK24', 'CK27']],
    ['M3', 'Syarat sisa cuti ditulis sisa > lama, bukan sisa ≥ lama', ['CK16', 'CK20', 'CK24', 'CK27', 'CK29']],
    ['M4', 'Batas pengajuan ditulis > 3 hari, bukan ≥ 3 hari', ['CK20', 'CK24', 'CK27']],
    ['M5', 'Cuti sakit yang disetujui ikut memotong sisa cuti', ['CK06']],
    ['M6', 'Urutan pemeriksaan jadwal dan atasan ditukar', ['CK22']],
];

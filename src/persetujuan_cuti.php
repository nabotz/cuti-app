<?php
/**
 * Logika persetujuan cuti karyawan.
 *
 * Fungsi putuskan_cuti() mengikuti pseudocode subbab 4.6.1 laporan
 * dan mencatat node CFG yang dilewati (N1 sampai N17).
 */

const AKSI = [
    'A1' => 'Ditolak: belum berhak cuti tahunan',
    'A2' => 'Ditolak: sisa cuti tidak cukup',
    'A3' => 'Ditolak: surat dokter belum ada',
    'A4' => 'Ditolak: pengajuan terlambat',
    'A5' => 'Ditolak: jadwal bentrok',
    'A6' => 'Ditolak: atasan tidak setuju',
    'A7' => 'Cuti disetujui',
];

const ALASAN = [
    'A1' => 'Masa kerja kurang dari 12 bulan, sehingga belum berhak atas cuti tahunan.',
    'A2' => 'Sisa cuti lebih kecil dari lama cuti yang diajukan.',
    'A3' => 'Cuti sakit wajib dilampiri surat keterangan dokter.',
    'A4' => 'Cuti tahunan harus diajukan paling lambat 3 hari kerja sebelum tanggal cuti (H-3).',
    'A5' => 'Jadwal tim bentrok pada tanggal tersebut. Silakan ajukan tanggal lain.',
    'A6' => 'Atasan tidak menyetujui tanggal tersebut. Silakan ajukan tanggal lain.',
    'A7' => 'Semua syarat terpenuhi.',
];

/**
 * @return array{aksi:string, label:string, sisa_akhir:?int, jalur:string[]}
 */
function putuskan_cuti(
    ?int $masaKerja,
    string $jenisCuti,
    ?bool $adaSuratDokter,
    ?int $sisaCuti,
    ?int $lamaCuti,
    ?int $jarakHari,
    ?bool $jadwalBentrok,
    ?bool $atasanSetuju
): array {
    $jalur = ['N1', 'N2', 'N3'];                  // Start, input, C1
    $sisaAkhir = $sisaCuti;

    if ($jenisCuti === 'Sakit') {                 // N3: C1 = Y
        $jalur[] = 'N4';                          // C2: ada surat dokter?
        if ($adaSuratDokter) {
            $aksi = 'A7'; $jalur[] = 'N6';        // sisa cuti tidak dipotong
        } else {
            $aksi = 'A3'; $jalur[] = 'N5';
        }
    } else {                                      // N3: C1 = N (cuti tahunan)
        $jalur[] = 'N7';                          // C3: masa kerja >= 12?
        if (!($masaKerja >= 12)) {
            $aksi = 'A1'; $jalur[] = 'N8';
        } else {
            $jalur[] = 'N9';                      // C4: sisa >= lama?
            if (!($sisaCuti >= $lamaCuti)) {
                $aksi = 'A2'; $jalur[] = 'N10';
            } else {
                $jalur[] = 'N11';                 // C5: diajukan >= H-3?
                if (!($jarakHari >= 3)) {
                    $aksi = 'A4'; $jalur[] = 'N12';
                } else {
                    $jalur[] = 'N13';             // C6: jadwal tidak bentrok?
                    if ($jadwalBentrok) {
                        $aksi = 'A5'; $jalur[] = 'N14';
                    } else {
                        $jalur[] = 'N15';         // C7: atasan menyetujui?
                        if (!$atasanSetuju) {
                            $aksi = 'A6'; $jalur[] = 'N16';
                        } else {
                            $aksi = 'A7'; $jalur[] = 'N6';
                            $sisaAkhir = $sisaCuti - $lamaCuti;
                        }
                    }
                }
            }
        }
    }
    $jalur[] = 'N17';                             // End

    return [
        'aksi' => $aksi,
        'label' => AKSI[$aksi],
        'sisa_akhir' => $sisaAkhir,
        'jalur' => $jalur,
    ];
}

/**
 * Jumlah hari kerja (Senin-Jumat) setelah tanggal pengajuan sampai dengan
 * tanggal mulai cuti. Contoh: ajukan Senin, mulai Kamis = 3 (H-3).
 */
function hitung_jarak_hari_kerja(string $tglPengajuan, string $tglMulai): int
{
    $awal = new DateTimeImmutable($tglPengajuan);
    $akhir = new DateTimeImmutable($tglMulai);
    if ($akhir < $awal) {
        throw new InvalidArgumentException('Tanggal mulai cuti tidak boleh sebelum tanggal pengajuan.');
    }
    $jumlah = 0;
    for ($d = $awal->modify('+1 day'); $d <= $akhir; $d = $d->modify('+1 day')) {
        if ((int) $d->format('N') <= 5) {
            $jumlah++;
        }
    }
    return $jumlah;
}

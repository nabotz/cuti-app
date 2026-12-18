<?php
/**
 * Salinan fungsi keputusan untuk uji kepekaan (subbab 5.6, Tabel 14).
 * Hanya mengembalikan aksi dan sisa cuti untuk pengujian black-box.
 * Satu kesalahan M1–M6 dapat diaktifkan pada setiap eksekusi.
 */
function putuskan_cuti_mutan(
    ?string $mutasi,
    ?int $masaKerja,
    string $jenisCuti,
    ?bool $adaSuratDokter,
    ?int $sisaCuti,
    ?int $lamaCuti,
    ?int $jarakHari,
    ?bool $jadwalBentrok,
    ?bool $atasanSetuju
): array {
    if ($mutasi === 'M1' && !($masaKerja >= 12)) {
        return ['aksi' => 'A1', 'sisa_akhir' => $sisaCuti];
    }

    if ($jenisCuti === 'Sakit') {
        if (!$adaSuratDokter) {
            return ['aksi' => 'A3', 'sisa_akhir' => $sisaCuti];
        }
        if ($mutasi === 'M5' && $sisaCuti !== null && $lamaCuti !== null) {
            $sisaCuti -= $lamaCuti;
        }
        return ['aksi' => 'A7', 'sisa_akhir' => $sisaCuti];
    }

    $masaCukup = $mutasi === 'M2' ? $masaKerja > 12 : $masaKerja >= 12;
    if (!$masaCukup) {
        return ['aksi' => 'A1', 'sisa_akhir' => $sisaCuti];
    }

    $sisaCukup = $mutasi === 'M3' ? $sisaCuti > $lamaCuti : $sisaCuti >= $lamaCuti;
    if (!$sisaCukup) {
        return ['aksi' => 'A2', 'sisa_akhir' => $sisaCuti];
    }

    $jarakCukup = $mutasi === 'M4' ? $jarakHari > 3 : $jarakHari >= 3;
    if (!$jarakCukup) {
        return ['aksi' => 'A4', 'sisa_akhir' => $sisaCuti];
    }

    if ($mutasi === 'M6' && !$atasanSetuju) {
        return ['aksi' => 'A6', 'sisa_akhir' => $sisaCuti];
    }
    if ($jadwalBentrok) {
        return ['aksi' => 'A5', 'sisa_akhir' => $sisaCuti];
    }
    if (!$atasanSetuju) {
        return ['aksi' => 'A6', 'sisa_akhir' => $sisaCuti];
    }

    return ['aksi' => 'A7', 'sisa_akhir' => $sisaCuti - $lamaCuti];
}

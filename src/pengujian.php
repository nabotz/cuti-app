<?php
/**
 * Fungsi pengujian otomatis: black-box, white-box, konsistensi
 * decision table, dan uji kepekaan. Dipakai oleh halaman web dan terminal.
 */
require_once __DIR__ . '/persetujuan_cuti.php';
require_once __DIR__ . '/data_uji.php';
require_once __DIR__ . '/mutasi.php';

function jalankan_blackbox(?callable $putuskan = null): array
{
    $putuskan = $putuskan ?? 'putuskan_cuti';
    $hasil = [];
    foreach (TEST_BLACKBOX as $t) {
        [$tc, $masa, $jenis, $surat, $sisa, $lama, $jarak, $bentrok, $atasan, $harap, $harapSisa] = $t;
        $r = $putuskan($masa, $jenis, $surat, $sisa, $lama, $jarak, $bentrok, $atasan);
        $lulus = $r['aksi'] === $harap && ($harapSisa === null || $r['sisa_akhir'] === $harapSisa);
        $hasil[] = ['data' => $t, 'aktual' => $r, 'lulus' => $lulus];
    }
    return $hasil;
}

function jalankan_whitebox(): array
{
    $data = [];
    foreach (TEST_BLACKBOX as $t) {
        $data[$t[0]] = $t;
    }
    $hasil = [];
    $edge = [];
    foreach (TEST_WHITEBOX as [$wb, $jalurId, $tc, $harap]) {
        $t = $data[$tc];
        $r = putuskan_cuti($t[1], $t[2], $t[3], $t[4], $t[5], $t[6], $t[7], $t[8]);
        for ($i = 0; $i < count($r['jalur']) - 1; $i++) {
            $edge[$r['jalur'][$i] . '>' . $r['jalur'][$i + 1]] = true;
        }
        $hasil[] = [
            'id' => $wb, 'jalur_id' => $jalurId, 'tc' => $tc,
            'harap' => $harap, 'aktual' => $r['jalur'],
            'aksi_harap' => $t[9], 'aksi' => $r['aksi'],
            'lulus' => $r['jalur'] === $harap && $r['aksi'] === $t[9],
        ];
    }
    $tercakup = 0;
    $edgeRinci = [];
    foreach (EDGE_CFG as [$a, $b]) {
        $dilewati = isset($edge["$a>$b"]);
        $edgeRinci[] = ['dari' => $a, 'ke' => $b, 'tercakup' => $dilewati];
        if ($dilewati) {
            $tercakup++;
        }
    }
    return [
        'hasil' => $hasil, 'edge_tercakup' => $tercakup,
        'edge_total' => count(EDGE_CFG), 'edge_rinci' => $edgeRinci,
    ];
}

function cek_konsistensi(): array
{
    $total = 0; $konflik = 0; $beda = 0;
    $perRule = array_fill_keys(array_column(DECISION_TABLE, 0), 0);
    for ($m = 0; $m < 128; $m++) {
        $k = [];
        for ($i = 6; $i >= 0; $i--) {
            $k[] = (bool) (($m >> $i) & 1);       // C1..C7
        }
        $total++;
        $cocok = array_values(array_filter(DECISION_TABLE, function ($rule) use ($k) {
            foreach ($rule[1] as $i => $nilai) {
                if ($nilai !== null && $nilai !== $k[$i]) {
                    return false;
                }
            }
            return true;
        }));
        if (count($cocok) !== 1) {
            $konflik++;
            continue;
        }
        $perRule[$cocok[0][0]]++;
        [$c1, $c2, $c3, $c4, $c5, $c6, $c7] = $k;
        $r = putuskan_cuti(
            $c3 ? 12 : 11, $c1 ? 'Sakit' : 'Tahunan', $c2,
            $c4 ? 5 : 4, 5, $c5 ? 3 : 2, !$c6, $c7
        );
        if ($r['aksi'] !== $cocok[0][2]) {
            $beda++;
        }
    }
    return ['total' => $total, 'konflik' => $konflik, 'beda' => $beda, 'per_rule' => $perRule];
}

function jalankan_uji_kepekaan(): array
{
    $asli = jalankan_blackbox();
    $salinan = jalankan_blackbox(fn (...$args) => putuskan_cuti_mutan(null, ...$args));
    $salinanSesuai = true;
    foreach ($asli as $i => $baris) {
        if ($baris['aktual']['aksi'] !== $salinan[$i]['aktual']['aksi'] ||
            $baris['aktual']['sisa_akhir'] !== $salinan[$i]['aktual']['sisa_akhir']) {
            $salinanSesuai = false;
        }
    }

    $hasil = [];
    foreach (TEST_MUTASI as [$id, $kesalahan, $harap]) {
        $uji = jalankan_blackbox(fn (...$args) => putuskan_cuti_mutan($id, ...$args));
        $gagal = [];
        foreach ($uji as $baris) {
            if (!$baris['lulus']) {
                $gagal[] = $baris['data'][0];
            }
        }
        $hasil[] = [
            'id' => $id, 'kesalahan' => $kesalahan, 'harap' => $harap,
            'gagal' => $gagal, 'terdeteksi' => count($gagal) > 0,
            'lulus' => $salinanSesuai && $gagal === $harap,
        ];
    }
    return ['salinan_sesuai' => $salinanSesuai, 'hasil' => $hasil];
}

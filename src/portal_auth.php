<?php
require_once __DIR__ . '/portal_service.php';

function demo_publik(): bool
{
    return getenv('CUTI_PUBLIC_DEMO') === '1';
}

function opsi_cookie_cuti(): array
{
    return [
        'httponly' => true,
        'secure' => getenv('CUTI_HTTPS') === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
    ];
}

function mulai_portal(): PDO
{
    date_default_timezone_set('Asia/Jakarta');
    session_name('CUTIPORTAL');
    session_set_cookie_params(opsi_cookie_cuti());
    session_start();
    header('Cache-Control: no-store');
    $db = buka_database();
    siapkan_database($db);
    return $db;
}

function user_aktif(PDO $db): ?array
{
    return isset($_SESSION['user_id']) ? cari_user($db, (int) $_SESSION['user_id']) : null;
}

function login_portal(PDO $db, string $username, string $password): bool
{
    $stmt = $db->prepare('SELECT id, password_hash FROM users WHERE username = ?');
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION = ['user_id' => (int) $user['id']];
    return true;
}

function token_csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function periksa_csrf(): void
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(token_csrf(), $_POST['csrf'])) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

function wajib_peran(?array $user, string $peran): void
{
    if ($user === null) {
        header('Location: index.php');
        exit;
    }
    if ($user['role'] !== $peran) {
        http_response_code(403);
        exit('Anda tidak memiliki akses ke halaman ini.');
    }
}

function post_teks(string $nama): string
{
    return is_string($_POST[$nama] ?? null) ? trim($_POST[$nama]) : '';
}

function post_id(string $nama): int
{
    $id = filter_var(post_teks($nama), FILTER_VALIDATE_INT);
    return $id === false || $id < 1 ? 0 : $id;
}

function baca_surat(?array $file): ?array
{
    if (demo_publik()) {
        if (post_teks('surat') !== 'contoh') {
            return null;
        }
        return [
            'nama' => 'contoh-surat-dokter.txt',
            'mime' => 'text/plain',
            'isi' => "Contoh surat keterangan dokter untuk demo UAS.\nIdentitas dan keterangan pada demo ini bersifat fiktif.\n",
        ];
    }
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Surat dokter gagal diunggah. Coba unggah kembali.');
    }
    if (filesize($file['tmp_name']) > 5 * 1024 * 1024) {
        throw new DomainException('Ukuran surat dokter maksimal 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
        throw new DomainException('Gunakan surat dokter berformat PDF, JPG, atau PNG.');
    }
    $nama = basename(str_replace('\\', '/', (string) ($file['name'] ?? 'surat-dokter')));
    $isi = file_get_contents($file['tmp_name']);
    if ($isi === false) {
        throw new DomainException('Surat dokter tidak dapat dibaca.');
    }
    return ['nama' => mb_substr($nama, 0, 120), 'mime' => $mime, 'isi' => $isi];
}

function kembali(string $pesan, bool $ditolak = false): void
{
    $_SESSION[$ditolak ? 'pesan_error' : 'pesan'] = $pesan;
    header('Location: index.php');
    exit;
}

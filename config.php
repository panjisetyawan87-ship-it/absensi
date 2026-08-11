<?php
/**
 * config.php
 * Konfigurasi koneksi ke database MySQL (XAMPP / phpMyAdmin).
 * Ubah $db_user / $db_pass jika instalasi XAMPP Anda memakai user/password lain.
 */

$db_host = 'localhost';
$db_name = 'db_absensi_smk';
$db_user = 'root';
$db_pass = '';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal. Pastikan MySQL di XAMPP sudah menyala dan database "db_absensi_smk" sudah dibuat. Detail: ' . $conn->connect_error
    ]);
    exit;
}

$conn->set_charset('utf8mb4');

/**
 * =========================================================
 * Routing tabel per KATEGORI dan per BULAN
 * =========================================================
 * Database dipisah jadi 48 tabel: 4 kategori x 12 bulan
 * (tahun ajaran Juli 2026 s/d Juni 2027).
 * Nama tabel: {kategori}_{YYYY}_{MM}, contoh: siswa_2026_07
 */

// Daftar bulan yang tersedia (tahun ajaran Juli 2026 - Juni 2027)
$VALID_MONTHS = [
    '2026_07', '2026_08', '2026_09', '2026_10', '2026_11', '2026_12',
    '2027_01', '2027_02', '2027_03', '2027_04', '2027_05', '2027_06',
];

// Daftar kategori yang tersedia
$VALID_CATEGORIES = ['siswa', 'guru', 'lab', 'kas'];

/**
 * Mengembalikan daftar semua nama tabel valid (48 tabel).
 */
function getAllTableNames() {
    global $VALID_MONTHS, $VALID_CATEGORIES;
    $tables = [];
    foreach ($VALID_CATEGORIES as $cat) {
        foreach ($VALID_MONTHS as $month) {
            $tables[] = $cat . '_' . $month;
        }
    }
    return $tables;
}

/**
 * Menentukan kategori (siswa/guru/lab/kas) dari nilai field `type`
 * yang dikirim frontend.
 */
function categoryFromType($type) {
    $map = [
        'student_present' => 'siswa',
        'student_absent'  => 'siswa',
        'teacher_present' => 'guru',
        'teacher_absent'  => 'guru',
        'lab_booking'     => 'lab',
        'kas'             => 'kas',
    ];
    return $map[$type] ?? null;
}

/**
 * Mengubah tanggal 'YYYY-MM-DD' menjadi key bulan 'YYYY_MM'.
 * Mengembalikan null jika format tanggal tidak valid.
 */
function monthKeyFromDate($date) {
    if (!$date || !preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $date, $m)) {
        return null;
    }
    return $m[1] . '_' . $m[2];
}

/**
 * Membangun nama tabel dari kategori + tanggal, sekaligus
 * memvalidasi bahwa tabel tersebut ada di daftar putih (whitelist)
 * supaya aman dari SQL injection lewat nama tabel dinamis.
 * Mengembalikan nama tabel (string) jika valid, atau null jika tidak.
 */
function resolveTableName($category, $date) {
    $monthKey = monthKeyFromDate($date);
    if (!$category || !$monthKey) return null;
    $table = $category . '_' . $monthKey;
    return in_array($table, getAllTableNames(), true) ? $table : null;
}

/**
 * Memastikan nama tabel ada di daftar putih 48 tabel yang sah.
 */
function isValidTableName($table) {
    return in_array($table, getAllTableNames(), true);
}

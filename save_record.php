<?php
require_once __DIR__ . '/../config.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['type'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data yang dikirim tidak lengkap.']);
    exit;
}

$type       = $input['type'];
$name       = $input['name'] ?? '';
$class      = $input['class'] ?? '';
$major      = $input['major'] ?? '';
$date       = !empty($input['date']) ? $input['date'] : null;
$time_in    = $input['time_in'] ?? '';
$reason     = $input['reason'] ?? '';
$status     = $input['status'] ?? '';
$role       = $input['role'] ?? '';
$lab        = $input['lab'] ?? '';
$subject    = $input['subject'] ?? '';
$time_start = $input['time_start'] ?? '';
$time_end   = $input['time_end'] ?? '';
$day        = $input['day'] ?? '';
$nominal    = isset($input['nominal']) ? (int) $input['nominal'] : 0;

// --- Tentukan tabel tujuan (kategori + bulan) ---
$category = categoryFromType($type);
if (!$category) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Jenis data (type) tidak dikenali.']);
    exit;
}

if (!$date) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tanggal wajib diisi untuk menentukan tabel bulan.']);
    exit;
}

$table = resolveTableName($category, $date);
if (!$table) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Tanggal di luar rentang tahun ajaran yang tersedia (Juli 2026 - Juni 2027).'
    ]);
    exit;
}

// $table sudah divalidasi lewat whitelist (isValidTableName di resolveTableName),
// sehingga aman disisipkan langsung ke query.
$stmt = $conn->prepare(
    "INSERT INTO `$table`
        (type, name, class, major, date, time_in, reason, status, role, lab, subject, time_start, time_end, day, nominal)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query: ' . $conn->error]);
    exit;
}

$stmt->bind_param(
    'ssssssssssssssi',
    $type, $name, $class, $major, $date, $time_in, $reason, $status,
    $role, $lab, $subject, $time_start, $time_end, $day, $nominal
);
// Catatan: 14 placeholder bertipe string (s) + 1 integer (i) untuk $nominal.
// $date dikirim sebagai string 'YYYY-MM-DD' sehingga tetap bertipe 's'.

if ($stmt->execute()) {
    // ID gabungan "namatabel:id" supaya get/delete tahu record ini ada di tabel mana.
    echo json_encode(['success' => true, 'id' => $table . ':' . $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data: ' . $stmt->error]);
}

$stmt->close();
$conn->close();

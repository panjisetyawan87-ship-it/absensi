<?php
require_once __DIR__ . '/../config.php';

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
    exit;
}

// ID berformat "namatabel:id_baris", contoh: "siswa_2026_07:15"
$parts = explode(':', (string) $id, 2);

if (count($parts) !== 2 || !is_numeric($parts[1])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Format ID tidak valid.']);
    exit;
}

$table = $parts[0];
$rowId = (int) $parts[1];

// Validasi nama tabel lewat whitelist supaya aman dari SQL injection.
if (!isValidTableName($table)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tabel tidak dikenali.']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM `$table` WHERE id = ?");
$stmt->bind_param('i', $rowId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus data: ' . $stmt->error]);
}

$stmt->close();
$conn->close();

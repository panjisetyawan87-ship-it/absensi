<?php
require_once __DIR__ . '/../config.php';

$data = [];

// Ambil data dari 48 tabel (4 kategori x 12 bulan) lalu digabung jadi satu.
// Nama tabel berasal dari whitelist getAllTableNames(), jadi aman untuk
// disisipkan langsung ke query.
foreach (getAllTableNames() as $table) {
    $result = $conn->query("SELECT * FROM `$table`");

    if (!$result) {
        // Tabel belum dibuat / database.sql belum diimpor lengkap.
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => "Gagal mengambil data dari tabel `$table`: " . $conn->error .
                          ". Pastikan database.sql sudah diimpor ulang secara lengkap."
        ]);
        exit;
    }

    while ($row = $result->fetch_assoc()) {
        // ID gabungan "namatabel:id" dipakai untuk fitur hapus (delete_record.php)
        $row['__backendId'] = $table . ':' . $row['id'];
        $data[] = $row;
    }
}

// Urutkan gabungan data dari yang terbaru berdasarkan waktu disimpan (created_at),
// supaya urutannya tetap sama seperti sebelum tabel dipisah per bulan.
usort($data, function ($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});

echo json_encode(['success' => true, 'data' => $data]);
$conn->close();

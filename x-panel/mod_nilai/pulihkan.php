<?php

require __DIR__ . '/../../config/config.default.php';
require __DIR__ . '/../../config/functions.crud.php';
require __DIR__ . '/../../config/functions.ujian.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(array('pesan' => 'Gunakan tombol Pulihkan Nilai di halaman Hasil Nilai.'));
    exit;
}

$token = $_POST['token'] ?? '';
if (($_SESSION['level'] ?? '') !== 'admin' || empty($_SESSION['id_pengawas'])
    || empty($_SESSION['token_pemulihan_nilai']) || !is_string($token)
    || !hash_equals($_SESSION['token_pemulihan_nilai'], $token)
) {
    http_response_code(403);
    echo json_encode(array('pesan' => 'Muat ulang halaman dan pastikan Anda masuk sebagai admin.'));
    exit;
}
session_write_close();

$idMapel = filter_input(INPUT_POST, 'mapel', FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
$kelas = $_POST['kelas'] ?? '';
$ids = filter_input(INPUT_POST, 'ids', FILTER_VALIDATE_INT,
    array('flags' => FILTER_REQUIRE_ARRAY, 'options' => array('min_range' => 1)));
if (!$idMapel || !is_string($kelas) || trim($kelas) === '' || !$ids || in_array(false, $ids, true)) {
    http_response_code(400);
    echo json_encode(array('pesan' => 'Pilih kelas dan mata pelajaran yang akan dipulihkan.'));
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $hasil = pulihkanNilaiUjian($koneksi, $idMapel, $kelas, $datetime, $ids);
    echo json_encode($hasil);
} catch (Throwable $error) {
    error_log('Pemulihan nilai gagal: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(array('pesan' => 'Hasil gagal disimpan. Silakan coba lagi.'));
}

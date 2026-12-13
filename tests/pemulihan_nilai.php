<?php

if (PHP_SAPI !== 'cli') {
    exit;
}

require __DIR__ . '/../config/functions.crud.php';
require __DIR__ . '/../config/functions.ujian.php';

function periksa($kondisi, $pesan)
{
    if (!$kondisi) {
        throw new RuntimeException($pesan);
    }
}

periksa(function_exists('pulihkanNilaiUjian'), 'Hasil ujian yang tertinggal belum dapat dipulihkan.');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('ANTCBT_TEST_DB_NAME');
periksa($database, 'Tentukan basis data pengujian melalui ANTCBT_TEST_DB_NAME.');
$koneksi = mysqli_connect(
    getenv('ANTCBT_TEST_DB_HOST') ?: '127.0.0.1',
    getenv('ANTCBT_TEST_DB_USER') ?: 'root',
    getenv('ANTCBT_TEST_DB_PASSWORD') ?: '',
    $database
);

// Semua tabel pengujian hanya hidup dalam koneksi ini.
$fixture = [
    "CREATE TEMPORARY TABLE siswa (id_siswa INT PRIMARY KEY, id_kelas VARCHAR(20))",
    "CREATE TEMPORARY TABLE mapel (id_mapel INT PRIMARY KEY, tampil_pg INT, tampil_esai INT, bobot_pg INT)",
    "CREATE TEMPORARY TABLE ujian (id_ujian INT PRIMARY KEY, id_mapel INT, tgl_ujian DATETIME, tgl_selesai DATETIME, lama_ujian INT)",
    "CREATE TEMPORARY TABLE soal (id_soal INT PRIMARY KEY, id_mapel INT, jenis INT, jawaban CHAR(1))",
    "CREATE TEMPORARY TABLE jawaban (id_jawaban INT AUTO_INCREMENT PRIMARY KEY, id_ujian INT, id_mapel INT, id_siswa INT, id_soal INT, jenis INT, jawaban CHAR(1), esai TEXT)",
    "CREATE TEMPORARY TABLE nilai (id_nilai INT PRIMARY KEY, id_mapel INT, id_siswa INT, id_ujian INT, id_soal TEXT, ujian_mulai VARCHAR(20), ujian_berlangsung VARCHAR(20), ujian_selesai VARCHAR(20), jml_benar INT, jml_salah INT, skor DECIMAL(6,2), total DECIMAL(6,2), nilai_esai DECIMAL(6,2), jawaban TEXT, jawaban_esai TEXT, online INT) ENGINE=InnoDB",
    "CREATE TEMPORARY TABLE log (id_siswa INT, type VARCHAR(20), text VARCHAR(20), date VARCHAR(20)) ENGINE=InnoDB",
    "INSERT INTO siswa VALUES (1,'XI RPL'),(2,'XI RPL'),(3,'XI TKJ'),(4,'XI RPL')",
    "INSERT INTO mapel VALUES (1,2,1,70),(2,1,0,100)",
    "INSERT INTO ujian VALUES (20,1,'2026-12-04 08:00:00','2026-12-04 10:00:00',120),(30,1,'2026-12-13 08:00:00','2026-12-13 10:00:00',120),(40,1,'2026-12-13 08:00:00','2026-12-13 09:00:00',120)",
    "INSERT INTO soal VALUES (101,1,1,'A'),(102,1,1,'B'),(103,1,1,'C'),(201,1,2,NULL),(301,2,1,'D')",
    "INSERT INTO nilai (id_nilai,id_mapel,id_siswa,id_ujian,id_soal,ujian_mulai,ujian_berlangsung,ujian_selesai,skor,nilai_esai,online) VALUES
        (1,1,1,10,'101,102,201,','2026-12-04 08:00:00','2026-12-04 08:19:00',NULL,NULL,7,1),
        (2,1,2,20,'101,102,201,','2026-12-04 08:00:00','2026-12-04 08:49:00','',NULL,NULL,0),
        (3,1,1,30,'101,102,201,','2026-12-13 08:30:00','2026-12-13 08:45:00',NULL,NULL,NULL,1),
        (4,1,1,40,'101,102,201,','2026-12-13 08:30:00','2026-12-13 08:45:00',NULL,NULL,NULL,1),
        (5,1,3,10,'101,102,201,','2026-12-04 08:00:00','2026-12-04 08:19:00',NULL,NULL,NULL,0),
        (6,1,4,10,'101,102,201,','2026-12-04 08:00:00','2026-12-04 08:19:00',NULL,NULL,NULL,0),
        (7,1,4,20,'101,102,201,','2026-12-04 08:00:00','2026-12-04 08:49:00','2026-12-04 09:00:00',70,NULL,0),
        (8,1,2,10,'101,999,201,','2026-12-04 08:00:00','2026-12-04 08:19:00',NULL,NULL,NULL,0),
        (9,2,1,11,NULL,'2026-12-04 08:00:00','2026-12-04 08:20:00',NULL,NULL,NULL,0),
        (10,1,2,12,NULL,'2026-12-04 08:00:00','2026-12-04 08:20:00',NULL,NULL,NULL,0)",
    "INSERT INTO jawaban (id_ujian,id_mapel,id_siswa,id_soal,jenis,jawaban,esai) VALUES
        (10,1,1,101,1,'A',NULL),(10,1,1,103,1,'C',NULL),(10,1,1,201,2,NULL,'Baris 1\r\nBaris 2'),
        (30,1,1,102,1,'B',NULL),(40,1,1,102,1,'B',NULL),(10,1,3,101,1,'A',NULL),(10,1,4,101,1,'X',NULL),
        (20,1,2,201,2,NULL,'Esai saja'),(10,1,2,101,1,'A',NULL),(11,2,1,301,1,'D',NULL),(12,1,2,101,1,'A',NULL)",
];
foreach ($fixture as $sql) {
    mysqli_query($koneksi, $sql);
}

$sekarang = '2026-12-13 09:30:00';
periksa(array_keys(daftarNilaiYangBisaDipulihkan($koneksi, 1, 'XI RPL', $sekarang)) === [1, 2, 8, 10],
    'Calon harus berasal dari filter yang dipilih, sudah lewat waktu, dan memiliki jawaban.');

$hasil = pulihkanNilaiUjian($koneksi, 1, 'XI RPL', $sekarang, range(1, 10));
periksa($hasil === ['dipulihkan' => 2, 'dilewati' => 8], 'Ringkasan harus sesuai dengan jumlah hasil yang ditulis.');
$nilai = fetch($koneksi, 'nilai', ['id_nilai' => 1]);
periksa($nilai['ujian_selesai'] === '2026-12-04 08:19:00' && (int) $nilai['online'] === 0,
    'Waktu selesai mengikuti aktivitas terakhir dan status online ditutup.');
periksa((float) $nilai['skor'] === 35.0 && (int) $nilai['jml_benar'] === 1 && (int) $nilai['jml_salah'] === 1,
    'PG hanya memakai soal yang diberikan dan jawaban dari percobaan yang dipulihkan.');
periksa((float) $nilai['total'] === 42.0 && unserialize($nilai['jawaban_esai']) === [201 => "Baris 1\nBaris 2"],
    'Nilai esai yang sudah ada dan isi jawaban esai tetap tersedia.');

$nilaiEsai = fetch($koneksi, 'nilai', ['id_nilai' => 2]);
periksa($nilaiEsai['ujian_selesai'] === '2026-12-04 08:49:00' && (float) $nilaiEsai['skor'] === 0.0,
    'Jawaban esai saja tetap dapat dipulihkan.');
foreach ([3, 4, 5, 6, 8, 9, 10] as $id) {
    periksa(fetch($koneksi, 'nilai', ['id_nilai' => $id])['ujian_selesai'] === null,
        "Data di luar cakupan atau tanpa dasar penilaian harus dilewati ($id).");
}
periksa((float) fetch($koneksi, 'nilai', ['id_nilai' => 7])['skor'] === 70.0,
    'Nilai yang sudah selesai tidak dihitung ulang.');

$hasilUlang = pulihkanNilaiUjian($koneksi, 1, 'XI RPL', $sekarang, [1, 2]);
periksa($hasilUlang === ['dipulihkan' => 0, 'dilewati' => 2], 'Pengiriman ulang hanya melewati hasil yang sudah selesai.');
periksa(rowcount($koneksi, 'log') === 2, 'Pengulangan permintaan tidak membuat catatan pemulihan tambahan.');

pulihkanNilaiUjian($koneksi, 2, 'XI RPL', $sekarang, [9]);
periksa((float) fetch($koneksi, 'nilai', ['id_nilai' => 9])['skor'] === 100.0,
    'Data lama tanpa daftar soal tetap dapat dipulihkan jika seluruh bank adalah paket soalnya.');

periksa(selesaikanUjian($koneksi, 3, $sekarang, '2026-12-13', '09:30:00'),
    'Alur Selesai biasa tetap dapat memproses ujian aktif.');
$nilaiNormal = fetch($koneksi, 'nilai', ['id_nilai' => 3]);
periksa($nilaiNormal['ujian_selesai'] === $sekarang && (float) $nilaiNormal['skor'] === 35.0,
    'Alur Selesai biasa memakai waktu pengiriman dan jawaban peserta pada ujian tersebut.');

echo "Pemulihan nilai lulus.\n";

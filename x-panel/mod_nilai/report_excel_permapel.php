<?php
// Mencegah bug infinite loop OPcache (zend_ssa_range_widening) di PHP 7.3 saat mengompilasi PhpSpreadsheet
if (function_exists('ini_set')) {
    @ini_set('opcache.enable', '0');
}

require("../../config/config.default.php");
require("../../config/functions.crud.php");
require '../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

if (empty($_SESSION['id_pengawas'])) {
    header('Location: ../login.php');
    exit;
}

$id_ujian = isset($_GET['m']) ? trim((string) $_GET['m']) : '';
$id_kelas = isset($_GET['k']) ? trim((string) $_GET['k']) : '';

if ($id_ujian === '' || !ctype_digit($id_ujian)) {
    http_response_code(400);
    exit('Parameter mata pelajaran/bank soal tidak valid.');
}

$id_ujian_sql = mysqli_real_escape_string($koneksi, $id_ujian);
$id_kelas_sql = mysqli_real_escape_string($koneksi, $id_kelas);

$mapel = fetch($koneksi, 'mapel', ['id_mapel' => $id_ujian_sql]);
if (!$mapel) {
    http_response_code(404);
    exit('Data mata pelajaran/bank soal tidak ditemukan.');
}

// mapel.nama menyimpan kode_mapel pada tabel mata_pelajaran (fallback ke mapel.kode jika tidak cocok)
$mata_pelajaran = fetch($koneksi, 'mata_pelajaran', ['kode_mapel' => mysqli_real_escape_string($koneksi, (string) $mapel['nama'])]);
if (!$mata_pelajaran && !empty($mapel['kode'])) {
    $mata_pelajaran = fetch($koneksi, 'mata_pelajaran', ['kode_mapel' => mysqli_real_escape_string($koneksi, (string) $mapel['kode'])]);
}
$id_mapel = (int) $mapel['id_mapel'];
$jenis = fetch($koneksi, 'jenis', ['status' => 'aktif']);

// Ambil daftar soal PG & Esai secara terpisah agar nomor kolom jawaban selalu akurat
$soal_pg = [];
$soal_esai = [];
$query_soal = mysqli_query($koneksi, "SELECT id_soal, nomor, jawaban, jenis FROM soal WHERE id_mapel = '$id_mapel' ORDER BY nomor ASC, id_soal ASC");
if ($query_soal) {
    $no_pg = 1;
    $no_esai = 1;
    while ($s = mysqli_fetch_assoc($query_soal)) {
        if ((string) $s['jenis'] === '2') {
            $soal_esai[(int) $s['id_soal']] = $no_esai++;
        } else {
            $soal_pg[(int) $s['id_soal']] = [
                'no' => $no_pg++,
                'jawaban' => $s['jawaban'],
            ];
        }
    }
}

$jml_pg = max(0, (int) $mapel['jml_soal'], count($soal_pg));
$jml_esai = max(0, (int) $mapel['jml_esai'], count($soal_esai));

$ajaran = (date('m') >= 7 && date('m') <= 12) ? date('Y') . "/" . (date('Y') + 1) : (date('Y') - 1) . "/" . date('Y');
$kelas_slug = ($id_kelas !== '') ? $id_kelas : 'SEMUA_KELAS';
$file_name = "NILAI_" . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $kelas_slug . "_" . $mapel['nama']) . ".xlsx";

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Header Laporan
$nama_jenis_display = !empty($jenis['nama']) ? strtoupper((string) $jenis['nama']) : 'UJIAN';
$nama_sekolah_display = !empty($setting['sekolah']) ? strtoupper((string) $setting['sekolah']) : 'SEKOLAH';

$sheet->setCellValue('A1', 'DAFTAR NILAI')->mergeCells('A1:I1');
$sheet->setCellValue('A2', $nama_jenis_display)->mergeCells('A2:I2');
$sheet->setCellValue('A3', $nama_sekolah_display)->mergeCells('A3:I3');
$sheet->setCellValue('A4', 'TAHUN PELAJARAN ' . $ajaran)->mergeCells('A4:I4');

// Atur gaya header laporan
$sheet->getStyle('A1:A4')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 14,
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
    ],
]);

$nama_mapel_display = !empty($mata_pelajaran['nama_mapel']) ? $mata_pelajaran['nama_mapel'] : $mapel['nama'];
$kelas_display = ($id_kelas !== '') ? $id_kelas : 'Semua Kelas';
$sheet->setCellValue('A6', 'Mata Pelajaran: ' . $nama_mapel_display);
$sheet->setCellValue('A7', 'Kelas: ' . $kelas_display . ' | Jumlah Soal: ' . $jml_pg . ' PG / ' . $jml_esai . ' Esai');

// Header Tabel (9 kolom tetap A-I)
$headers = ['No.', 'NIS', 'Nama', 'Kelas', 'Benar', 'Salah', 'Nilai PG', 'Nilai Esai', 'Total'];
$fixedColCount = count($headers);
$colNum = 1;
foreach ($headers as $header) {
    $colLetter = Coordinate::stringFromColumnIndex($colNum++);
    $sheet->setCellValue($colLetter . '9', $header);
}

// Tambahkan kolom untuk jawaban PG dan atur lebarnya
for ($i = 1; $i <= $jml_pg; $i++) {
    $colLetter = Coordinate::stringFromColumnIndex($colNum++);
    $sheet->setCellValue($colLetter . '9', 'S' . $i);
    $sheet->getColumnDimension($colLetter)->setWidth(4.25);
}

// Tambahkan kolom untuk jawaban Esai
for ($i = 1; $i <= $jml_esai; $i++) {
    $colLetter = Coordinate::stringFromColumnIndex($colNum++);
    $sheet->setCellValue($colLetter . '9', 'E' . $i);
    $sheet->getColumnDimension($colLetter)->setWidth(20); // Beri lebar lebih untuk esai
}

$sheet->getColumnDimension('A')->setWidth(6);
$sheet->getColumnDimension('B')->setWidth(15);
$sheet->getColumnDimension('C')->setAutoSize(true);
$sheet->getColumnDimension('D')->setWidth(14);
$sheet->getColumnDimension('E')->setWidth(9);
$sheet->getColumnDimension('F')->setWidth(9);
$sheet->getColumnDimension('G')->setWidth(11);
$sheet->getColumnDimension('H')->setWidth(11);
$sheet->getColumnDimension('I')->setWidth(11);

// Kolom terakhir tabel = kolom tetap (A-I) + kolom PG + kolom Esai
$lastColLetter = Coordinate::stringFromColumnIndex($fixedColCount + $jml_pg + $jml_esai);

// Atur gaya header tabel
$sheet->getStyle('A9:' . $lastColLetter . '9')->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['argb' => 'FFFFFF'],
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['argb' => '4CAF50'],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
        ],
    ],
]);

// Fetch Data Siswa: jika kelas dipilih, tampilkan semua siswa di kelas tsb; jika kosong, tampilkan semua peserta yang memiliki nilai pada mapel ini
if ($id_kelas !== '') {
    $siswaQ = mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_kelas = '$id_kelas_sql' ORDER BY nisn ASC, nama ASC");
} else {
    $siswaQ = mysqli_query($koneksi, "SELECT s.* FROM siswa s INNER JOIN nilai n ON s.id_siswa = n.id_siswa WHERE n.id_mapel = '$id_mapel' GROUP BY s.id_siswa ORDER BY s.id_kelas ASC, s.nisn ASC, s.nama ASC");
}

if (!$siswaQ) {
    http_response_code(500);
    exit('Gagal mengambil data siswa: ' . mysqli_error($koneksi));
}

$row = 10;
$no = 1;

while ($siswa = mysqli_fetch_assoc($siswaQ)) {
    $id_siswa = (int) $siswa['id_siswa'];
    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValueExplicit('B' . $row, (string) $siswa['nis'], DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('C' . $row, (string) $siswa['nama'], DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('D' . $row, (string) $siswa['id_kelas'], DataType::TYPE_STRING);

    $query_nilai = mysqli_query($koneksi, "SELECT * FROM nilai WHERE id_mapel = '$id_mapel' AND id_siswa = '$id_siswa' ORDER BY id_nilai DESC LIMIT 1");
    if ($query_nilai && mysqli_num_rows($query_nilai) > 0) {
        $nilai = mysqli_fetch_assoc($query_nilai);
        $nilai_pg = is_numeric($nilai['skor']) ? round((float) $nilai['skor'], 2) : 0;
        $nilai_esai = is_numeric($nilai['nilai_esai']) ? round((float) $nilai['nilai_esai'], 2) : 0;
        $nilai_total = is_numeric($nilai['total']) ? round((float) $nilai['total'], 2) : round($nilai_pg + $nilai_esai, 2);

        $sheet->setCellValue('E' . $row, (int) $nilai['jml_benar']);
        $sheet->setCellValue('F' . $row, (int) $nilai['jml_salah']);
        $sheet->setCellValue('G' . $row, $nilai_pg);
        $sheet->setCellValue('H' . $row, $nilai_esai);
        $sheet->setCellValue('I' . $row, $nilai_total);
        $sheet->getStyle('G' . $row . ':I' . $row)->getNumberFormat()->setFormatCode('0.00');

        // Jawaban PG
        if (!empty($nilai['jawaban'])) {
            $jawaban_pg = @unserialize($nilai['jawaban']);
            if (is_array($jawaban_pg)) {
                foreach ($jawaban_pg as $id_soal_key => $jawaban_siswa) {
                    $id_soal_int = (int) $id_soal_key;
                    if (isset($soal_pg[$id_soal_int])) {
                        $detail_soal = $soal_pg[$id_soal_int];
                        $nomor_soal_urut = $detail_soal['no'];
                        if ($nomor_soal_urut >= 1 && $nomor_soal_urut <= $jml_pg) {
                            $kunci_jawaban = $detail_soal['jawaban'];
                            $col_index = $fixedColCount + $nomor_soal_urut;
                            $column = Coordinate::stringFromColumnIndex($col_index);

                            $warna = ($jawaban_siswa == $kunci_jawaban) ? '00FF00' : (($jawaban_siswa == 'X') ? 'FFEB3B' : 'F44336');
                            $sheet->setCellValueExplicit($column . $row, (string) $jawaban_siswa, DataType::TYPE_STRING);
                            $sheet->getStyle($column . $row)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setARGB($warna);
                        }
                    }
                }
            }
        }

        // Jawaban Esai
        if ($jml_esai > 0 && !empty($nilai['jawaban_esai'])) {
            $jawaban_esai = @unserialize($nilai['jawaban_esai']);
            if (is_array($jawaban_esai)) {
                $start_col_esai_index = $fixedColCount + $jml_pg + 1;
                $used_esai_slots = [];
                foreach ($jawaban_esai as $id_soal_key => $value) {
                    $id_soal_int = (int) $id_soal_key;
                    $urut_esai = isset($soal_esai[$id_soal_int]) ? $soal_esai[$id_soal_int] : null;
                    if ($urut_esai === null) {
                        for ($slot = 1; $slot <= $jml_esai; $slot++) {
                            if (!isset($used_esai_slots[$slot])) {
                                $urut_esai = $slot;
                                break;
                            }
                        }
                    }
                    if ($urut_esai !== null && $urut_esai >= 1 && $urut_esai <= $jml_esai) {
                        $used_esai_slots[$urut_esai] = true;
                        $col_index = $start_col_esai_index + $urut_esai - 1;
                        $column_letter = Coordinate::stringFromColumnIndex($col_index);

                        $sheet->setCellValueExplicit($column_letter . $row, (string) $value, DataType::TYPE_STRING);
                        $sheet->getStyle($column_letter . $row)->getAlignment()->setWrapText(true);
                    }
                }
            }
        }
    } else {
        $sheet->setCellValue('E' . $row, 'Tidak mengikuti ujian')->mergeCells('E' . $row . ':' . $lastColLetter . $row);
    }

    $row++;
}

// Terapkan border dan perataan ke seluruh tabel data (hindari rentang terbalik jika 0 siswa)
$lastRow = $row - 1;

$sheet->getStyle('A9:' . $lastColLetter . $lastRow)->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => '000000'],
        ],
    ],
]);

if ($lastRow >= 10) {
    $sheet->getStyle('A10:' . $lastColLetter . $lastRow)->applyFromArray([
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
    ]);

    // Atur perataan kiri khusus untuk kolom Nama
    $sheet->getStyle('C10:C' . $lastRow)->applyFromArray([
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_LEFT,
        ],
    ]);
}

$writer = new Xlsx($spreadsheet);

while (ob_get_level() > 0) {
    ob_end_clean();
}

// Header untuk unduhan file
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$file_name\"");
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit;

<?php
require("config/config.default.php");
require("config/config.function.php");
//cek_session_admin();
//Make sure that it is a POST request.
$detail = (isset($_GET['detail']) and $_GET['detail'] == '1');
if ($detail) {
    header('Content-Type: application/json');
}

$token = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
$cektoken = 0;
if ($token !== '' && $koneksi) {
    $stmtToken = mysqli_prepare($koneksi, "SELECT token_api FROM setting WHERE token_api = ? LIMIT 1");
    if ($stmtToken) {
        mysqli_stmt_bind_param($stmtToken, "s", $token);
        mysqli_stmt_execute($stmtToken);
        mysqli_stmt_store_result($stmtToken);
        $cektoken = mysqli_stmt_num_rows($stmtToken);
        mysqli_stmt_close($stmtToken);
    }
}

if ($cektoken == 0) {
    if ($detail) {
        echo json_encode(['status' => 'gagal', 'pesan' => 'Token tidak valid']);
    } else {
        echo "<script>location.href='.'</script>";
    }
    exit;
}

try {
    if (strcasecmp($_SERVER['REQUEST_METHOD'], 'POST') != 0) {
        throw new Exception('Request method must be POST!');
    }

    //Make sure that the content type of the POST request has been set to application/json
    $contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
    if (stripos($contentType, 'application/json') !== 0) {
        throw new Exception('Content type must be: application/json');
    }

    //Receive the RAW post data.
    $content = trim(file_get_contents("php://input"));

    //Attempt to decode the incoming RAW post data from JSON.
    $decoded = json_decode($content, true);

    //If json_decode failed, the JSON is invalid.
    if (!is_array($decoded)) {
        throw new Exception('Received content contained invalid JSON!');
    }

    // Cek kolom opsional nilai_esai & nilai_esai2 agar tetap kompatibel dengan skema pusat
    $existingCols = [];
    $colRes = mysqli_query($koneksi, "SHOW COLUMNS FROM nilai");
    if ($colRes) {
        while ($col = mysqli_fetch_assoc($colRes)) {
            $existingCols[$col['Field']] = true;
        }
    }
    $hasNilaiEsai = isset($existingCols['nilai_esai']);
    $hasNilaiEsai2 = isset($existingCols['nilai_esai2']);

    $stmtCek = mysqli_prepare(
        $koneksi,
        "SELECT id_nilai FROM nilai WHERE id_siswa = ? AND id_ujian = ? AND id_mapel = ? LIMIT 1"
    );
    if (!$stmtCek) {
        throw new Exception('Gagal menyiapkan query cek nilai: ' . mysqli_error($koneksi));
    }

    $insertCols = [
        'id_ujian', 'id_mapel', 'id_siswa', 'kode_ujian',
        'ujian_mulai', 'ujian_berlangsung', 'ujian_selesai',
        'jml_benar', 'jml_salah', 'skor', 'total',
        'ipaddress', 'hasil', 'jawaban', 'jawaban_esai'
    ];
    $insertTypes = 'iiissssiisssiss';
    if ($hasNilaiEsai) {
        $insertCols[] = 'nilai_esai';
        $insertTypes .= 's';
    }
    if ($hasNilaiEsai2) {
        $insertCols[] = 'nilai_esai2';
        $insertTypes .= 's';
    }

    $placeholders = implode(',', array_fill(0, count($insertCols), '?'));
    $insertSql = "INSERT INTO nilai (" . implode(',', $insertCols) . ") VALUES (" . $placeholders . ")";
    $stmtInsert = mysqli_prepare($koneksi, $insertSql);
    if (!$stmtInsert) {
        mysqli_stmt_close($stmtCek);
        throw new Exception('Gagal menyiapkan query insert nilai: ' . mysqli_error($koneksi));
    }

    $masuk = $ada = $gagal = 0;
    $errors = array();

    foreach ($decoded as $nilai) {
        if (!is_array($nilai)) {
            $gagal++;
            if (count($errors) < 5) {
                $errors[] = 'Format item nilai tidak valid.';
            }
            continue;
        }

        $id_ujian = isset($nilai['id_ujian']) ? (int) $nilai['id_ujian'] : 0;
        $id_mapel = isset($nilai['id_mapel']) ? (int) $nilai['id_mapel'] : 0;
        $id_siswa = isset($nilai['id_siswa']) ? (int) $nilai['id_siswa'] : 0;

        mysqli_stmt_bind_param($stmtCek, "iii", $id_siswa, $id_ujian, $id_mapel);
        mysqli_stmt_execute($stmtCek);
        mysqli_stmt_store_result($stmtCek);
        $cek = mysqli_stmt_num_rows($stmtCek);
        if ($cek <> 0) {
            $ada++;
            continue;
        }

        $kode_ujian = isset($nilai['kode_ujian']) ? (string) $nilai['kode_ujian'] : '';
        $ujian_mulai = isset($nilai['ujian_mulai']) ? (string) $nilai['ujian_mulai'] : '';
        $ujian_berlangsung = isset($nilai['ujian_berlangsung']) && $nilai['ujian_berlangsung'] !== null ? (string) $nilai['ujian_berlangsung'] : null;
        $ujian_selesai = isset($nilai['ujian_selesai']) && $nilai['ujian_selesai'] !== null ? (string) $nilai['ujian_selesai'] : null;
        $jml_benar = (isset($nilai['jml_benar']) && $nilai['jml_benar'] !== '' && $nilai['jml_benar'] !== null) ? (int) $nilai['jml_benar'] : 0;
        $jml_salah = (isset($nilai['jml_salah']) && $nilai['jml_salah'] !== '' && $nilai['jml_salah'] !== null) ? (int) $nilai['jml_salah'] : 0;
        $skor = isset($nilai['skor']) && $nilai['skor'] !== null ? (string) $nilai['skor'] : '0';
        $total = isset($nilai['total']) && $nilai['total'] !== null ? (string) $nilai['total'] : '0';
        $ipaddress = isset($nilai['ipaddress']) && $nilai['ipaddress'] !== null ? (string) $nilai['ipaddress'] : null;
        $hasil = (isset($nilai['hasil']) && $nilai['hasil'] !== '' && $nilai['hasil'] !== null) ? (int) $nilai['hasil'] : 0;
        $jawaban = isset($nilai['jawaban']) && $nilai['jawaban'] !== null ? (string) $nilai['jawaban'] : null;
        $jawaban_esai = isset($nilai['jawaban_esai']) && $nilai['jawaban_esai'] !== null ? (string) $nilai['jawaban_esai'] : null;

        $bindVals = [
            $id_ujian, $id_mapel, $id_siswa, $kode_ujian,
            $ujian_mulai, $ujian_berlangsung, $ujian_selesai,
            $jml_benar, $jml_salah, $skor, $total,
            $ipaddress, $hasil, $jawaban, $jawaban_esai,
        ];
        if ($hasNilaiEsai) {
            $bindVals[] = isset($nilai['nilai_esai']) && $nilai['nilai_esai'] !== null ? (string) $nilai['nilai_esai'] : null;
        }
        if ($hasNilaiEsai2) {
            $bindVals[] = isset($nilai['nilai_esai2']) && $nilai['nilai_esai2'] !== null ? (string) $nilai['nilai_esai2'] : null;
        }

        $bindArgs = [$stmtInsert, $insertTypes];
        foreach ($bindVals as &$valRef) {
            $bindArgs[] = &$valRef;
        }
        unset($valRef);
        call_user_func_array('mysqli_stmt_bind_param', $bindArgs);

        if (mysqli_stmt_execute($stmtInsert)) {
            $masuk++;
        } else {
            $gagal++;
            if (count($errors) < 5) {
                $errors[] = mysqli_stmt_error($stmtInsert);
            }
        }
    }

    mysqli_stmt_close($stmtCek);
    mysqli_stmt_close($stmtInsert);

    if ($detail) {
        if ($gagal == 0) {
            $status = 'berhasil';
        } elseif ($masuk == 0 and $ada == 0) {
            $status = 'gagal';
        } else {
            $status = 'sebagian';
        }
        echo json_encode([
            'status' => $status,
            'masuk' => $masuk,
            'ada' => $ada,
            'gagal' => $gagal,
            'error' => $errors
        ]);
    } else {
        echo ($gagal == 0) ? "berhasil" : "gagal";
    }
} catch (Exception $e) {
    if ($detail) {
        echo json_encode(['status' => 'gagal', 'pesan' => $e->getMessage()]);
    } else {
        echo 'gagal';
    }
}

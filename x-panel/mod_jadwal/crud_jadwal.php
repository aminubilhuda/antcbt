<?php
require("../../config/config.default.php");
require("../../config/config.function.php");
require("../../config/functions.crud.php");
cek_session_guru();
(isset($_GET['pg'])) ? $pg = $_GET['pg'] : $pg = '';
if ($pg == 'ubah') {
    $wkt = explode(" ",  $_POST['tgl_ujian']);
    $wkt_ujian = $wkt[1];
    $id = $_POST['idm'];
    $acak = (isset($_POST['acak'])) ? 1 : 0;
    $token = (isset($_POST['token'])) ? 1 : 0;
    $hasil = (isset($_POST['hasil'])) ? 1 : 0;
    $acakopsi = (isset($_POST['acakopsi'])) ? 1 : 0;
    $reset = (isset($_POST['reset'])) ? 1 : 0;
    $data = [
        'lama_ujian'         => $_POST['lama_ujian'],
        'tgl_ujian'        => $_POST['tgl_ujian'],
        'tgl_selesai'        => $_POST['tgl_selesai'],
        'waktu_ujian' => $wkt_ujian,
        'sesi'       => $_POST['sesi'],
        'acak'        => $acak,
        'token'        => $token,
        'hasil'        => $hasil,
        'ulang'        => $acakopsi,
        'reset'        => $reset,
        'waktuselesai' => $_POST['waktuselesai']
    ];
    $exec = update($koneksi, 'ujian', $data, ['id_ujian' => $id]);
    echo mysqli_error($koneksi);
}
if ($pg == 'tambah') {
    $output = array();
    foreach ($_POST['idmapel'] as $idmapel) {
        $wkt = explode(" ",  $_POST['tgl_ujian']);
        $wkt_ujian = $wkt[1];
        $acak = (isset($_POST['acak'])) ? 1 : 0;
        $token = (isset($_POST['token'])) ? 1 : 0;
        $hasil = (isset($_POST['hasil'])) ? 1 : 0;
        $acakopsi = (isset($_POST['acakopsi'])) ? 1 : 0;
        $reset = (isset($_POST['reset'])) ? 1 : 0;
        $bank = fetch($koneksi, 'mapel', ['id_mapel' => $idmapel]);
        $data = [
            'id_pk'     => $bank['idpk'],
            'id_mapel'         => $idmapel,
            'nama'          => $bank['kode'],
            'jml_soal'   => $bank['jml_soal'],
            'jml_esai'         => $bank['jml_esai'],
            'lama_ujian'         => $_POST['lama_ujian'],
            'tgl_ujian'        => $_POST['tgl_ujian'],
            'tgl_selesai'        => $_POST['tgl_selesai'],
            'waktu_ujian'     => $wkt_ujian,
            'level'     => $bank['level'],
            'sesi'       => $_POST['sesi'],
            'acak'        => $acak,
            'token'        => $token,
            'status'        => 1,
            'bobot_pg'        => $bank['bobot_pg'],
            'bobot_esai'        => $bank['bobot_esai'],
            'id_guru'        => $_SESSION['id_pengawas'],
            'tampil_pg'        => $bank['tampil_pg'],
            'tampil_esai'        => $bank['tampil_esai'],
            'hasil'        => $hasil,
            'kelas'        => $bank['kelas'],
            'opsi'        => $bank['opsi'],
            'kode_ujian'        => $_POST['kode_ujian'],
            'kkm'        => $bank['kkm'],
            'ulang'        => $acakopsi,
            'soal_agama'        => $bank['soal_agama'],
            'kode_nama'        => $bank['kode'],
            'reset'        => $reset,
            'waktuselesai' => $_POST['waktuselesai']
        ];
        $cek = rowcount($koneksi, 'ujian', ['kode_nama' => $bank['kode'], 'sesi' => $_POST['sesi']]);
        if ($cek > 0) {
            $output[] = "jadwal sudah ada";
        } else {
            $exec = insert($koneksi, 'ujian', $data);
            if ($exec) {
                $output[] = 'OK';
            } else {
                $output[] = mysqli_error($koneksi);
            }
        }
    }
    echo json_encode($output);
}
if ($pg == 'tambahsusulan') {
    $wkt = explode(" ",  $_POST['tgl_ujian']);
    $wkt_ujian = $wkt[1];
    $acak = (isset($_POST['acak'])) ? 1 : 0;
    $token = (isset($_POST['token'])) ? 1 : 0;
    $hasil = (isset($_POST['hasil'])) ? 1 : 0;
    $acakopsi = (isset($_POST['acakopsi'])) ? 1 : 0;
    $reset = (isset($_POST['reset'])) ? 1 : 0;
    
    $dibuat = 0;
    $sudahada = 0;
    $gagal = '';
    $mapel = mysqli_query($koneksi, "SELECT * FROM mapel WHERE status = '1'");
    while ($bank = mysqli_fetch_assoc($mapel)) {
        $data = [
            'id_pk'     => $bank['idpk'],
            'id_mapel'         => $bank['id_mapel'],
            'nama'          => $bank['kode'],
            'jml_soal'   => $bank['jml_soal'],
            'jml_esai'         => $bank['jml_esai'],
            'lama_ujian'         => $_POST['lama_ujian'],
            'tgl_ujian'        => $_POST['tgl_ujian'],
            'tgl_selesai'        => $_POST['tgl_selesai'],
            'waktu_ujian'     => $wkt_ujian,
            'level'     => $bank['level'],
            'sesi'       => $_POST['sesi'],
            'acak'        => $acak,
            'token'        => $token,
            'status'        => 1,
            'bobot_pg'        => $bank['bobot_pg'],
            'bobot_esai'        => $bank['bobot_esai'],
            'id_guru'        => $_SESSION['id_pengawas'],
            'tampil_pg'        => $bank['tampil_pg'],
            'tampil_esai'        => $bank['tampil_esai'],
            'hasil'        => $hasil,
            'kelas'        => $bank['kelas'],
            'opsi'        => $bank['opsi'],
            'kode_ujian'        => $_POST['kode_ujian'],
            'kkm'        => $bank['kkm'],
            'ulang'        => $acakopsi,
            'soal_agama'        => $bank['soal_agama'],
            'kode_nama'        => $bank['kode'],
            'reset'        => $reset,
            'waktuselesai' => $_POST['waktuselesai']
        ];
        $cek = rowcount($koneksi, 'ujian', ['kode_nama' => $bank['kode'], 'sesi' => $_POST['sesi']]);
        if ($cek > 0) {
            $sudahada++;
        } else {
            $exec = insert($koneksi, 'ujian', $data);
            if ($exec) {
                $dibuat++;
            } else {
                $gagal = mysqli_error($koneksi);
            }
        }
    }
    echo json_encode(['dibuat' => $dibuat, 'sudahada' => $sudahada, 'gagal' => $gagal]);
}
if ($pg == 'aktivasi') {
    foreach ($_POST['ujian'] as $ujian) {
        if ($_POST['aksi'] <> 'hapus') {
            $exec = update($koneksi, 'ujian', ['status' => $_POST['aksi'], 'sesi' => $_POST['sesi']], ['id_ujian' => $ujian]);
            if ($exec) {
                echo "update";
            }
        } else {
            $exec = delete($koneksi, 'ujian', ['id_ujian' => $ujian]);
            if ($exec) {
                echo "hapus";
            }
        }
    }
}
if ($pg == 'hapuskabeh') {
    $exec = mysqli_query($koneksi, "DELETE FROM ujian");
    if ($exec) {
        echo "hapus";
    }
}
if ($pg == 'token') {
    function create_random($length)
    {
        $data = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $string = '';
        for ($i = 0; $i < $length; $i++) {
            $pos = rand(0, strlen($data) - 1);
            $string .= $data[$pos];
        }
        return $string;
    }
    $token = create_random(6);
    $now = date('Y-m-d H:i:s');
    echo $token;
    $cek = rowcount($koneksi, 'token');
    if ($cek <> 0) {
        $query = fetch($koneksi, 'token');
        $time = $query['time'];
        $tgl = buat_tanggal('H:i:s', $time);
        $exec = update($koneksi, 'token', ['token' => $token, 'time' => $now], ['id_token' => 1]);
    } else {
        $exec = insert($koneksi, 'token', ['token' => $token, 'masa_berlaku' => '00:15:00']);
    }
}

function ensureFormatJadwalTable($koneksi)
{
    $sql = "CREATE TABLE IF NOT EXISTS `format_jadwal` (
        `id_format` int(11) NOT NULL AUTO_INCREMENT,
        `nama_format` varchar(100) NOT NULL,
        `kode_ujian` varchar(30) DEFAULT '',
        `acak` tinyint(1) NOT NULL DEFAULT 1,
        `acakopsi` tinyint(1) NOT NULL DEFAULT 1,
        `token` tinyint(1) NOT NULL DEFAULT 0,
        `hasil` tinyint(1) NOT NULL DEFAULT 0,
        `reset` tinyint(1) NOT NULL DEFAULT 0,
        `slots` text NOT NULL,
        `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id_format`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($koneksi, $sql);
}

function sanitizeSlotsPayload($rawSlots)
{
    if (is_string($rawSlots)) {
        $decoded = json_decode($rawSlots, true);
    } elseif (is_array($rawSlots)) {
        $decoded = $rawSlots;
    } else {
        $decoded = [];
    }
    if (!is_array($decoded)) {
        return [];
    }
    $clean = [];
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            continue;
        }
        $sesi = isset($item['sesi']) ? trim((string) $item['sesi']) : '';
        $label = isset($item['label']) ? trim((string) $item['label']) : '';
        $jam_mulai = isset($item['jam_mulai']) ? trim((string) $item['jam_mulai']) : '';
        $jam_selesai = isset($item['jam_selesai']) ? trim((string) $item['jam_selesai']) : '';
        $lama = isset($item['lama_ujian']) ? (int) $item['lama_ujian'] : 0;
        $waktuselesai = isset($item['waktuselesai']) ? (int) $item['waktuselesai'] : 0;

        if ($sesi === '' || !preg_match('/^\d{2}:\d{2}$/', $jam_mulai) || !preg_match('/^\d{2}:\d{2}$/', $jam_selesai) || $lama <= 0) {
            continue;
        }
        if ($waktuselesai < 0) {
            $waktuselesai = 0;
        }
        $clean[] = [
            'sesi' => substr($sesi, 0, 10),
            'label' => $label !== '' ? $label : 'Slot',
            'jam_mulai' => $jam_mulai,
            'jam_selesai' => $jam_selesai,
            'lama_ujian' => $lama,
            'waktuselesai' => $waktuselesai
        ];
    }
    return $clean;
}

if ($pg == 'format_list') {
    header('Content-Type: application/json; charset=utf-8');
    ensureFormatJadwalTable($koneksi);
    $rows = [];
    $q = mysqli_query($koneksi, "SELECT * FROM format_jadwal ORDER BY id_format DESC");
    while ($r = mysqli_fetch_assoc($q)) {
        $r['slots'] = json_decode($r['slots'], true) ?: [];
        $rows[] = $r;
    }
    echo json_encode(['ok' => true, 'data' => $rows]);
    exit;
}

if ($pg == 'format_save') {
    header('Content-Type: application/json; charset=utf-8');
    ensureFormatJadwalTable($koneksi);
    $id_format = isset($_POST['id_format']) ? (int) $_POST['id_format'] : 0;
    $nama_format = isset($_POST['nama_format']) ? trim((string) $_POST['nama_format']) : '';
    $kode_ujian = isset($_POST['kode_ujian']) ? trim((string) $_POST['kode_ujian']) : '';
    $acak = isset($_POST['acak']) ? 1 : 0;
    $acakopsi = isset($_POST['acakopsi']) ? 1 : 0;
    $token = isset($_POST['token']) ? 1 : 0;
    $hasil = isset($_POST['hasil']) ? 1 : 0;
    $reset = isset($_POST['reset']) ? 1 : 0;
    $slots = sanitizeSlotsPayload(isset($_POST['slots_json']) ? $_POST['slots_json'] : []);

    if ($nama_format === '') {
        echo json_encode(['ok' => false, 'message' => 'Nama format wajib diisi.']);
        exit;
    }
    if (empty($slots)) {
        echo json_encode(['ok' => false, 'message' => 'Minimal harus ada 1 baris slot waktu yang valid.']);
        exit;
    }
    foreach ($slots as $idx => $s) {
        if ($s['waktuselesai'] > $s['lama_ujian']) {
            echo json_encode(['ok' => false, 'message' => 'Baris ke-' . ($idx + 1) . ': waktu selesai tidak boleh lebih dari lama ujian.']);
            exit;
        }
        if ($s['jam_selesai'] <= $s['jam_mulai']) {
            echo json_encode(['ok' => false, 'message' => 'Baris ke-' . ($idx + 1) . ': jam selesai harus lebih besar dari jam mulai.']);
            exit;
        }
    }

    $slotsJson = json_encode($slots, JSON_UNESCAPED_UNICODE);
    if ($id_format > 0) {
        $stmt = mysqli_prepare($koneksi, "UPDATE format_jadwal SET nama_format=?, kode_ujian=?, acak=?, acakopsi=?, token=?, hasil=?, reset=?, slots=? WHERE id_format=?");
        mysqli_stmt_bind_param($stmt, 'ssiiiiisi', $nama_format, $kode_ujian, $acak, $acakopsi, $token, $hasil, $reset, $slotsJson, $id_format);
        $ok = mysqli_stmt_execute($stmt);
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO format_jadwal (nama_format, kode_ujian, acak, acakopsi, token, hasil, reset, slots) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssiiiiis', $nama_format, $kode_ujian, $acak, $acakopsi, $token, $hasil, $reset, $slotsJson);
        $ok = mysqli_stmt_execute($stmt);
        $err = mysqli_stmt_error($stmt);
        if ($ok) {
            $id_format = mysqli_insert_id($koneksi);
        }
        mysqli_stmt_close($stmt);
    }

    if (!$ok) {
        echo json_encode(['ok' => false, 'message' => 'Gagal menyimpan format: ' . $err]);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'id_format' => $id_format,
        'message' => 'Format jadwal berhasil disimpan.',
        'format' => [
            'id_format' => $id_format,
            'nama_format' => $nama_format,
            'kode_ujian' => $kode_ujian,
            'acak' => $acak,
            'acakopsi' => $acakopsi,
            'token' => $token,
            'hasil' => $hasil,
            'reset' => $reset,
            'slots' => $slots
        ]
    ]);
    exit;
}

if ($pg == 'format_delete') {
    header('Content-Type: application/json; charset=utf-8');
    ensureFormatJadwalTable($koneksi);
    $id_format = isset($_POST['id_format']) ? (int) $_POST['id_format'] : 0;
    if ($id_format <= 0) {
        echo json_encode(['ok' => false, 'message' => 'ID format tidak valid.']);
        exit;
    }
    $stmt = mysqli_prepare($koneksi, "DELETE FROM format_jadwal WHERE id_format=?");
    mysqli_stmt_bind_param($stmt, 'i', $id_format);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo json_encode(['ok' => (bool) $ok]);
    exit;
}

if ($pg == 'tambahformat') {
    header('Content-Type: application/json; charset=utf-8');
    $tanggal = isset($_POST['tanggal']) ? trim((string) $_POST['tanggal']) : '';
    $kode_ujian = isset($_POST['kode_ujian']) ? trim((string) $_POST['kode_ujian']) : '';
    $acak = isset($_POST['acak']) ? 1 : 0;
    $acakopsi = isset($_POST['acakopsi']) ? 1 : 0;
    $token = isset($_POST['token']) ? 1 : 0;
    $hasil = isset($_POST['hasil']) ? 1 : 0;
    $reset = isset($_POST['reset']) ? 1 : 0;
    $slotsInput = isset($_POST['slots']) && is_array($_POST['slots']) ? $_POST['slots'] : [];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        echo json_encode(['ok' => false, 'message' => 'Tanggal ujian tidak valid (format YYYY-MM-DD).']);
        exit;
    }
    if ($kode_ujian === '') {
        echo json_encode(['ok' => false, 'message' => 'Jenis ujian wajib dipilih.']);
        exit;
    }

    $dibuat = 0;
    $sudahada = 0;
    $dilewati_kosong = 0;
    $errors = [];

    $stmtBank = mysqli_prepare($koneksi, "SELECT * FROM mapel WHERE id_mapel = ?");
    $stmtCek = mysqli_prepare($koneksi, "SELECT COUNT(*) FROM ujian WHERE id_mapel = ? AND sesi = ? AND DATE(tgl_ujian) = ?");
    $stmtIns = mysqli_prepare(
        $koneksi,
        "INSERT INTO ujian (kode_nama, id_pk, id_guru, id_mapel, kode_ujian, nama, jml_soal, jml_esai, bobot_pg, opsi, bobot_esai, tampil_pg, tampil_esai, lama_ujian, tgl_ujian, tgl_selesai, waktu_ujian, selesai_ujian, level, kelas, sesi, acak, token, status, hasil, kkm, ulang, soal_agama, reset, waktuselesai) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)"
    );

    $id_guru_session = (int) $_SESSION['id_pengawas'];

    foreach ($slotsInput as $idx => $slot) {
        $idmapelList = isset($slot['idmapel']) && is_array($slot['idmapel']) ? $slot['idmapel'] : [];
        if (empty($idmapelList)) {
            $dilewati_kosong++;
            continue;
        }
        $sesi = isset($slot['sesi']) ? trim((string) $slot['sesi']) : '';
        $jam_mulai = isset($slot['jam_mulai']) ? trim((string) $slot['jam_mulai']) : '';
        $jam_selesai = isset($slot['jam_selesai']) ? trim((string) $slot['jam_selesai']) : '';
        $lama_ujian = isset($slot['lama_ujian']) ? (int) $slot['lama_ujian'] : 0;
        $waktuselesai = isset($slot['waktuselesai']) ? (int) $slot['waktuselesai'] : 0;

        if ($sesi === '' || !preg_match('/^\d{2}:\d{2}$/', $jam_mulai) || !preg_match('/^\d{2}:\d{2}$/', $jam_selesai) || $lama_ujian <= 0) {
            $errors[] = 'Slot baris ' . ($idx + 1) . ' tidak valid.';
            continue;
        }
        if ($waktuselesai < 0) {
            $waktuselesai = 0;
        }
        if ($waktuselesai > $lama_ujian) {
            $errors[] = 'Slot sesi ' . $sesi . ' (' . $jam_mulai . '): waktu selesai melebihi lama ujian.';
            continue;
        }
        if ($jam_selesai <= $jam_mulai) {
            $errors[] = 'Slot sesi ' . $sesi . ' (' . $jam_mulai . '): jam selesai harus lebih besar dari jam mulai.';
            continue;
        }

        $tgl_ujian = $tanggal . ' ' . $jam_mulai . ':00';
        $tgl_selesai = $tanggal . ' ' . $jam_selesai . ':00';
        $waktu_ujian = $jam_mulai . ':00';
        $selesai_ujian = $jam_selesai . ':00';
        $sesi_db = substr($sesi, 0, 10);

        foreach ($idmapelList as $rawIdMapel) {
            $idmapel = (int) $rawIdMapel;
            if ($idmapel <= 0) {
                continue;
            }
            mysqli_stmt_bind_param($stmtBank, 'i', $idmapel);
            mysqli_stmt_execute($stmtBank);
            $resBank = mysqli_stmt_get_result($stmtBank);
            $bank = mysqli_fetch_assoc($resBank);
            if (!$bank) {
                $errors[] = 'Bank soal ID ' . $idmapel . ' tidak ditemukan.';
                continue;
            }

            mysqli_stmt_bind_param($stmtCek, 'iss', $idmapel, $sesi_db, $tanggal);
            mysqli_stmt_execute($stmtCek);
            mysqli_stmt_bind_result($stmtCek, $adaCount);
            mysqli_stmt_fetch($stmtCek);
            mysqli_stmt_free_result($stmtCek);

            if ($adaCount > 0) {
                $sudahada++;
                continue;
            }

            mysqli_stmt_bind_param(
                $stmtIns,
                'ssiissiiiiiiiisssssssiiisisii',
                $bank['kode'],
                $bank['idpk'],
                $id_guru_session,
                $idmapel,
                $kode_ujian,
                $bank['kode'],
                $bank['jml_soal'],
                $bank['jml_esai'],
                $bank['bobot_pg'],
                $bank['opsi'],
                $bank['bobot_esai'],
                $bank['tampil_pg'],
                $bank['tampil_esai'],
                $lama_ujian,
                $tgl_ujian,
                $tgl_selesai,
                $waktu_ujian,
                $selesai_ujian,
                $bank['level'],
                $bank['kelas'],
                $sesi_db,
                $acak,
                $token,
                $hasil,
                $bank['kkm'],
                $acakopsi,
                $bank['soal_agama'],
                $reset,
                $waktuselesai
            );

            if (mysqli_stmt_execute($stmtIns)) {
                $dibuat++;
            } else {
                $errors[] = $bank['kode'] . ' (Sesi ' . $sesi_db . '): ' . mysqli_stmt_error($stmtIns);
            }
        }
    }

    mysqli_stmt_close($stmtBank);
    mysqli_stmt_close($stmtCek);
    mysqli_stmt_close($stmtIns);

    echo json_encode([
        'ok' => ($dibuat > 0 || empty($errors)),
        'dibuat' => $dibuat,
        'sudahada' => $sudahada,
        'dilewati_kosong' => $dilewati_kosong,
        'errors' => $errors
    ]);
    exit;
}

<?php

function selesaikanUjian($koneksi, $idnilai, $datetime, $tanggal, $waktu, $pemulihan = false)
{
    $nilai = fetch($koneksi, 'nilai', array('id_nilai' => (int) $idnilai));
    if ($nilai == null || $nilai['ujian_selesai'] <> '') {
        return false;
    }
    $idm = (int) $nilai['id_mapel'];
    $ids = (int) $nilai['id_siswa'];
    $where = array(
        'id_mapel' => $idm,
        'id_siswa' => $ids,
        'id_ujian' => (int) $nilai['id_ujian']
    );

    $mapel = fetch($koneksi, 'mapel', array('id_mapel' => $idm));
    if (!$mapel) {
        return false;
    }
    $soal = array(1 => array(), 2 => array());
    $soalQ = mysqli_query($koneksi, "SELECT id_soal, jenis, jawaban FROM soal WHERE id_mapel=$idm AND jenis IN (1, 2)");
    while ($baris = mysqli_fetch_assoc($soalQ)) {
        $soal[$baris['jenis']][$baris['id_soal']] = $baris['jawaban'];
    }

    $tampilPg = (int) $mapel['tampil_pg'];
    $waktuSelesai = $datetime;
    if ($pemulihan) {
        $daftarSoal = trim((string) $nilai['id_soal'], ", \t\r\n");
        if ($daftarSoal !== '') {
            $soalPeserta = array_flip(array_map('trim', explode(',', $daftarSoal)));
            $soal[1] = array_intersect_key($soal[1], $soalPeserta);
            $soal[2] = array_intersect_key($soal[2], $soalPeserta);
            if (count($soal[1]) + count($soal[2]) !== count($soalPeserta)) {
                return false;
            }
        } elseif (count($soal[1]) !== $tampilPg || count($soal[2]) !== (int) $mapel['tampil_esai']) {
            return false;
        }
        $tampilPg = count($soal[1]);
        $aktivitasTerakhir = $nilai['ujian_berlangsung'];
        $mulai = strtotime($nilai['ujian_mulai']);
        $aktivitas = $aktivitasTerakhir ? strtotime($aktivitasTerakhir) : false;
        $waktuSelesai = $aktivitas !== false && $aktivitas >= $mulai && $aktivitas <= strtotime($datetime)
            ? $aktivitasTerakhir
            : $nilai['ujian_mulai'];
    }

    $jawaban = array(1 => array(), 2 => array());
    foreach (select($koneksi, 'jawaban', $where, 'id_jawaban ASC') as $baris) {
        if ($baris['jenis'] == 1) {
            $jawaban[1][$baris['id_soal']] = $baris['jawaban'];
        } elseif ($baris['jenis'] == 2) {
            $jawaban[2][$baris['id_soal']] = $baris['esai'];
        }
    }

    $adaJawaban = false;
    $benar = 0;
    $arrayjawab = array();
    foreach ($soal[1] as $idSoal => $kunci) {
        $pilihan = $jawaban[1][$idSoal] ?? 'X';
        $arrayjawab[$idSoal] = $pilihan;
        if ($pemulihan && !preg_match('/^[A-E]$/iD', (string) $kunci)) {
            return false;
        }
        if (preg_match('/^[A-E]$/iD', $pilihan)) {
            $adaJawaban = true;
            if (strcasecmp($pilihan, (string) $kunci) === 0) {
                $benar++;
            }
        }
    }
    $arrayjawabesai = array();
    foreach ($soal[2] as $idSoal => $kunci) {
        $esai = $jawaban[2][$idSoal] ?? null;
        $arrayjawabesai[$idSoal] = $esai === null ? 'Tidak Diisi' : str_replace(["\r\n", "\r"], "\n", $esai);
        $adaJawaban = $adaJawaban || trim((string) $esai) !== '';
    }
    if ($pemulihan && !$adaJawaban) {
        return false;
    }

    $bagi = $tampilPg > 0 ? $tampilPg / 100 : 1;
    $skor = ($benar / $bagi) * ($mapel['bobot_pg'] / 100);
    $jml_salah = $tampilPg - $benar;
    $total = $skor + ($pemulihan ? (float) $nilai['nilai_esai'] : 0);
    $ser_jawab = serialize($arrayjawab);
    $ser_jawabesai = serialize($arrayjawabesai);
    $stmt_upd = mysqli_prepare($koneksi, "UPDATE nilai
        SET ujian_selesai=?, jml_benar=?, jml_salah=?, skor=?, total=?,
            online=0, jawaban=?, jawaban_esai=?
        WHERE id_nilai=? AND COALESCE(ujian_selesai,'')=''");
    mysqli_stmt_bind_param($stmt_upd, 'siiddssi', $waktuSelesai, $benar, $jml_salah, $skor, $total, $ser_jawab, $ser_jawabesai, $idnilai);
    mysqli_stmt_execute($stmt_upd);
    $berhasil = mysqli_stmt_affected_rows($stmt_upd) === 1;
    mysqli_stmt_close($stmt_upd);
    if ($berhasil) {
        $jenisLog = $pemulihan ? 'recovery' : 'login';
        $teksLog = $pemulihan ? 'Pulihkan Nilai' : 'Selesai Ujian';
        mysqli_query($koneksi, "INSERT INTO log (id_siswa,type,text,date) VALUES ($ids,'$jenisLog','$teksLog','$tanggal $waktu')");
    }
    return $berhasil;
}

function daftarNilaiYangBisaDipulihkan($koneksi, $idMapel, $kelas, $datetime)
{
    $stmt = mysqli_prepare($koneksi, "SELECT n.id_nilai
        FROM nilai n JOIN siswa s ON s.id_siswa=n.id_siswa
        LEFT JOIN ujian u ON u.id_ujian=n.id_ujian AND u.id_mapel=n.id_mapel
        WHERE n.id_mapel=? AND s.id_kelas=?
          AND COALESCE(n.ujian_selesai,'')=''
          AND TIMESTAMPDIFF(SECOND,n.ujian_mulai,?) >= 0
          AND (u.id_ujian IS NULL OR (u.tgl_selesai > u.tgl_ujian AND u.tgl_selesai <= ?
               AND TIMESTAMPADD(MINUTE,u.lama_ujian,n.ujian_mulai) <= ?))
          AND EXISTS (
              SELECT 1 FROM jawaban j
              WHERE j.id_ujian=n.id_ujian AND j.id_mapel=n.id_mapel AND j.id_siswa=n.id_siswa
                AND ((j.jenis=1 AND j.jawaban IN ('A','B','C','D','E'))
                     OR (j.jenis=2 AND TRIM(j.esai)<>''))
          )
        ORDER BY n.id_nilai");
    mysqli_stmt_bind_param($stmt, 'issss', $idMapel, $kelas, $datetime, $datetime, $datetime);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $calon = array();
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $calon[(int) $baris['id_nilai']] = true;
    }
    mysqli_stmt_close($stmt);
    return $calon;
}

function pulihkanNilaiUjian($koneksi, $idMapel, $kelas, $datetime, array $idNilai)
{
    $idNilai = array_unique($idNilai);
    $dipulihkan = 0;
    mysqli_begin_transaction($koneksi);
    try {
        $calon = daftarNilaiYangBisaDipulihkan($koneksi, $idMapel, $kelas, $datetime);
        list($tanggal, $waktu) = explode(' ', $datetime, 2);
        foreach (array_keys(array_intersect_key($calon, array_fill_keys($idNilai, true))) as $id) {
            if (selesaikanUjian($koneksi, $id, $datetime, $tanggal, $waktu, true)) {
                $dipulihkan++;
            }
        }
        mysqli_commit($koneksi);
    } catch (Throwable $error) {
        mysqli_rollback($koneksi);
        throw $error;
    }
    return array('dipulihkan' => $dipulihkan, 'dilewati' => count($idNilai) - $dipulihkan);
}

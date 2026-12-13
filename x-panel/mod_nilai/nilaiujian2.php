<?php
defined('APLIKASI') or exit('Anda tidak dizinkan mengakses langsung script ini!');
?>
<?php if ($ac == '') : ?>
    <?php

    $id_kelas = isset($_GET['kelas']) && is_string($_GET['kelas']) ? $_GET['kelas'] : '';
    $id_mapel = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) ?: 0;
    $sqlkelas = $id_kelas === '' ? '' : " AND a.id_kelas='" . mysqli_real_escape_string($koneksi, $id_kelas) . "'";
    $mapel = mysqli_fetch_array(mysqli_query($koneksi, "SELECT * FROM mapel where id_mapel='$id_mapel' "));
    $calonPemulihan = array();
    if (($pengawas['level'] ?? '') === 'admin' && $mapel && $id_kelas !== '') {
        require_once __DIR__ . '/../../config/functions.ujian.php';
        $calonPemulihan = daftarNilaiYangBisaDipulihkan($koneksi, $id_mapel, $id_kelas, $datetime);
        if ($calonPemulihan && empty($_SESSION['token_pemulihan_nilai'])) {
            $_SESSION['token_pemulihan_nilai'] = bin2hex(random_bytes(32));
        }
    }

    ?>
    <div class='row'>
        <div class='col-md-12'>
            <div class='box box-solid'>
                <div class='box-header with-border'>
                    <h3 class='box-title'> NILAI <?= $mapel['nama'] ?></h3>
                    <div class='box-tools pull-right btn-grou'>
                        <button class='btn btn-sm btn-primary' onclick="frames['frameresult'].print()"><i class='fa fa-print'></i> Print</button>
                        <iframe name='frameresult' src='mod_nilai/report.php?m=<?= $id_mapel ?>&k=<?= $id_kelas ?>' style='display:none'></iframe>
                        <a class='btn btn-sm btn-success' href='mod_nilai/report_excel_permapel.php?m=<?= $id_mapel ?>&k=<?= $id_kelas ?>'><i class='fa fa-download'></i> Download Excel</a>
                        <a class='btn btn-sm btn-danger' href='?pg=jadwal'><i class='fa fa-times'></i></a>
                    </div>
                </div><!-- /.box-header -->
                <div class='box-body'>
                    <div class="row" style="padding-bottom: 10px;">
                        <!-- mryes -->
                        <div class="col-md-3">

                            <select class="form-control select2 kelas">
                                <?php $kelas = mysqli_query($koneksi, "select * from siswa a join nilai b on a.id_siswa=b.id_siswa group by a.id_kelas"); ?>
                                <option value=''> Pilih Kelas</option>
                                <?php while ($kls = mysqli_fetch_array($kelas)) : ?>
                                    <option <?php if ($id_kelas == $kls['id_kelas']) {
                                                echo "selected";
                                            } else {
                                            } ?> value="<?= $kls['id_kelas'] ?>"><?= $kls['id_kelas'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control select2 ujian">
                                <?php $ujian = mysqli_query($koneksi, "select * from mapel a join nilai b ON a.id_mapel=b.id_mapel group by a.id_mapel"); ?>
                                <option> Pilih Mata Pelajaran</option>
                                <?php while ($uj = mysqli_fetch_array($ujian)) : ?>
                                    <option <?php if ($id_mapel == $uj['id_mapel']) {
                                                echo "selected";
                                            } else {
                                            } ?> value="<?= $uj['id_mapel'] ?>"><?= $uj['kode'] ?> - <?= $uj['nama'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3">

                            <button id="cari_nilai" class="btn btn-primary">Cari Nilai</button>
                            <script type="text/javascript">
                                $('#cari_nilai').click(function() {
                                    var kelas = $('.kelas').val();
                                    var ujian = $('.ujian').val();
                                    location.replace("?pg=nilaiujian&kelas=" + encodeURIComponent(kelas) + "&id=" + encodeURIComponent(ujian));
                                }); //ke url
                            </script>

                        </div>
                        <?php if ($calonPemulihan) : ?>
                            <div class="col-md-3">
                                <button type="button" id="pulihkan_nilai" class="btn btn-warning"
                                    data-mapel="<?= $id_mapel ?>"
                                    data-kelas="<?= htmlspecialchars($id_kelas, ENT_QUOTES, 'UTF-8') ?>"
                                    data-ids="<?= htmlspecialchars(json_encode(array_keys($calonPemulihan)), ENT_QUOTES, 'UTF-8') ?>"
                                    data-token="<?= $_SESSION['token_pemulihan_nilai'] ?>">
                                    <i class="fa fa-check"></i> Pulihkan Nilai (<?= count($calonPemulihan) ?>)
                                </button>
                            </div>
                        <?php endif; ?>
                        <!-- mryes -->
                    </div>
                    <div id="tablenilai" class='table-responsive'>
                        <table id="tablenilaix" class='table table-bordered table-striped'>
                            <thead>
                                <tr>
                                    <th width='5px'>#</th>
                                    <th>No Peserta</th>
                                    <th>Nama</th>
                                    <th>Kelas</th>
                                    <th>Lama Ujian</th>
                                    <th>Analisis</th>
                                    <th>Nilai PG</th>
                                    <th>Essai</th>
                                    <th>Total</th>
                                    <th>Jawaban</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $siswaQ = mysqli_query($koneksi, "SELECT a.no_peserta, a.nama, a.id_kelas, b.* FROM siswa a JOIN nilai b ON a.id_siswa=b.id_siswa WHERE b.id_mapel='$id_mapel'" . $sqlkelas); ?>
                                <?php while ($siswa = mysqli_fetch_array($siswaQ)) : ?>
                                    <?php
                                    $no++;
                                    $ket = '';
                                    $esai =  $jawaban = $skor = $total = '--';
                                    $selisih = 0;
                                    $nilai = $siswa;
                                    if ($nilai['ujian_mulai'] <> '' and $nilai['ujian_selesai'] <> '') :
                                        $selisih = strtotime($nilai['ujian_selesai']) - strtotime($nilai['ujian_mulai']);
                                        $esai = "$nilai[nilai_esai]";
                                        $jawaban = "<small class='label bg-green'>$nilai[jml_benar] <i class='fa fa-check'></i></small>  <small class='label bg-red'>$nilai[jml_salah] <i class='fa fa-times'></i></small>";
                                        $skor = number_format($nilai['skor'], 2, '.', '');
                                        $total = "<small class='label bg-blue'>" . number_format($nilai['total'], 2, '.', '') . "</small>";
                                    elseif ($nilai['ujian_mulai'] <> '' and $nilai['ujian_selesai'] == '') :
                                        if ($nilai['ujian_berlangsung']) {
                                            $selisih = max(0, strtotime($nilai['ujian_berlangsung']) - strtotime($nilai['ujian_mulai']));
                                        }
                                        $ket = isset($calonPemulihan[$nilai['id_nilai']])
                                            ? "<span class='label label-warning'>Belum difinalisasi</span>"
                                            : "<i class='fa fa-spin fa-spinner' title='Sedang ujian'></i>";
                                    endif;
                                    ?>
                                    <tr>
                                        <td><?= $no ?></td>
                                        <td><?= $siswa['no_peserta'] ?></td>
                                        <td><?= $siswa['nama'] ?></td>
                                        <td><?= $siswa['id_kelas'] ?></td>
                                        <td><?= $ket . " " . lamaujian($selisih) ?></td>
                                        <td><?= $jawaban ?></td>
                                        <td><?= $skor ?></td>
                                        <td><?= $esai ?></td>
                                        <td><?= $total ?></td>
                                        <td>
                                            <?php if ($nilai['ujian_selesai'] <> '' && $nilai['skor'] <> "") : ?>
                                                <?php

                                                if ($nilai['jawaban'] <> "") :
                                                    $ket = '';
                                                    $link = "?pg=" . $pg . "&ac=esai&id=" . $_GET['id'] . "&ids=" . $siswa['id_siswa'];
                                                    $link2 = "?pg=" . $pg . "&ac=jawaban&id=" . $id_mapel . "&ids=" . $siswa['id_siswa'] . "&idn=" . $nilai['id_nilai'];
                                                else :
                                                    $ket = 'style="display:none"';
                                                    $link = '#';
                                                    $link2 = '#';
                                                endif;
                                                ?>
                                                <!-- <a href='<?= $link ?>' class='btn btn-xs btn-success' <?= $ket ?>><i class='fa fa-pencil-square-o'></i>input esai</a> -->
                                                <a href='<?= $link2 ?>' class='btn btn-sm btn-success' <?= $ket ?>><i class='fa fa-eye'></i> lihat</a>
                                                <button class='ulangnilai btn btn-sm btn-danger' data-id="<?= $nilai['id_nilai'] ?>" <?= $ket ?>><i class='fa fa-recycle'></i> Ulang</button>
                                                <!-- Button trigger modal -->
                                                <?php if ($nilai['jawaban_esai'] <> null) { ?>
                                                    <button type="button" class="btn btn-sm btn-primary " data-toggle="modal" data-target="#modelId<?= $nilai['id_nilai'] ?>">
                                                        <i class="fas fa-edit    "></i> Esai
                                                    </button>

                                                    <!-- Modal -->
                                                    <div class="modal fade" id="modelId<?= $nilai['id_nilai'] ?>" tabindex="-1" role="dialog" aria-labelledby="modelTitleId" aria-hidden="true">
                                                        <div class="modal-dialog modal-lg" role="document">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">JAWABAN ESAI</h5>

                                                                </div>
                                                                <div class="modal-body">
                                                                    <form id='formnesai<?= $nilai['id_nilai'] ?>'>
                                                                        <table class='table table-bordered table-striped'>
                                                                            <thead>
                                                                                <tr>
                                                                                    <th style="width:35px">#</th>
                                                                                    <th>Soal &amp; Jawaban Siswa</th>
                                                                                    <th style="width:90px; text-align:center;">Nilai</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                <?php $noX = 0;
                                                                                $jawabanesai = unserialize($nilai['jawaban_esai']);
                                                                                $nesai = unserialize($nilai['nilai_esai2']); ?>
                                                                                <?php foreach ($jawabanesai as $key2 => $value2) : ?>
                                                                                    <?php
                                                                                    $noX++;
                                                                                    $soal = mysqli_fetch_array(mysqli_query($koneksi, "SELECT * FROM soal WHERE id_soal='$key2'"));

                                                                                    ?>
                                                                                    <tr>
                                                                                        <td><?= $noX ?></td>
                                                                                        <td>
                                                                                            <div><?= format_soal_html($soal['soal']) ?></div>
                                                                                            <div style="margin-top:8px;"><b>JAWAB :</b><?= format_jawaban_esai($value2) ?></div>
                                                                                        </td>
                                                                                        <td style="text-align:center; vertical-align:middle;">
                                                                                            <input type="hidden" class="form-control" name="id" value="<?= $nilai['id_nilai'] ?>">
                                                                                            <input style="width: 70px; margin: 0 auto; text-align: center;" type="text" class="form-control" name="nesai<?= $nilai['id_nilai'] ?>[<?= $key2 ?>]" value="<?= isset($nesai[$key2]) ? $nesai[$key2] : '' ?>">
                                                                                        </td>
                                                                                    </tr>
                                                                                <?php endforeach; ?>
                                                                            </tbody>
                                                                        </table>


                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                                                    <button type="submit" id="simpanesai<?= $nilai['id_nilai'] ?>" class="btn btn-primary">Save</button>
                                                                </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <script>
                                                        $("#formnesai<?= $nilai['id_nilai'] ?>").submit(function(e) {
                                                            e.preventDefault();
                                                            var id = '<?= $nilai['id_nilai'] ?>';
                                                            $.ajax({
                                                                type: "POST",
                                                                url: "mod_nilai/simpanesai.php",
                                                                data: $(this).serialize(),
                                                                success: function(result) {
                                                                    toastr.success(result);
                                                                    setTimeout(function() {
                                                                        location.reload();
                                                                    }, 2000);
                                                                }
                                                            });
                                                        });
                                                    </script>
                                                <?php } ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>

                    </div>
                </div><!-- /.box-body -->
            </div><!-- /.box -->
        </div>
    </div>

<?php elseif ($ac == 'jawaban') : ?>
    <?php
    $idmapel = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    $id_siswa = filter_input(INPUT_GET, 'ids', FILTER_VALIDATE_INT) ?: 0;
    $id_nilai = filter_input(INPUT_GET, 'idn', FILTER_VALIDATE_INT) ?: 0;
    $sqlNilai = $id_nilai ? " AND id_nilai=$id_nilai" : '';
    $nilai = mysqli_fetch_array(mysqli_query($koneksi, "SELECT * FROM nilai WHERE id_siswa='$id_siswa' and id_mapel='$idmapel'" . $sqlNilai));
    if (!$nilai) {
        echo "<div class='alert alert-warning'>Hasil ujian tidak ditemukan.</div>";
        return;
    }
    $mapel = mysqli_fetch_array(mysqli_query($koneksi, "SELECT * FROM mapel where id_mapel='$idmapel'"));
    $siswa = mysqli_fetch_array(mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_siswa='$id_siswa'"));
    ?>
    <div class='row'>
        <div class='col-md-12'>
            <div class='box box-solid'>
                <div class='box-header with-border '>
                    <h3 class='box-title'>Data Hasil Ujian</h3>
                    <div class='box-tools pull-right btn-group'>
                        <!-- <button class='btn btn-sm btn-primary' onclick="frames['framejawab'].print()"><i class='fa fa-print'></i> Print</button> -->
                        <!-- <i class='btn btn-sm btn-danger' href='?pg=nilai&ac=lihat&id=<?= $idmapel ?>'><i class='fa fa-times'></i></a> -->
                        <!-- <iframe name='framejawab' src='printjawab.php?m=<?= $idmapel ?>&s=<?= $id_siswa ?>' style='display:none;'></iframe> -->
                    </div>
                </div><!-- /.box-header -->
                <div class='box-body'>
                    <table class='table table-bordered table-striped'>
                        <tr>
                            <th width='150'>No Induk</th>
                            <td width='10'>:</td>
                            <td><?= $siswa['nis'] ?></td>
                            <td style="text-align:center; width:150">Nilai PG</td>
                            <td style="text-align:center; width:150">Nilai Esai</td>
                            <td style="text-align:center; width:150">Total Nilai</td>
                        </tr>
                        <tr>
                            <th>Nama</th>
                            <td width='10'>:</td>
                            <td><?= $siswa['nama'] ?></td>
                            <td rowspan='3' style='font-size:30px; text-align:center; width:150'><?= $nilai['skor'] ?></td>
                            <td rowspan='3' style='font-size:30px; text-align:center; width:150'><?= $nilai['nilai_esai'] ?></td>
                            <td rowspan='3' style='font-size:30px; color:blue; text-align:center; width:150'><?= $nilai['total'] ?></td>
                        </tr>
                        <tr>
                            <th>Kelas</th>
                            <td width='10'>:</td>
                            <td><?= $siswa['id_kelas'] ?></td>
                        </tr>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <td width='10'>:</td>
                            <td><?= $mapel['kode'] ?></td>
                        </tr>
                    </table>
                    <br>
                    <div class='table-responsive'>
                        <table class='table table-bordered table-striped'>
                            <thead>
                                <tr>
                                    <th width='5px'>#</th>
                                    <th>Soal PG</th>
                                    <th style='text-align:center'>Jawab</th>
                                    <th style='text-align:center'>Hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $jawaban = unserialize($nilai['jawaban']); ?>
                                <?php foreach ($jawaban as $key => $value) : ?>
                                    <?php
                                    $no++;
                                    $soal = mysqli_fetch_array(mysqli_query($koneksi, "SELECT * FROM soal WHERE id_soal='$key'"));
                                    if ($value == $soal['jawaban']) :
                                        $status = "<span class='text-green'><i class='fa fa-check'></i></span>";
                                    else :
                                        $status = "<span class='text-red'><i class='fa fa-times'></i></span>";
                                    endif;
                                    ?>
                                    <tr>
                                        <td><?= $no ?></td>
                                        <td><?= $soal['soal'] ?></td>
                                        <td style='text-align:center'><?= $value ?></td>
                                        <td style='text-align:center'><?= $status ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php if ($nilai['jawaban_esai'] <> null) { ?>
                            <table class='table table-bordered table-striped'>
                                <thead>
                                    <tr>
                                        <th width='5px'>#</th>
                                        <th>Soal ESAI</th>
                                        <th style='text-align:center'>Jawab</th>

                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $noX = 0;
                                    $jawabanesai = unserialize($nilai['jawaban_esai']); ?>

                                    <?php foreach ($jawabanesai as $key2 => $value2) : ?>
                                        <?php
                                        $noX++;
                                        $soal = mysqli_fetch_array(mysqli_query($koneksi, "SELECT * FROM soal WHERE id_soal='$key2'"));

                                        ?>
                                        <tr>
                                            <td><?= $noX ?></td>
                                            <td><?= format_soal_html($soal['soal']) ?></td>
                                            <td><?= format_jawaban_esai($value2) ?></td>

                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php } ?>
                        <br>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<script>
    $('#tablenilaix').dataTable();
    $('#pulihkan_nilai').on('click', function() {
        var tombol = $(this);
        var ids = tombol.data('ids');
        swal({
            title: 'Pulihkan ' + ids.length + ' hasil ujian?',
            text: 'Nilai PG akan dihitung dari jawaban tersimpan. Jawaban esai tetap tersedia untuk dikoreksi.',
            type: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Pulihkan Nilai',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.value) return;
            tombol.prop('disabled', true);
            $.ajax({
                url: 'mod_nilai/pulihkan.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    mapel: tombol.data('mapel'),
                    kelas: tombol.attr('data-kelas'),
                    ids: ids,
                    token: tombol.data('token')
                }
            }).done(function(hasil) {
                var pesan = hasil.dipulihkan + ' hasil dipulihkan.';
                if (hasil.dilewati) {
                    pesan += ' ' + hasil.dilewati + ' hasil dilewati karena sudah diproses, masih aktif, atau data soal dan jawaban tidak lengkap.';
                }
                swal({
                    title: 'Pemulihan Selesai',
                    text: pesan,
                    type: hasil.dilewati ? 'warning' : 'success'
                }).then(function() {
                    window.location.reload();
                });
            }).fail(function(xhr) {
                var pesan = xhr.responseJSON && xhr.responseJSON.pesan;
                swal('Pemulihan Gagal', pesan || 'Coba muat ulang halaman lalu ulangi pemulihan.', 'error');
                tombol.prop('disabled', false);
            });
        });
    });
    $(document).on('click', '.ulangnilai', function() {
        var id = $(this).data('id');
        console.log(id);
        swal({
            title: 'Apa anda yakin?',
            text: " Akan Mengulang Ujian Ini ??",
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes!'
        }).then((result) => {
            if (result.value) {
                $.ajax({
                    url: 'mod_nilai/ulangujian.php',
                    method: "POST",
                    data: 'id=' + id,
                    success: function(data) {
                        iziToast.success({
                            title: 'Mantap!',
                            message: 'Data berhasil diulang',
                            position: 'topRight'
                        });
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    }
                });
            }
        })
    });
</script>

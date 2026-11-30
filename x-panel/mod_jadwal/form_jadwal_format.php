<?php
defined('APLIKASI') or exit('Anda tidak dizinkan mengakses langsung script ini!');

mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS `format_jadwal` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$formatJadwalList = [];
$qFormat = mysqli_query($koneksi, "SELECT * FROM format_jadwal ORDER BY id_format DESC");
if ($qFormat) {
    while ($rowFmt = mysqli_fetch_assoc($qFormat)) {
        $rowFmt['slots'] = json_decode($rowFmt['slots'], true) ?: [];
        $formatJadwalList[] = $rowFmt;
    }
}

$sesiOptions = [];
$qSesiList = mysqli_query($koneksi, "SELECT kode_sesi FROM sesi UNION SELECT DISTINCT CAST(sesi AS CHAR) AS kode_sesi FROM siswa WHERE sesi IS NOT NULL AND sesi <> '' ORDER BY kode_sesi ASC");
if ($qSesiList) {
    while ($rs = mysqli_fetch_assoc($qSesiList)) {
        if ($rs['kode_sesi'] !== '') {
            $sesiOptions[] = $rs['kode_sesi'];
        }
    }
}
foreach (['1', '2', '3', '4'] as $defSesi) {
    if (!in_array($defSesi, $sesiOptions, true)) {
        $sesiOptions[] = $defSesi;
    }
}
sort($sesiOptions, SORT_NATURAL);

$jenisUjianList = [];
$qJenisList = mysqli_query($koneksi, "SELECT id_jenis, nama FROM jenis WHERE status='aktif' ORDER BY nama ASC");
if ($qJenisList) {
    while ($rj = mysqli_fetch_assoc($qJenisList)) {
        $jenisUjianList[] = $rj;
    }
}

$bankSoalList = [];
$levelFilterList = [];
if ($pengawas['level'] == 'admin') {
    $qBankList = mysqli_query($koneksi, "SELECT id_mapel, kode, nama, level, kelas FROM mapel WHERE status='1' ORDER BY level ASC, nama ASC, kode ASC");
} else {
    $qBankList = mysqli_query($koneksi, "SELECT id_mapel, kode, nama, level, kelas FROM mapel WHERE status='1' AND idguru='$id_pengawas' ORDER BY level ASC, nama ASC, kode ASC");
}
if ($qBankList) {
    while ($rb = mysqli_fetch_assoc($qBankList)) {
        $kelasArr = @unserialize($rb['kelas']);
        $kelasStr = is_array($kelasArr) ? implode(' ', $kelasArr) : (string) $rb['kelas'];
        $bankSoalList[] = [
            'id' => (string) $rb['id_mapel'],
            'level' => (string) $rb['level'],
            'text' => $rb['kode'] . ' [' . $rb['nama'] . '] - ' . $rb['level'] . ' - ' . trim($kelasStr)
        ];
        if ($rb['level'] !== '' && !in_array($rb['level'], $levelFilterList, true)) {
            $levelFilterList[] = $rb['level'];
        }
    }
}
?>

<style>
#modalJadwalCepat select.form-control,
#modalFormatJadwal select.form-control {
    font-family: Arial, sans-serif;
    line-height: 1.4;
    padding-top: 4px;
    padding-bottom: 4px;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    padding-right: 26px;
    background-color: #fff;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath fill='%23555' d='M0 0l5 6 5-6z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 8px center;
    background-size: 10px 6px;
}
#modalJadwalCepat select.form-control::picker-icon,
#modalFormatJadwal select.form-control::picker-icon {
    display: none;
}
#modalJadwalCepat .modal-body {
    max-height: calc(100vh - 175px);
    overflow-y: auto;
}
#modalJadwalCepat .select2-container--default .select2-selection--multiple {
    min-height: 32px;
    border: 1px solid #d2d6de;
    border-radius: 0;
}
#modalJadwalCepat .select2-container--default .select2-selection--multiple .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    padding: 3px 6px;
    white-space: normal;
    width: 100%;
    box-sizing: border-box;
}
#modalJadwalCepat .select2-container--default .select2-selection--multiple .select2-selection__choice {
    float: none;
    margin: 0;
    max-width: 100%;
    white-space: normal;
    word-break: break-word;
    line-height: 1.35;
    padding: 2px 8px;
}
#modalJadwalCepat .select2-container--default .select2-search--inline {
    float: none;
    flex: 1 1 180px;
    min-width: 140px;
}
#modalJadwalCepat .select2-container--default .select2-search--inline .select2-search__field {
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    margin-top: 0 !important;
    padding: 2px 0 !important;
    width: 100% !important;
    min-width: 140px;
}
body > .select2-container--open {
    z-index: 2050 !important;
}
@media (min-width: 768px) {
    #modalJadwalCepat .table-responsive {
        overflow: visible;
    }
}
</style>

<!-- Modal Kelola Format Jadwal -->
<div class='modal fade' id='modalFormatJadwal' style='display: none;'>
    <div class='modal-dialog modal-lg'>
        <div class='modal-content'>
            <div class='modal-header bg-yellow'>
                <button class='close' data-dismiss='modal'><span aria-hidden='true'><i class='glyphicon glyphicon-remove'></i></span></button>
                <h4 class='modal-title'><i class="fas fa-layer-group fa-fw"></i> Kelola Format Jadwal Sesi</h4>
            </div>
            <div class='modal-body'>
                <div class="box box-default box-solid" style="margin-bottom:12px;">
                    <div class="box-header with-border" style="padding:6px 12px;">
                        <h3 class="box-title" style="font-size:14px;">Daftar Format Tersimpan</h3>
                    </div>
                    <div class="box-body" style="padding:8px 12px;">
                        <div class="table-responsive" style="max-height:170px; overflow-y:auto;">
                            <table class="table table-bordered table-condensed table-striped" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th>Nama Format</th>
                                        <th width="90">Jenis</th>
                                        <th width="80">Jumlah Slot</th>
                                        <th width="180" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-daftar-format"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <form id="form-format-jadwal">
                    <input type="hidden" name="id_format" id="fmt-id" value="0">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Format <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama_format" id="fmt-nama" placeholder="Misal: Reguler 4 Sesi (2 Mapel/Sesi)" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Jenis Ujian Default</label>
                                <select name="kode_ujian" id="fmt-kode-ujian" class="form-control">
                                    <option value="">-- Pilih Jenis Ujian --</option>
                                    <?php foreach ($jenisUjianList as $ju) : ?>
                                        <option value="<?= htmlspecialchars($ju['id_jenis']) ?>"><?= htmlspecialchars($ju['id_jenis'] . ' - ' . $ju['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="margin-right:12px;"><input type="checkbox" name="acak" id="fmt-acak" value="1" checked> Acak Soal</label>
                        <label style="margin-right:12px;"><input type="checkbox" name="acakopsi" id="fmt-acakopsi" value="1" checked> Acak Opsi</label>
                        <label style="margin-right:12px;"><input type="checkbox" name="token" id="fmt-token" value="1"> Token Soal</label>
                        <label style="margin-right:12px;"><input type="checkbox" name="hasil" id="fmt-hasil" value="1"> Hasil Tampil</label>
                        <label><input type="checkbox" name="reset" id="fmt-reset" value="1"> Reset Login</label>
                    </div>

                    <div class="well well-sm" style="margin-bottom:10px; padding:8px 10px;">
                        <div style="font-weight:bold; margin-bottom:6px; font-size:12px;"><i class="fa fa-magic"></i> Buat Baris Jam Otomatis (Opsional — tiap baris tetap bisa diubah manual di tabel bawah)</div>
                        <div class="row">
                            <div class="col-xs-6 col-sm-2">
                                <label style="font-size:11px;">Jml Sesi</label>
                                <input type="number" id="gen-sesi" class="form-control input-sm" value="4" min="1" max="10">
                            </div>
                            <div class="col-xs-6 col-sm-2">
                                <label style="font-size:11px;">Mapel / Sesi</label>
                                <input type="number" id="gen-mapel" class="form-control input-sm" value="2" min="1" max="10">
                            </div>
                            <div class="col-xs-6 col-sm-2">
                                <label style="font-size:11px;">Mulai Sesi 1</label>
                                <input type="time" id="gen-mulai" class="form-control input-sm" value="07:30">
                            </div>
                            <div class="col-xs-6 col-sm-2">
                                <label style="font-size:11px;">Lama (menit)</label>
                                <input type="number" id="gen-lama" class="form-control input-sm" value="60" min="1">
                            </div>
                            <div class="col-xs-6 col-sm-2">
                                <label style="font-size:11px;" title="Minimal menit siswa mengerjakan sebelum tombol Selesai aktif">Min. Selesai (m)</label>
                                <input type="number" id="gen-selesai" class="form-control input-sm" value="30" min="0" title="Minimal menit siswa mengerjakan sebelum tombol Selesai aktif">
                            </div>
                            <div class="col-xs-6 col-sm-2">
                                <div class="row" style="margin:0 -3px;">
                                    <div class="col-xs-6" style="padding:0 3px;">
                                        <label style="font-size:10px; white-space:nowrap;">Jeda Mapel</label>
                                        <input type="number" id="gen-jeda-mapel" class="form-control input-sm" value="0" min="0" title="Jeda antar mapel dalam 1 sesi (menit)">
                                    </div>
                                    <div class="col-xs-6" style="padding:0 3px;">
                                        <label style="font-size:10px; white-space:nowrap;">Jeda Sesi</label>
                                        <input type="number" id="gen-jeda-sesi" class="form-control input-sm" value="0" min="0" title="Jeda istirahat antar sesi (menit)">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div style="margin-top:6px;">
                            <button type="button" id="btn-generate-slot" class="btn btn-xs btn-primary"><i class="fa fa-bolt"></i> Buat Baris Otomatis</button>
                            <button type="button" id="btn-tambah-slot" class="btn btn-xs btn-default"><i class="fa fa-plus"></i> Tambah 1 Baris</button>
                            <button type="button" id="btn-reset-format" class="btn btn-xs btn-default pull-right"><i class="fa fa-undo"></i> Format Baru</button>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height:260px; overflow-y:auto;">
                        <table class="table table-bordered table-condensed">
                            <thead>
                                <tr class="bg-gray-light">
                                    <th width="96">Sesi</th>
                                    <th>Urutan Mapel</th>
                                    <th width="115">Jam Mulai</th>
                                    <th width="115">Jam Selesai</th>
                                    <th width="85">Lama (m)</th>
                                    <th width="95" title="Minimal menit sebelum tombol Selesai siswa aktif">Min. Selesai (m)</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="tbody-format-slots"></tbody>
                        </table>
                    </div>

                    <div class="modal-footer" style="padding:10px 0 0 0;">
                        <button type="button" class="btn btn-default btn-sm pull-left" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-success btn-sm btn-flat" id="btn-simpan-format"><i class="fa fa-save"></i> Simpan Format</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Buat Jadwal Pakai Format -->
<div class='modal fade' id='modalJadwalCepat' style='display: none;'>
    <div class='modal-dialog modal-lg' style="width:95%; max-width:980px;">
        <div class='modal-content'>
            <div class='modal-header bg-aqua'>
                <button class='close' data-dismiss='modal'><span aria-hidden='true'><i class='glyphicon glyphicon-remove'></i></span></button>
                <h4 class='modal-title'><i class="fas fa-bolt fa-fw"></i> Buat Jadwal Cepat Pakai Format</h4>
            </div>
            <form id="form-jadwal-cepat" method="post">
                <div class='modal-body'>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>1. Pilih Format Jadwal</label>
                                <div class="input-group">
                                    <select id="jc-format" class="form-control"></select>
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-warning" id="btn-buka-kelola-format" title="Kelola Format Jadwal"><i class="fa fa-cog"></i> Atur Format</button>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>2. Tanggal Ujian</label>
                                <div class="input-group">
                                    <input type="text" name="tanggal" id="jc-tanggal" class="datepicker form-control" value="<?= date('Y-m-d') ?>" autocomplete="off" required>
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-default" id="btn-jc-besok" title="Ubah otomatis ke tanggal besok">Besok</button>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>3. Jenis Ujian</label>
                                <select name="kode_ujian" id="jc-kode-ujian" class="form-control" required>
                                    <option value="">-- Pilih Jenis Ujian --</option>
                                    <?php foreach ($jenisUjianList as $ju) : ?>
                                        <option value="<?= htmlspecialchars($ju['id_jenis']) ?>"><?= htmlspecialchars($ju['id_jenis'] . ' - ' . $ju['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="margin-right:12px;"><input type="checkbox" name="acak" id="jc-acak" value="1"> Acak Soal</label>
                        <label style="margin-right:12px;"><input type="checkbox" name="acakopsi" id="jc-acakopsi" value="1"> Acak Opsi</label>
                        <label style="margin-right:12px;"><input type="checkbox" name="token" id="jc-token" value="1"> Token Soal</label>
                        <label style="margin-right:12px;"><input type="checkbox" name="hasil" id="jc-hasil" value="1"> Hasil Tampil</label>
                        <label><input type="checkbox" name="reset" id="jc-reset" value="1"> Reset Login</label>
                    </div>

                    <div id="jc-empty-info" class="alert alert-info" style="display:none; margin-bottom:10px;">
                        Belum ada format jadwal tersimpan. Klik tombol <b>Atur Format</b> di atas untuk membuat pola jam sesi terlebih dahulu (cukup 1 kali).
                    </div>

                    <div class="text-muted" style="font-size:12px; margin-bottom:6px; background:#f4f8fa; border-left:3px solid #00c0ef; padding:6px 10px;">
                        <i class="fa fa-info-circle text-aqua"></i>
                        <b>4. Pilih Bank Soal per Sesi:</b> Bisa pilih lebih dari 1 Bank Soal (beda kelas X/XI/XII atau kejuruan) dalam 1 baris. Dropdown <b>Semua Level</b> hanya alat bantu menyaring pencarian. Baris yang dikosongkan akan dilewati otomatis.
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0;">
                            <thead>
                                <tr class="bg-gray-light">
                                    <th width="115">Sesi &amp; Mapel</th>
                                    <th width="205">Jam &amp; Durasi (m = menit)</th>
                                    <th>Pilih Bank Soal (boleh lebih dari 1)</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-jc-slots"></tbody>
                        </table>
                    </div>
                </div>
                <div class='modal-footer'>
                    <span id="jc-ringkasan" class="pull-left text-muted" style="line-height:30px;">0 slot terisi &bull; 0 jadwal akan dibuat</span>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success btn-sm btn-flat" id="btn-simpan-jadwal-cepat"><i class="fa fa-check"></i> Simpan Semua Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    var FORMAT_LIST = <?= json_encode($formatJadwalList, JSON_UNESCAPED_UNICODE) ?>;
    var SESI_OPTIONS = <?= json_encode($sesiOptions, JSON_UNESCAPED_UNICODE) ?>;
    var BANK_SOAL_LIST = <?= json_encode($bankSoalList, JSON_UNESCAPED_UNICODE) ?>;
    var LEVEL_LIST = <?= json_encode($levelFilterList, JSON_UNESCAPED_UNICODE) ?>;

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function addMinutesToHHMM(hhmm, mins) {
        var parts = String(hhmm || '07:30').split(':');
        var total = (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0) + (parseInt(mins, 10) || 0);
        total = ((total % 1440) + 1440) % 1440;
        var h = Math.floor(total / 60);
        var m = total % 60;
        return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
    }

    function buildSesiSelectHtml(selectedSesi, nameAttr, cls) {
        var html = '<select class="form-control input-sm ' + (cls || '') + '"' + (nameAttr ? ' name="' + nameAttr + '"' : '') + '>';
        var found = false;
        SESI_OPTIONS.forEach(function(s) {
            var sel = (String(s) === String(selectedSesi)) ? ' selected' : '';
            if (sel) found = true;
            html += '<option value="' + escHtml(s) + '"' + sel + '>Sesi ' + escHtml(s) + '</option>';
        });
        if (!found && selectedSesi) {
            html += '<option value="' + escHtml(selectedSesi) + '" selected>Sesi ' + escHtml(selectedSesi) + '</option>';
        }
        html += '</select>';
        return html;
    }

    function appendFormatRow(slot) {
        slot = slot || { sesi: SESI_OPTIONS[0] || '1', label: 'Mapel ke-1', jam_mulai: '07:30', jam_selesai: '08:30', lama_ujian: 60, waktuselesai: 30 };
        var tr = $('<tr></tr>');
        tr.append('<td>' + buildSesiSelectHtml(slot.sesi, '', 'fmt-row-sesi') + '</td>');
        tr.append('<td><input type="text" class="form-control input-sm fmt-row-label" value="' + escHtml(slot.label) + '" placeholder="Mapel ke-1"></td>');
        tr.append('<td><input type="time" class="form-control input-sm fmt-row-mulai" value="' + escHtml(slot.jam_mulai) + '" required></td>');
        tr.append('<td><input type="time" class="form-control input-sm fmt-row-selesai" value="' + escHtml(slot.jam_selesai) + '" required></td>');
        tr.append('<td><input type="number" class="form-control input-sm fmt-row-lama" value="' + escHtml(slot.lama_ujian) + '" min="1" required></td>');
        tr.append('<td><input type="number" class="form-control input-sm fmt-row-waktuselesai" value="' + escHtml(slot.waktuselesai) + '" min="0" required></td>');
        tr.append('<td class="text-center"><button type="button" class="btn btn-xs btn-danger btn-hapus-slot-row" title="Hapus baris"><i class="fa fa-times"></i></button></td>');
        $('#tbody-format-slots').append(tr);
    }

    function generateDefaultSlots() {
        var jmlSesi = Math.max(1, parseInt($('#gen-sesi').val(), 10) || 4);
        var jmlMapel = Math.max(1, parseInt($('#gen-mapel').val(), 10) || 2);
        var mulai = $('#gen-mulai').val() || '07:30';
        var lama = Math.max(1, parseInt($('#gen-lama').val(), 10) || 60);
        var minSelesai = Math.max(0, parseInt($('#gen-selesai').val(), 10) || 0);
        var jedaMapel = Math.max(0, parseInt($('#gen-jeda-mapel').val(), 10) || 0);
        var jedaSesi = Math.max(0, parseInt($('#gen-jeda-sesi').val(), 10) || 0);

        $('#tbody-format-slots').empty();
        var cursor = mulai;
        for (var s = 0; s < jmlSesi; s++) {
            var kodeSesi = SESI_OPTIONS[s] ? SESI_OPTIONS[s] : String(s + 1);
            for (var m = 1; m <= jmlMapel; m++) {
                var jamSelesai = addMinutesToHHMM(cursor, lama);
                appendFormatRow({
                    sesi: kodeSesi,
                    label: 'Mapel ke-' + m,
                    jam_mulai: cursor,
                    jam_selesai: jamSelesai,
                    lama_ujian: lama,
                    waktuselesai: minSelesai
                });
                cursor = (m < jmlMapel) ? addMinutesToHHMM(jamSelesai, jedaMapel) : addMinutesToHHMM(jamSelesai, jedaSesi);
            }
        }
    }

    function resetFormatForm() {
        $('#fmt-id').val('0');
        $('#fmt-nama').val('');
        $('#fmt-kode-ujian').val($('#fmt-kode-ujian option:eq(1)').val() || '');
        $('#fmt-acak').prop('checked', true);
        $('#fmt-acakopsi').prop('checked', true);
        $('#fmt-token').prop('checked', false);
        $('#fmt-hasil').prop('checked', false);
        $('#fmt-reset').prop('checked', false);
        generateDefaultSlots();
    }

    function loadFormatIntoEditor(fmt) {
        $('#fmt-id').val(fmt.id_format);
        $('#fmt-nama').val(fmt.nama_format);
        $('#fmt-kode-ujian').val(fmt.kode_ujian || '');
        $('#fmt-acak').prop('checked', parseInt(fmt.acak, 10) === 1);
        $('#fmt-acakopsi').prop('checked', parseInt(fmt.acakopsi, 10) === 1);
        $('#fmt-token').prop('checked', parseInt(fmt.token, 10) === 1);
        $('#fmt-hasil').prop('checked', parseInt(fmt.hasil, 10) === 1);
        $('#fmt-reset').prop('checked', parseInt(fmt.reset, 10) === 1);
        $('#tbody-format-slots').empty();
        if (Array.isArray(fmt.slots) && fmt.slots.length > 0) {
            fmt.slots.forEach(appendFormatRow);
        } else {
            appendFormatRow();
        }
    }

    function renderDaftarFormat() {
        var tbody = $('#tbody-daftar-format');
        tbody.empty();
        if (!FORMAT_LIST.length) {
            tbody.append('<tr><td colspan="4" class="text-center text-muted">Belum ada format tersimpan. Silakan buat format baru di bawah.</td></tr>');
            return;
        }
        FORMAT_LIST.forEach(function(fmt) {
            var tr = $('<tr></tr>');
            tr.append('<td><b>' + escHtml(fmt.nama_format) + '</b></td>');
            tr.append('<td>' + escHtml(fmt.kode_ujian || '-') + '</td>');
            tr.append('<td>' + (Array.isArray(fmt.slots) ? fmt.slots.length : 0) + ' slot</td>');
            tr.append(
                '<td class="text-center">' +
                '<button type="button" class="btn btn-xs btn-info btn-pakai-fmt" data-id="' + fmt.id_format + '"><i class="fa fa-bolt"></i> Pakai</button> ' +
                '<button type="button" class="btn btn-xs btn-warning btn-edit-fmt" data-id="' + fmt.id_format + '"><i class="fa fa-edit"></i> Edit</button> ' +
                '<button type="button" class="btn btn-xs btn-danger btn-hapus-fmt" data-id="' + fmt.id_format + '"><i class="fa fa-trash"></i></button>' +
                '</td>'
            );
            tbody.append(tr);
        });
    }

    function renderFormatDropdown(selectedId) {
        var sel = $('#jc-format');
        sel.empty();
        if (!FORMAT_LIST.length) {
            sel.append('<option value="">-- Belum ada format --</option>');
            $('#jc-empty-info').show();
            $('#tbody-jc-slots').empty();
            updateJcRingkasan();
            return;
        }
        $('#jc-empty-info').hide();
        FORMAT_LIST.forEach(function(fmt) {
            sel.append('<option value="' + fmt.id_format + '">' + escHtml(fmt.nama_format) + ' (' + (fmt.slots ? fmt.slots.length : 0) + ' slot)</option>');
        });
        if (selectedId) {
            sel.val(String(selectedId));
        }
        applySelectedFormatToJadwalCepat();
    }

    function populateBankOptions($select, levelFilter, keepSelected) {
        var selectedSet = {};
        (keepSelected || []).forEach(function(v) { selectedSet[String(v)] = true; });
        $select.empty();
        BANK_SOAL_LIST.forEach(function(b) {
            var isSelected = !!selectedSet[b.id];
            if (!levelFilter || b.level === levelFilter || isSelected) {
                var opt = $('<option></option>').val(b.id).text(b.text);
                if (isSelected) opt.prop('selected', true);
                $select.append(opt);
            }
        });
    }

    function applySelectedFormatToJadwalCepat() {
        var idFmt = parseInt($('#jc-format').val(), 10) || 0;
        var fmt = null;
        for (var i = 0; i < FORMAT_LIST.length; i++) {
            if (parseInt(FORMAT_LIST[i].id_format, 10) === idFmt) {
                fmt = FORMAT_LIST[i];
                break;
            }
        }
        var tbody = $('#tbody-jc-slots');
        tbody.find('.select2-slot').each(function() {
            if ($(this).data('select2')) {
                $(this).select2('destroy');
            }
        });
        tbody.empty();
        if (!fmt) {
            updateJcRingkasan();
            return;
        }

        if (fmt.kode_ujian) {
            $('#jc-kode-ujian').val(fmt.kode_ujian);
        }
        $('#jc-acak').prop('checked', parseInt(fmt.acak, 10) === 1);
        $('#jc-acakopsi').prop('checked', parseInt(fmt.acakopsi, 10) === 1);
        $('#jc-token').prop('checked', parseInt(fmt.token, 10) === 1);
        $('#jc-hasil').prop('checked', parseInt(fmt.hasil, 10) === 1);
        $('#jc-reset').prop('checked', parseInt(fmt.reset, 10) === 1);

        var levelHtml = '<option value="">Semua Level</option>';
        LEVEL_LIST.forEach(function(lv) {
            levelHtml += '<option value="' + escHtml(lv) + '">Level ' + escHtml(lv) + '</option>';
        });

        (fmt.slots || []).forEach(function(slot, idx) {
            var tr = $('<tr class="jc-slot-row"></tr>');
            var sesiBadge = '<span class="label label-danger">Sesi ' + escHtml(slot.sesi) + '</span>' +
                '<div style="margin-top:4px; font-weight:bold; font-size:12px;">' + escHtml(slot.label) + '</div>' +
                '<input type="hidden" name="slots[' + idx + '][sesi]" value="' + escHtml(slot.sesi) + '">';

            var waktuHtml =
                '<div class="row" style="margin:0 -3px;">' +
                    '<div class="col-xs-6" style="padding:0 3px;"><input type="time" class="form-control input-sm jc-mulai" name="slots[' + idx + '][jam_mulai]" value="' + escHtml(slot.jam_mulai) + '" required></div>' +
                    '<div class="col-xs-6" style="padding:0 3px;"><input type="time" class="form-control input-sm jc-selesai" name="slots[' + idx + '][jam_selesai]" value="' + escHtml(slot.jam_selesai) + '" required></div>' +
                '</div>' +
                '<div class="row" style="margin:4px -3px 0 -3px;">' +
                    '<div class="col-xs-6" style="padding:0 3px;"><div class="input-group input-group-sm"><input type="number" class="form-control jc-lama" name="slots[' + idx + '][lama_ujian]" value="' + escHtml(slot.lama_ujian) + '" min="1" required><span class="input-group-addon" style="padding:0 4px;">m</span></div></div>' +
                    '<div class="col-xs-6" style="padding:0 3px;"><div class="input-group input-group-sm"><span class="input-group-addon" style="padding:0 4px;" title="Waktu minimal selesai">Min</span><input type="number" class="form-control jc-waktuselesai" name="slots[' + idx + '][waktuselesai]" value="' + escHtml(slot.waktuselesai) + '" min="0"></div></div>' +
                '</div>';

            var bankHtml =
                '<div style="display:flex; gap:6px; align-items:flex-start;">' +
                    '<select class="form-control input-sm slot-level-filter" title="Alat bantu saring daftar Bank Soal berdasarkan level (pilihan sebelumnya tidak hilang)" style="width:125px; flex-shrink:0;">' + levelHtml + '</select>' +
                    '<div style="flex:1; min-width:0;"><select class="form-control select2-slot" name="slots[' + idx + '][idmapel][]" multiple="multiple" style="width:100%;"></select></div>' +
                '</div>';

            tr.append('<td>' + sesiBadge + '</td>');
            tr.append('<td>' + waktuHtml + '</td>');
            tr.append('<td>' + bankHtml + '</td>');
            tbody.append(tr);

            var $select = tr.find('.select2-slot');
            populateBankOptions($select, '', []);
            $select.select2({
                width: '100%',
                placeholder: 'Pilih Bank Soal (boleh > 1)...'
            });
        });

        updateJcRingkasan();
    }

    function updateJcRingkasan() {
        var slotTerisi = 0;
        var totalJadwal = 0;
        $('#tbody-jc-slots .select2-slot').each(function() {
            var val = $(this).val();
            if (Array.isArray(val) && val.length > 0) {
                slotTerisi++;
                totalJadwal += val.length;
            }
        });
        $('#jc-ringkasan').html('<b>' + slotTerisi + '</b> slot terisi &bull; <b>' + totalJadwal + '</b> jadwal akan dibuat');
    }

    $(document).ready(function() {
        renderDaftarFormat();
        resetFormatForm();
        renderFormatDropdown(FORMAT_LIST.length ? FORMAT_LIST[0].id_format : 0);

        $('#btn-generate-slot').click(function() {
            generateDefaultSlots();
        });
        $('#btn-tambah-slot').click(function() {
            appendFormatRow();
        });
        $('#btn-reset-format').click(function() {
            resetFormatForm();
        });
        $('#tbody-format-slots').on('click', '.btn-hapus-slot-row', function() {
            $(this).closest('tr').remove();
        });

        // Auto-hitung jam selesai saat jam mulai / lama berubah pada baris format
        $('#tbody-format-slots').on('change', '.fmt-row-mulai, .fmt-row-lama', function() {
            var tr = $(this).closest('tr');
            var mulai = tr.find('.fmt-row-mulai').val();
            var lama = parseInt(tr.find('.fmt-row-lama').val(), 10) || 0;
            if (mulai && lama > 0) {
                tr.find('.fmt-row-selesai').val(addMinutesToHHMM(mulai, lama));
            }
        });

        $('#tbody-daftar-format').on('click', '.btn-edit-fmt', function() {
            var id = parseInt($(this).data('id'), 10);
            for (var i = 0; i < FORMAT_LIST.length; i++) {
                if (parseInt(FORMAT_LIST[i].id_format, 10) === id) {
                    loadFormatIntoEditor(FORMAT_LIST[i]);
                    break;
                }
            }
        });

        $('#tbody-daftar-format').on('click', '.btn-pakai-fmt', function() {
            var id = parseInt($(this).data('id'), 10);
            $('#modalFormatJadwal').one('hidden.bs.modal', function() {
                renderFormatDropdown(id);
                $('#modalJadwalCepat').modal('show');
            }).modal('hide');
        });

        $('#tbody-daftar-format').on('click', '.btn-hapus-fmt', function() {
            var id = parseInt($(this).data('id'), 10);
            if (!confirm('Hapus format jadwal ini?')) return;
            $.post('mod_jadwal/crud_jadwal.php?pg=format_delete', { id_format: id }, function(res) {
                if (res && res.ok) {
                    FORMAT_LIST = FORMAT_LIST.filter(function(f) { return parseInt(f.id_format, 10) !== id; });
                    renderDaftarFormat();
                    renderFormatDropdown(FORMAT_LIST.length ? FORMAT_LIST[0].id_format : 0);
                    iziToast.success({ title: 'Berhasil', message: 'Format dihapus.', position: 'topRight' });
                }
            }, 'json');
        });

        $('#form-format-jadwal').submit(function(e) {
            e.preventDefault();
            var slots = [];
            $('#tbody-format-slots tr').each(function() {
                var tr = $(this);
                slots.push({
                    sesi: tr.find('.fmt-row-sesi').val(),
                    label: tr.find('.fmt-row-label').val(),
                    jam_mulai: tr.find('.fmt-row-mulai').val(),
                    jam_selesai: tr.find('.fmt-row-selesai').val(),
                    lama_ujian: tr.find('.fmt-row-lama').val(),
                    waktuselesai: tr.find('.fmt-row-waktuselesai').val()
                });
            });

            var payload = {
                id_format: $('#fmt-id').val(),
                nama_format: $('#fmt-nama').val(),
                kode_ujian: $('#fmt-kode-ujian').val(),
                slots_json: JSON.stringify(slots)
            };
            if ($('#fmt-acak').is(':checked')) payload.acak = 1;
            if ($('#fmt-acakopsi').is(':checked')) payload.acakopsi = 1;
            if ($('#fmt-token').is(':checked')) payload.token = 1;
            if ($('#fmt-hasil').is(':checked')) payload.hasil = 1;
            if ($('#fmt-reset').is(':checked')) payload.reset = 1;

            $.post('mod_jadwal/crud_jadwal.php?pg=format_save', payload, function(res) {
                if (!res || !res.ok) {
                    iziToast.error({ title: 'Gagal', message: (res && res.message) ? res.message : 'Gagal menyimpan format.', position: 'topRight' });
                    return;
                }
                var updated = false;
                for (var i = 0; i < FORMAT_LIST.length; i++) {
                    if (parseInt(FORMAT_LIST[i].id_format, 10) === parseInt(res.format.id_format, 10)) {
                        FORMAT_LIST[i] = res.format;
                        updated = true;
                        break;
                    }
                }
                if (!updated) {
                    FORMAT_LIST.unshift(res.format);
                }
                renderDaftarFormat();
                renderFormatDropdown(res.format.id_format);
                loadFormatIntoEditor(res.format);
                iziToast.success({ title: 'Mantap!', message: res.message, position: 'topRight' });
            }, 'json').fail(function() {
                iziToast.error({ title: 'Error', message: 'Terjadi kesalahan saat menyimpan format.', position: 'topRight' });
            });
        });

        $('#jc-format').change(function() {
            applySelectedFormatToJadwalCepat();
        });

        $('#btn-buka-kelola-format').click(function() {
            $('#modalJadwalCepat').one('hidden.bs.modal', function() {
                $('#modalFormatJadwal').modal('show');
            }).modal('hide');
        });

        $('#btn-jc-besok').click(function() {
            var d = new Date();
            d.setDate(d.getDate() + 1);
            var yyyy = d.getFullYear();
            var mm = ('0' + (d.getMonth() + 1)).slice(-2);
            var dd = ('0' + d.getDate()).slice(-2);
            $('#jc-tanggal').val(yyyy + '-' + mm + '-' + dd);
        });

        $('#modalJadwalCepat').on('shown.bs.modal', function() {
            $(document).off('focusin.bs.modal');
        });
        $('#modalJadwalCepat, #modalJadwalCepat .modal-body').on('scroll', function() {
            $('#tbody-jc-slots select.select2-slot.select2-hidden-accessible').each(function() {
                if ($(this).data('select2') && $(this).data('select2').isOpen()) {
                    $(this).select2('close');
                }
            });
        });

        $('#tbody-jc-slots').on('change', '.slot-level-filter', function() {
            var tr = $(this).closest('tr');
            var lv = $(this).val();
            var $select = tr.find('.select2-slot');
            var currentVals = $select.val() || [];
            $select.select2('destroy');
            populateBankOptions($select, lv, currentVals);
            $select.select2({
                width: '100%',
                placeholder: 'Pilih Bank Soal (boleh > 1)...'
            });
        });

        $('#tbody-jc-slots').on('change', '.select2-slot', function() {
            updateJcRingkasan();
        });

        $('#form-jadwal-cepat').submit(function(e) {
            e.preventDefault();
            var adaIsi = false;
            $('#tbody-jc-slots .select2-slot').each(function() {
                var v = $(this).val();
                if (Array.isArray(v) && v.length > 0) adaIsi = true;
            });
            if (!adaIsi) {
                iziToast.warning({ title: 'Perhatian', message: 'Pilih minimal 1 bank soal di salah satu slot.', position: 'topRight' });
                return false;
            }

            $.ajax({
                type: 'POST',
                url: 'mod_jadwal/crud_jadwal.php?pg=tambahformat',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(res) {
                    if (res.errors && res.errors.length) {
                        res.errors.forEach(function(err) {
                            iziToast.error({ title: 'Gagal', message: err, position: 'topRight' });
                        });
                    }
                    if (res.dibuat > 0) {
                        var msg = res.dibuat + ' jadwal dibuat' + (res.sudahada > 0 ? ', ' + res.sudahada + ' sudah ada' : '');
                        iziToast.success({ title: 'Mantap!', message: msg, position: 'topRight' });
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else if (res.sudahada > 0 && (!res.errors || !res.errors.length)) {
                        iziToast.warning({ title: 'Info', message: res.sudahada + ' jadwal sudah ada di tanggal & sesi tersebut.', position: 'topRight' });
                    }
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                    iziToast.error({ title: 'Error', message: 'Gagal menyimpan jadwal dari format.', position: 'topRight' });
                }
            });
            return false;
        });
    });
})();
</script>

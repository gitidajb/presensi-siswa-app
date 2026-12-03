@extends('layouts.app-scan')

@section('title')
    {{ ucfirst(segments()) }}
@endsection

@section('css')
    <style>
        @media (max-width: 576px) {
            .sm-text-white{ color: #fff;}
        }
        .dt-paging{
            display: none;
        }
        .box-preview .img{
            width: 100px;
            background-size: cover !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
        }
        table tr td{
            padding: 5px !important;
        }
        table tr th{
            padding: 5px !important;
            text-align: left !important;
        }
        input.barcode-background {
            background: repeating-linear-gradient(
                90deg, /* arah horizontal */
                rgba(0, 0, 0, 0.2), /* warna garis */
                rgba(0, 0, 0, 0.2) 3px, /* ketebalan garis hitam */
                rgba(255, 255, 255, 0.2) 3px, /* warna spasi */
                rgba(255, 255, 255, 0.2) 6px  /* ketebalan spasi putih */
            );
            border-radius: 0 !important;
            color: rgba(255, 255, 255, 0.68); /* agar teks lebih kontras */
            font-size: 26px !important; /* ukuran font */
            border: 5px solid #fff !important;
            padding: 15px;
        }
    </style>




  <style>
    video, canvas {
      width: 100%;
      height: 240px;
      border: 1px solid #ccc;
      border-radius: 6px;
      object-fit: cover;
    }
    .container {
      display: flex;
      gap: 10px;
      align-items: center;
      margin-top: 10px;
    }
  </style>
@endsection

@section('js')
{{-- {!! $dataTable->scripts() !!} --}}
<script>

function timeToSeconds(t) {
    var parts = t.split(':');
    return (+parts[0]) * 3600 + (+parts[1]) * 60 + (+parts[2]);
}

function terlambatToTime(lambat, time) {
    var hours = Math.abs(Math.floor(lambat / 3600));
    var minutes = Math.abs(Math.floor((lambat % 3600) / 60));
    var seconds = Math.abs(lambat % 60);

    if (time) {
        return String(hours).padStart(2, '0') + ':' + String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
    } else {
        return hours + ' jam ' + minutes + ' menit ' + seconds + ' detik';
    }
}


function timeAddMinutes(time, pls = 1){
    let currentTime = time;
    // Split time into hours, minutes, and seconds
    let timeParts = currentTime.split(':');
    let hours = parseInt(timeParts[0]);
    let minutes = parseInt(timeParts[1]);
    let seconds = parseInt(timeParts[2]);

    // Create a new Date object
    let date = new Date();
    date.setHours(hours);
    date.setMinutes(minutes);
    date.setSeconds(seconds);

    // Add 1 minute
    // date.setMinutes(date.getMinutes() + pls);
    date.setSeconds(date.getSeconds() + 20);

    // Format back to HH:MM:SS
    let newTime = 
        String(date.getHours()).padStart(2, '0') + ':' +
        String(date.getMinutes()).padStart(2, '0') + ':' +
        String(date.getSeconds()).padStart(2, '0');

    // Update the display
    return newTime;
}

function kirimLagi(e){

    var berhasil_absen = $('#berhasil_absen')
    var gagal_absen = $('#gagal_absen')


    var data = $(e);
    data.parent().addClass('hide');
    var rfid = data.attr('rfid')
    var in_or_out = data.attr('in_or_out')
    var tanggal_masuk = data.attr('tanggal_masuk')
    var tanggal_keluar = data.attr('tanggal_keluar')
    var status_kehadiran = data.attr('status_kehadiran')
    var terlambat = data.attr('terlambat')
    var lebih_cepat = data.attr('lebih_cepat')

    $.ajax({
        url: '{{ route('std.attendance.store-scan') }}',
        type: 'POST',
        data: {
            _token              : '{{ csrf_token() }}',
            rfid                : rfid,
            in_or_out           : in_or_out,
            tanggal_masuk       : tanggal_masuk,
            tanggal_keluar      : tanggal_keluar,
            status_kehadiran    : status_kehadiran,
            terlambat           : terlambat,
            lebih_cepat         : lebih_cepat,
        },
        success : function(data){
            if (data.status == false) {
                gagal_absen.text(parseInt(gagal_absen.text())+1)
                $('#note').removeClass('hide')
                $('#'+data.data.rfid).removeClass('hide');
            } else{
                gagal_absen.text(parseInt(gagal_absen.text())-1)
                berhasil_absen.text(parseInt(berhasil_absen.text())+1)
                $('#'+data.data.rfid).removeClass('hide').html('<span class="text-success"> Berhasil </span>');

                if (gagal_absen.text() == '0') {
                    $('#note').addClass('hide')
                }
            }
        }
    });
}


    $(document).ready(function () {
        var data = JSON.parse('{!!$siswa!!}');
        var jadwal = JSON.parse('{!!$jadwal!!}');
        var result = JSON.parse('[]');

        var c = new Date();
        var cDay = c.getDay();
        var cDate = String(c.getDate()).padStart(2, '0');
        var cMonth = String(c.getMonth() + 1).padStart(2, '0');
        var cYear = c.getFullYear();

        var monthNamesIndonesian = [
            "","Januari", "Februari", "Maret", "April", "Mei", "Juni",
            "Juli", "Agustus", "September", "Oktober", "November", "Desember"
        ];
        var monthIndonesian = monthNamesIndonesian[cMonth];

        var jadwalStatus = jadwal[cDay]['status'];

        if (jadwalStatus == 'Libur') {
            $('.box-preview').addClass('hide');
            $('.box-preview-off').removeClass('hide');

            $('.box-preview-off .nama').text(jadwal[cDay]['hari']+' , '+cDate+' '+monthIndonesian+' '+cYear);
            $('.box-preview-off .jam').text(jadwal[cDay]['hari']+' Hari Libur');

            $('.box-preview-off .status').text('Tidak Diizinkan Absen di Hari Libur');
            $('#form-scan').addClass('hide');
            $('#daftar-kehadiran').addClass('hide');
            return false;
        } else{
            $('#daftar-kehadiran').removeClass('hide');
            $('#form-scan').removeClass('hide');
            $('.box-preview-off').addClass('hide');
        }


        $('#form-scan').submit(function (e) {
            e.preventDefault();
            var rfid = $('#rfid').val();
            var siswa = data[rfid];
            $('#rfid').val('').focus();
            var snapshot = null;
            @if (lembaga()->snapshot)
                var snapshot = captureSnapshot();
            @endif

            if (!siswa) {
                document.getElementById('sound_error').play();
                $('.box-preview').addClass('hide');
                $('.box-preview-off').removeClass('hide');

                $('.box-preview-off .nama').text(rfid);
                $('.box-preview-off .kelas').text('');

                $('.box-preview-off .status').text('Kartu Siswa Anda Belum Terdaftar, Silahkan Hubungi Admin');
                return false;
            } else{
                $('.box-preview-off').addClass('hide');
                $('.box-preview').removeClass('hide');
            }

            // Define date to day
            var d = new Date();
            var time =  String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0')+ ':' +  String(d.getSeconds()).padStart(2, '0');
            var day = d.getDay();
            var date = String(d.getDate()).padStart(2, '0');
            var month = String(d.getMonth() + 1).padStart(2, '0');
            var year = d.getFullYear();
            var timestamp = year + '-' + month + '-' + date + ' ' + time;



            // Check if in or out
            var inOrOutOrOff = 'in';
            if (siswa['absensi']) {
                if (siswa['absensi']['jam_keluar'] != null) {
                    inOrOutOrOff = 'off';
                } else {
                    inOrOutOrOff = 'out';
                }
            } else {
                inOrOutOrOff = 'in';
            }


            // Handle in or out
            if (inOrOutOrOff == 'off') {
                document.getElementById('sound_sudah').play();
                $('.box-preview').addClass('hide');
                $('.box-preview-off').removeClass('hide');

                $('.box-preview-off .nama').text(siswa['nama_lengkap']);
                $('.box-preview-off .kelas').text(siswa['kelas']);

                $('.box-preview-off .status').text('Anda sudah melakukan absen keluar');
                return false;
            } else{
                $('.box-preview-off').addClass('hide');
                $('.box-preview').removeClass('hide');
            }


            var jadwalMulai = jadwal[day]['jam_mulai'];
            var jadwalSelesai = jadwal[day]['jam_selesai'];

            // Convert times to seconds
            var jadwalMulaiSeconds = timeToSeconds(jadwalMulai);
            var jadwalSelesaiSeconds = timeToSeconds(jadwalSelesai);
            var timeSeconds = timeToSeconds(time);

            var lebih_cepat = '';
            var tanggal_masuk = (inOrOutOrOff == 'in') ? time : siswa['absensi']['jam_masuk'];
            var tanggal_keluar = (inOrOutOrOff == 'out') ? time : null;
            var status_kehadiran = 'Hadir';
            var status_out = '';
            var terlambat = '';

            if (inOrOutOrOff == 'in') {
                if (timeSeconds <= jadwalMulaiSeconds) {
                    document.getElementById('sound_hadir').play();
                    $('.box-preview .status').text('Absen Masuk Sukses').removeClass('text-danger').addClass('text-success');
                    var status_kehadiran = 'Hadir';

                } else {
                    document.getElementById('sound_lambat').play();
                    // Display lateness in hours, minutes, and seconds
                    $('.box-preview .status').text('Anda terlambat ' + terlambatToTime(timeSeconds - jadwalMulaiSeconds, false)).removeClass('text-success').addClass('text-danger');
                    var status_kehadiran = 'Lambat';
                    var terlambat = terlambatToTime(timeSeconds - jadwalMulaiSeconds, true);
                }
            } else {

                var status_kehadiran = siswa['absensi']['status_kehadiran'];
                var terlambat        = siswa['absensi']['terlambat'];

                var siswa_jam_masuk = timeToSeconds(timeAddMinutes(siswa['absensi']['jam_masuk'], 1));
                if (siswa_jam_masuk >= timeSeconds) {
                    document.getElementById('sound_cepat').play();
                    $('.box-preview').addClass('hide');
                    $('.box-preview-off').removeClass('hide');

                    $('.box-preview-off .nama').text(siswa['nama_lengkap']);
                    $('.box-preview-off .kelas').text(siswa['kelas']);

                    $('.box-preview-off .status').text('Absen Keluar Terlalu Cepat');
                    return false;
                }

                if (timeSeconds >= jadwalSelesaiSeconds) {
                    document.getElementById('sound_hadir').play();
                    status_out = 'On time';
                    $('.box-preview .status').text('Absen Keluar Sukses').removeClass('text-danger').addClass('text-success');
                } else {
                    document.getElementById('sound_awal').play();
                    status_out = 'Lebih Awal';
                    // Display lateness in hours, minutes, and seconds
                    $('.box-preview .status').text('Pulang Lebih Awal ' + terlambatToTime(timeSeconds - jadwalSelesaiSeconds, false)).removeClass('text-success').addClass('text-danger');
                    var lebih_cepat = terlambatToTime(timeSeconds - jadwalSelesaiSeconds, true);
                }
            }

            var attendace = inOrOutOrOff == 'in' ? time : siswa['absensi']['jam_masuk'] + ' - ' + time;

            $('.box-preview .img').css('background', 'url('+siswa[`avatar`]+')');
            $('.box-preview .nama').text(siswa['nama_lengkap']);
            $('.box-preview .kelas').text(siswa['kelas']);
            $('.box-preview .tanggal').text(jadwal[day]['now']);
            $('.box-preview .jam').text(attendace);


            // push data siswa to list data
            var data_result = {
                'rfid'            : rfid,
                'in_or_out'       : inOrOutOrOff,
                'jam_masuk'       : tanggal_masuk,
                'jam_keluar'      : tanggal_keluar,
                'status_kehadiran': status_kehadiran,
                'terlambat'       : terlambat,
                'lebih_cepat'     : lebih_cepat,
            };
            data[rfid]['absensi'] = data_result;
            
            result.push(data_result); 

            var status_absensi = '';
            if (status_kehadiran == 'Lambat') {
                status_absensi = `
                    <div class="text-danger">Lambat</div>
                    <div class="text-sm">`+terlambat+`</div>
                `;
            } 
            if (status_kehadiran == 'Hadir') {
                status_absensi = '<div class="text-success">On time</div>';
            }

            var status_absen_out = '';
            if (status_out == 'Lebih Awal') {
                status_absen_out = `
                    <div class="text-danger">Lebih Awal</div>
                    <div class="text-sm">`+lebih_cepat+`</div>
                `;
            }
            if (status_out == 'On time') {
                status_absen_out = '<div class="text-success">On time</div>';
            }

            var  tanggal_keluar_or_null = tanggal_keluar == null ? '' : tanggal_keluar;
            var html = `
            <tr>
                <td>
                    <div class="flex items-center">

                        <div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">
                            <img alt="Midone - HTML Admin Template" src="`+siswa["avatar"]+`" />
                        </div>
                        <div class="ml-2 mr-auto">
                            <div class="text-sm font-medium"> `+siswa['nama_lengkap']+` </div>
                            <div class="text-sm text-slate-500"> `+siswa['kelas']+` 
                                <span class="hide text-sm text-danger" id="`+rfid+`" >
                                <button 
                                        rfid="`+rfid+`"
                                        in_or_out="`+inOrOutOrOff+`"
                                        tanggal_masuk="`+tanggal_masuk+`"
                                        tanggal_keluar="`+tanggal_keluar+`"
                                        status_kehadiran="`+status_kehadiran+`"
                                        terlambat="`+terlambat+`"
                                        lebih_cepat="`+lebih_cepat+`" 
                                        onclick="kirimLagi(this)"
                                        class="btn btn-sm btn-pending px-1 py-0"
                                        >
                                    Kirim Lagi
                                </button> 
                                Gagal absen
                                </span>
                            </div>
                        </div>
                    </div>
                </td>
                <td> `+tanggal_masuk+` </td>
                <td> `+tanggal_keluar_or_null+` </td>
                <td>
                    `+status_absensi+`
                </td>
                <td>
                    `+status_absen_out+`
                </td>
            </tr>
            `;
            $('.tbody').prepend(html);


            // let rows = $('.tbody tr');
            // if (rows.length > 10) {
            //     rows.slice(10).remove();
            // }

            var berhasil_absen = $('#berhasil_absen')
            var gagal_absen = $('#gagal_absen')
            $.ajax({
                url: '{{ route('std.attendance.store-scan') }}',
                type: 'POST',
                data: {
                    _token              : '{{ csrf_token() }}',
                    rfid                : rfid,
                    in_or_out           : inOrOutOrOff,
                    tanggal_masuk       : tanggal_masuk,
                    tanggal_keluar      : tanggal_keluar,
                    status_kehadiran    : status_kehadiran,
                    terlambat           : terlambat,
                    lebih_cepat         : lebih_cepat,
                    snapshot            : snapshot,
                },
                success : function(data){
                    if (data.status == false) {
                        gagal_absen.text(parseInt(gagal_absen.text())+1)
                        $('#'+data.data.rfid).removeClass('hide');
                        $('#note').removeClass('hide')
                    } else {
                        berhasil_absen.text(parseInt(berhasil_absen.text())+1)
                    }
                }
            });
        });

        $('#rfid').focus();

        $('#rfid').on('focusout', function() { 
            $('#rfid').attr('placeholder', 'Klik icon scan dibawah');
        })
        $('#rfid').on('focusin', function() { 
            $('#rfid').attr('placeholder', 'Silahkan scan kartu siswa');
        })
    })
</script>

<script>
$(document).ready(function() {
    function updateClock() {
        const now = new Date();

        // Waktu
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        $('#clock').text(`${h}:${m}:${s}`);

        // Hari & tanggal
        const days = ["Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"];
        const months = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
        const dayName = days[now.getDay()];
        const date = now.getDate();
        const monthName = months[now.getMonth()];
        const year = now.getFullYear();

        $('#date').text(`${dayName}, ${date} ${monthName} ${year}`);
    }

    updateClock();
    setInterval(updateClock, 1000);
});
</script>
@if (lembaga()->snapshot)
<script>
  let stream;

  $(document).ready(async function() {
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: true });
      const video = $('#camera').get(0);
      video.srcObject = stream;

      // Tunggu sampai metadata (ukuran video) sudah siap
      video.addEventListener('loadedmetadata', () => {
        // Sesuaikan ukuran video agar proporsional
        video.width = video.videoWidth;
        video.height = video.videoHeight;
      });
    } catch (err) {
      alert('Tidak dapat mengakses kamera: ' + err.message);
    }
  });


  function captureSnapshot() {
    const video = $('#camera').get(0);
    const canvas = $('#snapshot').get(0);
    const context = canvas.getContext('2d');

    // Samakan ukuran canvas dengan video aktual
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    // Gambar frame dari video ke canvas (presisi rasio)
    context.drawImage(video, 0, 0, canvas.width, canvas.height);

    // Preview hasil capture (opsional)
    $('#snapshot').show();

    // Hasil base64
    const imageData = canvas.toDataURL('image/png');
    return imageData;
  }
</script>
@endif


@endsection

@section('content')
<div class="content sm:mt-10" style="padding: 0;background: transparent">
    <div class="grid grid-cols-12 gap-6 mb-10 pb-10">
        <div class="col-span-12 lg:col-span-4"></div>
        <div class="col-span-12 lg:col-span-4">
            
            <audio id="sound_awal"><source src="{{asset("assets/audio/awal-sound.mpeg")}}" type="audio/ogg"><source src="{{asset("assets/audio/awal-sound.mpeg")}}" type="audio/mpeg"></audio>
            <audio id="sound_error"><source src="{{asset("assets/audio/error.mpeg")}}" type="audio/ogg"><source src="{{asset("assets/audio/error.mpeg")}}" type="audio/mpeg"></audio>
            <audio id="sound_hadir"><source src="{{asset("assets/audio/hadir-sound.mpeg")}}" type="audio/ogg"><source src="{{asset("assets/audio/hadir-sound.mpeg")}}" type="audio/mpeg"></audio>
            <audio id="sound_lambat"><source src="{{asset("assets/audio/05.mp3")}}" type="audio/ogg"><source src="{{asset("assets/audio/05.mp3")}}" type="audio/mpeg"></audio>
            <audio id="sound_sudah"><source src="{{asset("assets/audio/sudah.mpeg")}}" type="audio/ogg"><source src="{{asset("assets/audio/sudah.mpeg")}}" type="audio/mpeg"></audio>
            <audio id="sound_cepat"><source src="{{asset("assets/audio/cepat.mpeg")}}" type="audio/ogg"><source src="{{asset("assets/audio/cepat.mpeg")}}" type="audio/mpeg"></audio>
                
            <div class="grid box grid-cols-12 gap-6 sm:mt-10">
                <div class="col-span-12 p-5 text-center">
                    <div id="clock" style="font-size: 50px; font-weight: bold;" class="p-5 text-success"></div>
                    <div id="date" style="font-size: 18px; color: gray;"></div>
                </div>
            </div>
                
            <div class="grid box grid-cols-12 gap-6 mt-5">
                <div class="col-span-12">
                    <form action="" method="post" id="form-scan">
                        @csrf
                        <input type="text" placeholder="Silahkan scan kartu siswa" name="rfid" autocomplete="off" id="rfid" class="form-control form-control-lg barcode-background">
                        <button type="submit" style="display: none"></button>
                    </form>
                </div>
            </div>

            <div class="grid box p-5 mt-5 grid-cols-12 gap-6 box-preview-result hide">
                <div class="col-span-12">
                    <div class="flex">
                        <div class="text-8xl text-success font-medium">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-20 h-20 lucide-check-check"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>
                        </div>
                        <div class="pl-3">
                            <div class="text-3xl font-medium text-success count"></div>
                            <div class="text-lg font-medium text-slate-500 message"></div>
                        </div>
                    </div>
                </div>
            </div>

            

            @if (lembaga()->snapshot)
                <div class="grid box p-5 mt-5 grid-cols-12 gap-6">
                    <div class="col-span-6">
                        <video id="camera" autoplay playsinline></video>
                    </div>
                    <div class="col-span-6">
                        <canvas id="snapshot"></canvas>
                    </div>
                </div>
            @endif

            <div class="grid box p-5 mt-5 grid-cols-12 gap-6 box-preview-off hide">
                <div class="col-span-12">
                    <div class="flex">
                        <div class="text-8xl text-danger font-medium">
                            X
                        </div>
                        <div class="pl-3">
                            <div class="text-lg font-medium nama"></div>
                            <div class="text-lg text-slate-500 font-medium kelas"></div>
                            <div class="text-3xl font-medium jam"></div>
                            <div class="text-sm text-danger status"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid box p-5 mt-5 grid-cols-12 gap-6 box-preview hide">
                <div class="col-span-12">
                    <div class="flex">
                        <div class="img border border-gray-200 " style="background: url({{asset('dist/images/profile-1.jpg')}});">
                        </div>
                        <div class="pl-3">
                            <div class="text-lg font-medium nama"></div>
                            <div class="text-lg text-slate-500 font-medium kelas"></div>
                            <div class="text-sm tanggal"></div>
                            <div class="text-3xl font-medium jam"></div>
                            <div class="text-sm status"></div>
                        </div>
                    </div>
                </div>
            </div>


            <div class="grid box p-5 mt-5 grid-cols-12 gap-6">
                <div class="col-span-12">
                    <table>
                        <tr>
                            <td style="width:20px" class="text-xl p-0 font-medium text-warning">{{count(json_decode($siswa,1))}}</td>
                            <td>: Total Siswa</td>
                        </tr>
                        <tr>
                            <td style="width:20px" class="text-xl p-0 font-medium text-success" id="berhasil_absen">{{count(json_decode($absen,1))}}</td>
                            <td>: Berhasil Absen</td>
                        </tr>
                        <tr>
                            <td style="width:20px" class="text-xl p-0 font-medium text-danger" id="gagal_absen">0</td>
                            <td>: Gagal Absen</td>
                        </tr>
                        <tr class="hide" id="note">
                            <td colspan="2" class="text-slate-500">Jika terdapat kegagalan sistem silahkan klik tombol "Kirim lagi" pada daftar kehadiran di bawah</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="grid box p-5 mt-5 grid-cols-12 gap-6 mb-10 pb-10" id="daftar-kehadiran">
                <div class="col-span-12">
                    <h2 class="intro-y text-lg font-medium">
                        Daftar Kehadiran
                    </h2>
                    <!-- BEGIN: Data List -->
                    <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
                        {{-- {{ $dataTable->table() }} --}}



                        <div id="datatable_wrapper" class="dt-container dt-empty-footer">
                            <div id="" class="table-responsive">
                                <table class="table dataTable" id="datatable" style="width: 100%;">
                                    <colgroup>
                                        <col data-dt-column="0" style="width: 250.508px;" />
                                        <col data-dt-column="1" style="width: 89.1172px;" />
                                        <col data-dt-column="2" style="width: 86.8281px;" />
                                        <col data-dt-column="3" style="width: 68.5469px;" />
                                    </colgroup>
                                    <thead>
                                        <tr role="row">
                                            <th title="Siswa" data-dt-column="0" rowspan="1" colspan="1" class="dt-orderable-none" aria-label="Siswa"><span class="dt-column-title">Siswa</span><span class="dt-column-order"></span></th>
                                            <th title="Jam Masuk" data-dt-column="1" rowspan="1" colspan="1" class="dt-orderable-none dt-ordering-desc" aria-sort="descending" aria-label="Jam Masuk"><span class="dt-column-title">In</span><span class="dt-column-order"></span></th>
                                            <th title="Jam Keluar" data-dt-column="2" rowspan="1" colspan="1" class="dt-orderable-none" aria-label="Jam Keluar"><span class="dt-column-title">Out</span><span class="dt-column-order"></span></th>
                                            <th title="Status" data-dt-column="3" rowspan="1" colspan="1" class="dt-orderable-none" aria-label="Status"><span class="dt-column-title">Status In</span><span class="dt-column-order"></span></th>
                                            <th title="Status" data-dt-column="3" rowspan="1" colspan="1" class="dt-orderable-none" aria-label="Status"><span class="dt-column-title">Status Out</span><span class="dt-column-order"></span></th>
                                        </tr>
                                    </thead>
                                    <tbody class="tbody">
                                        @foreach ($absen as $item)
                                            <tr>
                                                <td>
                                                    <div class="flex items-center">
                                                        <div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">
                                                            <img alt="Midone - HTML Admin Template" src="{{ asset('storage/'.$item->siswa->avatar) }}" />
                                                        </div>
                                                        <div class="ml-2 mr-auto">
                                                            <div class="text-sm font-medium"> {{ $item->siswa->nama_lengkap }} </div>
                                                            <div class="text-sm text-slate-500"> {{ $item->siswa->kelas->nama }} </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="sorting_1">{{ \Carbon\Carbon::parse($item->tanggal_masuk)->format('H:i:s') }}</td>
                                                <td> {{ $item->tanggal_keluar ? \Carbon\Carbon::parse($item->tanggal_keluar)->format('H:i:s') : '' }} </td>
                                                <td>
                                                    @if ($item->status_kehadiran == 'Lambat') 
                                                        <div class="text-danger">Lambat</div>
                                                        <div class="text-xs text-slate-500">{{$item->terlambat}}</div>
                                                    @endif 
                                                    @if ($item->status_kehadiran == 'Hadir') 
                                                        <div class="text-success">On time</div>
                                                    @endif
                                                    @if ($item->status_kehadiran == 'Izin') 
                                                        <div class="text-warning">Izin</div>
                                                    @endif
                                                    @if ($item->status_kehadiran == 'Sakit') 
                                                        <div class="text-warning">Sakit</div>
                                                    @endif
                                                    @if ($item->status_kehadiran == 'Alpa') 
                                                        <div class="text-danger">Alpa</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($item->lebih_cepat)
                                                        <div class="text-danger">Lebih Awal</div>
                                                        <div class="text-xs text-slate-500">{{$item->lebih_cepat}}</div>
                                                    @else
                                                        @if ($item->tanggal_keluar)
                                                            <div class="text-success">On time</div>
                                                        @endif
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot></tfoot>
                                </table>
                            </div>
                        </div>
                        



                    </div>
                    <!-- END: Data List -->
                </div>
            </div>

        </div>
        <div class="col-span-12 lg:col-span-4"></div>
    </div>
    {{-- <div style="position: fixed;bottom: 10px;width: 100%;z-index: 999;">
        <div class="grid grid-cols-12">
            <div class="col-span-12 lg:col-span-4"></div>
            <div class="col-span-12 text-center lg:col-span-4 pr-3">
                <div class="flex" style="align-items: center;margin-bottom: -45px;"> 
                    <div class="w-full text-center">
                        <button onclick="window.history.back()" class="btn btn-rounded btn-pending text-left w-32 h-12"> 
                            <svg data-v-14c8c335="" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-undo-2 lucide-icon customizable"><path d="M9 14 4 9l5-5"></path><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"></path></svg>
                        </button>
                        <a href="" class="btn btn-rounded btn-success text-white text-right w-32 h-12"> 
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-refresh-ccw-dot"><path d="M3 2v6h6"/><path d="M21 12A9 9 0 0 0 6 5.3L3 8"/><path d="M21 22v-6h-6"/><path d="M3 12a9 9 0 0 0 15 6.7l3-2.7"/><circle cx="12" cy="12" r="1"/></svg>
                        </a>
                    </div>
                </div><br>
                <button onclick="$('#rfid').focus();" class="btn btn-primary btn-rounded w-20 h-20" style="margin-top:-100px"> 
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-qr-code"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/></svg>
                </button>
            </div>
            <div class="col-span-12 lg:col-span-4"></div>
        </div>
    </div> --}}
</div>



@endSection
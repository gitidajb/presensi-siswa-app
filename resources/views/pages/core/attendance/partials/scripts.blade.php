<script>

function timeToSeconds(t) {
    var parts = t.split(':');
    return (+parts[0]) * 3600 + (+parts[1]) * 60 + (+parts[2]);
}

// Kept for backwards compatibility if needed elsewhere, but no longer used for attendance logic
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
    let timeParts = currentTime.split(':');
    let hours = parseInt(timeParts[0]);
    let minutes = parseInt(timeParts[1]);
    let seconds = parseInt(timeParts[2]);

    let date = new Date();
    date.setHours(hours);
    date.setMinutes(minutes);
    date.setSeconds(seconds);
    date.setSeconds(date.getSeconds() + 20);

    let newTime = 
        String(date.getHours()).padStart(2, '0') + ':' +
        String(date.getMinutes()).padStart(2, '0') + ':' +
        String(date.getSeconds()).padStart(2, '0');

    return newTime;
}

function kirimLagi(e){
    var berhasil_absen = $('#berhasil_absen')
    var gagal_absen = $('#gagal_absen')

    var data = $(e);
    data.parent().addClass('hide');
    var rfid = data.attr('rfid')

    $.ajax({
        url: '{{ route('core.attendance.store-scan') }}',
        type: 'POST',
        data: {
            _token : '{{ csrf_token() }}',
            rfid   : rfid,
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
        var result = [];

        $('#form-scan').submit(function (e) {
            e.preventDefault();
            var rfid = $('#rfid').val();
            $('#rfid').val('').focus();
            
            if (!rfid) {
                return false;
            }

            var snapshot = null;
            @if (lembaga()->snapshot)
                snapshot = captureSnapshot();
            @endif

            // Send RFID scan to backend for processing
            var berhasil_absen = $('#berhasil_absen');
            var gagal_absen = $('#gagal_absen');

            $.ajax({
                url: '{{ route('core.attendance.store-scan') }}',
                type: 'POST',
                data: {
                    _token   : '{{ csrf_token() }}',
                    rfid     : rfid,
                    snapshot : snapshot,
                },
                success : function(response){
                    console.log(response);
                    
                    if (response.status == false) {
                        // Handle error cases
                        gagal_absen.text(parseInt(gagal_absen.text())+1);
                        $('#'+rfid).removeClass('hide');
                        $('#note').removeClass('hide');

                        // Display error message
                        document.getElementById('sound_error').play();
                        $('.box-preview').addClass('hide');
                        $('.box-preview-off').removeClass('hide');
                        // if () {
                            
                        // }
                        $('.box-preview .img').css('background', 'url('+response.siswa_avatar+')');
                        $('.box-preview-off .nama').text(response.data.siswa_nama+' ( '+ rfid +' )');
                        $('.box-preview-off .kelas').text(response.data.siswa_kelas);
                        $('.box-preview-off .status').text(response.message || 'Terjadi kesalahan');
                    } else {
                        // Success
                        berhasil_absen.text(parseInt(berhasil_absen.text())+1);
                        
                        var data = response.data;
                        
                        // Play appropriate sound
                        if (data.sound_file) {
                            var soundElement = document.getElementById(data.sound_file);
                            if (soundElement) {
                                soundElement.play();
                            }
                        }

                        // Update preview UI
                        $('.box-preview-off').addClass('hide');
                        $('.box-preview').removeClass('hide');
                        $('.box-preview .img').css('background', 'url('+data.siswa_avatar+')');
                        $('.box-preview .nama').text(data.siswa_nama);
                        $('.box-preview .kelas').text(data.siswa_kelas);
                        $('.box-preview .tanggal').text(data.current_date_formatted);

                        // Determine attendance display text
                        var attendanceText = '';
                        if (data.in_or_out == 'in') {
                            attendanceText = data.check_in_time;
                            
                            if (data.status_in == 'Lambat' || data.status_in == 'Toleransi') {
                                $('.box-preview .status').text('Anda terlambat ' + data.late_duration)
                                    .removeClass('text-success').addClass('text-danger');
                            } else {
                                $('.box-preview .status').text('Absen Masuk Sukses')
                                    .removeClass('text-danger').addClass('text-success');
                            }
                        } else {
                            attendanceText = data.check_in_time + ' - ' + data.check_out_time;
                            
                            if (data.status_out == 'Lebih Awal') {
                                $('.box-preview .status').text('Pulang Lebih Awal ' + data.early_leave_duration)
                                    .removeClass('text-success').addClass('text-danger');
                            } else {
                                $('.box-preview .status').text('Absen Keluar Sukses')
                                    .removeClass('text-danger').addClass('text-success');
                            }
                        }
                        $('.box-preview .jam').text(attendanceText);

                        // Build table row HTML
                        var statusHtml = '';
                        if (data.status_in == 'Lambat' || data.status_in == 'Toleransi') {
                            statusHtml = '<div class="text-danger">'+data.status_in+'</div><div class="text-sm">'+data.late_duration+'</div>';
                        } else {
                            statusHtml = '<div class="text-success">On time</div>';
                        }

                        var statusOutHtml = '';
                        if (data.status_out == 'Lebih Awal') {
                            statusOutHtml = '<div class="text-danger">Lebih Awal</div><div class="text-sm">'+data.early_leave_duration+'</div>';
                        } else if (data.status_out == 'On time') {
                            statusOutHtml = '<div class="text-success">On time</div>';
                        }

                        var checkOutDisplay = data.check_out_time || '';
                        var html = `
                        <tr>
                            <td>
                                <div class="flex items-center">
                                    <div class="w-8 h-8 flex-none image-fit rounded-md overflow-hidden">
                                        <img alt="Student" src="`+data.siswa_avatar+`" />
                                    </div>
                                    <div class="ml-2 mr-auto">
                                        <div class="text-sm font-medium"> `+data.siswa_nama+` </div>
                                        <div class="text-sm text-slate-500"> `+data.siswa_kelas+` </div>
                                    </div>
                                </div>
                            </td>
                            <td> `+data.check_in_time+` </td>
                            <td> `+checkOutDisplay+` </td>
                            <td>
                                `+statusHtml+`
                            </td>
                            <td>
                                `+statusOutHtml+`
                            </td>
                        </tr>
                        `;
                        $('.tbody').prepend(html);

                        result.push({
                            'rfid': rfid,
                            'in_or_out': data.in_or_out,
                            'check_in': data.check_in_time,
                            'check_out': data.check_out_time,
                            'status': data.status_attendance,
                            'late_duration': data.late_duration,
                            'early_leave_duration': data.early_leave_duration,
                        });
                    }
                },
                error: function(xhr, status, error) {
                    gagal_absen.text(parseInt(gagal_absen.text())+1);
                    $('#'+rfid).removeClass('hide');
                    $('#note').removeClass('hide');
                    
                    document.getElementById('sound_error').play();
                    // $('.box-preview').addClass('hide');
                    // $('.box-preview-off').removeClass('hide');
                    // $('.box-preview-off .nama').text(rfid);
                    // $('.box-preview-off .kelas').text('');
                    // $('.box-preview-off .status').text('Error: ' + error);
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
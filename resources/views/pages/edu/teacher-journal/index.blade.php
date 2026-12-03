@extends('layouts.app')

@section('content')
<div class="content">

    <div class="grid box p-5 pt-0 grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-6 overflow-auto lg:overflow-visible">
            <h2 class="intro-y text-lg font-medium mt-5">
                {{ $title }}
            </h2>
            <p class="text-gray-600 text-sm">
                Halaman untuk mengelola absensi harian guru.
            </p>
        </div>
        <div class="intro-y col-span-6 flex items-center justify-end">
            <h2 class="intro-y text-lg font-medium mt-5 text-success">
                {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
            </h2>
        </div>
    </div>


    <div class="grid box p-5 grid-cols-12 gap-6 mt-5">
        <div class="col-span-12 mb-4">
            <h2 class="text-xl font-bold">Jadwal Hari Ini</h2>
            <p class="text-gray-600 text-sm">
                Berikut adalah jadwal mengajar untuk hari ini {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}.
            </p>
        </div>
        @forelse ($schedules as $key => $schedule)
            <div class="col-span-12 sm:col-span-6 lg:col-span-6 xl:col-span-6 2xl:col-span-6">
                <div class="p-3 border border-slate-200 rounded-lg shadow-md">
                    <div class="mb-4">

                        {{-- 
                            Tambahkan tab 
                            Home | Siswa | Catatan
                        --}}
                        

                        {{-- Tab home --}}
                        <table>
                            <tr>
                                <td>Kelas</td>
                                <td>: <b>{{ $schedule->stdClass->name }}</b> </td>
                            </tr>
                            <tr>
                                <td>Mata Pelajaran</td>
                                <td>: <b>{{ $schedule->subject->name }}</b> </td>
                            </tr>
                            <tr>
                                <td>Guru / Pengajar</td>
                                <td>: <b>{{ $schedule->personnel->name }}</b> </td>
                            </tr>
                            <tr>
                                <td>Jam</td>
                                <td>: <b>{{ $schedule->startSessionTime->time_period }} - {{ $schedule->endSessionTime->time_period }}</b> </td>
                            </tr>
                            <tr>
                                <td>Waktu</td>
                                <td>: <b>{{ $schedule->startSessionTime->start_time }} - {{ $schedule->endSessionTime->end_time }} </b> </td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>
                                    <button onclick="showAttendanceForm({{ $schedule->id }}, {{ $schedule->stdClass->id }} ,{{ $schedule->start_session_time_id }})"
                                        class="text-sm px-3 py-1 bg-success hover:bg-gray-600 text-white rounded transition"
                                        data-tw-toggle="modal" data-tw-target="#absent-now">
                                        Absen Sekarang
                                    </button>
                                    <button onclick="showHistory({{ $schedule->id }})"
                                        class="text-sm px-3 py-1 bg-warning hover:bg-gray-600 text-white rounded transition">
                                        Riwayat
                                    </button>

                                </td>
                            </tr>
                        </table>
                        {{-- end tab home --}}
                    </div>
                </div>
            </div>
            
        @empty
        @endforelse
    </div>
</div>


<!-- Modal for Attendance Form -->
<div id="absent-now" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="intro-y box">
                <div id="input" class="p-5">
                    <div class="flex flex-col sm:flex-row items-center pb-5">
                        <h2 class="font-medium text-lg mr-auto">
                            Tambah {{ $title }}
                        </h2>
                    </div>
                    <form action="{{ route($route.'.store') }}" id="form-add" enctype="multipart/form-data" method="post">
                        @csrf

                        <div class="grid grid-cols-12 gap-x-6 mt-5">

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-add-time_period" class="form-label">Periode Jam Pelajaran</label>
                                    <input id="input-add-time_period" name="time_period" type="number" class="form-control" placeholder="Contoh: Jam 1, Jam 2">
                                    <div class="form-help text-danger err err-time_period"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-add-start_time" class="form-label">Jam Mulai</label>
                                    <input id="input-add-start_time" name="start_time" type="time" class="form-control">
                                    <div class="form-help text-danger err err-start_time"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12 lg:col-span-6">
                                <div>
                                    <label for="input-add-end_time" class="form-label">Jam Selesai</label>
                                    <input id="input-add-end_time" name="end_time" type="time" class="form-control">
                                    <div class="form-help text-danger err err-end_time"></div>
                                </div>
                            </div>

                            <div class="intro-y col-span-12">
                                <div>
                                    <label for="input-add-description" class="form-label">Deskripsi</label>
                                    <textarea id="input-add-description" name="description" class="form-control" placeholder="Deskripsi (opsional)"></textarea>
                                    <div class="form-help text-danger err err-description"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <button type="button" data-tw-dismiss="modal" id="btn-add-cancel" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                            <button type="submit" id="btn-add" class="btn btn-custom-warning w-24">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- Modal for History -->
<div id="historyModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-gray-500 to-gray-600 text-white px-6 py-4 flex justify-between items-center">
            <h3 class="text-lg font-bold">Riwayat Absensi</h3>
            <button onclick="closeHistoryModal()" class="text-2xl leading-none">&times;</button>
        </div>

        <div id="historyContent" class="p-6">
            <!-- Will be filled by JavaScript -->
        </div>
    </div>
</div>

@endsection

@section('js')
<script>
function showAttendanceForm(scheduleId, classId, timeId) {
    // Tampilkan modal terlebih dahulu
    $.ajax({
        url: `{{route('edu.teacher-journal.students')}}?class_id=${classId}&schedule_id=${scheduleId}&session_time_id=${timeId}&date={{ date('Y-m-d') }}`,
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if (data.success) {
                const schedule = data.data.schedule;
                const students = data.data.students;

                $('#scheduleId').val(scheduleId);
                $('#sessionTimeId').val(timeId);

                // Build students table
                let html = '';
                students.forEach(student => {
                    html += `
                        <div class="flex items-center justify-between bg-primary p-3 rounded border border-gray-200">
                            <label class="flex-1">
                                <span class="text-sm">${student.name} (${student.nisn})</span>
                            </label>
                            <select name="students[${student.id}]" required
                                class="px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-success">
                                <option value="">Pilih Status</option>
                                <option value="hadir">Hadir</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="alpa">Alpa</option>
                            </select>
                            <input type="text" name="student_notes[${student.id}]" placeholder="Catatan..."
                                class="ml-2 px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-success"
                                style="width: 120px;">
                        </div>
                    `;
                });

                $('#studentsContainer').html(html);
            } else {
                showToast(data.message || 'Gagal memuat data siswa', 'error');
            }
        },
        error: function(error) {
            console.error('Error:', error);
            showToast('Error loading attendance form', 'error');
        }
    });
}

function closeAttendanceModal() {
    $('#attendanceModal').addClass('hidden');
    $('#attendanceForm')[0].reset();
}

function closeHistoryModal() {
    $('#historyModal').addClass('hidden');
}

function showHistory(scheduleId) {
    $.ajax({
        url: `/edu/teacher-journal/history?schedule_id=${scheduleId}`,
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            if (data.success) {
                let html = '<div class="space-y-3">';
                
                if (data.data.length === 0) {
                    html += '<p class="text-center text-gray-500">Belum ada data absensi</p>';
                } else {
                    data.data.forEach(record => {
                        const hadir = record.student_attendances?.filter(s => s.status === 'hadir').length || 0;
                        const izin = record.student_attendances?.filter(s => s.status === 'izin').length || 0;
                        const sakit = record.student_attendances?.filter(s => s.status === 'sakit').length || 0;
                        const alpa = record.student_attendances?.filter(s => s.status === 'alpa').length || 0;

                        html += `
                            <div class="border border-gray-200 rounded p-3 bg-primary">
                                <div class="flex justify-between mb-2">
                                    <span class="font-semibold text-sm">${record.date}</span>
                                    <span class="text-xs text-gray-600">${record.topic}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2 text-xs">
                                    <div class="bg-green-100 text-green-800 px-2 py-1 rounded text-center font-semibold">Hadir: ${hadir}</div>
                                    <div class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-center font-semibold">Izin: ${izin}</div>
                                    <div class="bg-orange-100 text-orange-800 px-2 py-1 rounded text-center font-semibold">Sakit: ${sakit}</div>
                                    <div class="bg-red-100 text-red-800 px-2 py-1 rounded text-center font-semibold">Alpa: ${alpa}</div>
                                </div>
                            </div>
                        `;
                    });
                }
                
                html += '</div>';
                $('#historyContent').html(html);
                $('#historyModal').removeClass('hidden');
            }
        },
        error: function(error) {
            console.error('Error:', error);
            showToast('Error loading history', 'error');
        }
    });
}

// Form submission
$(document).on('submit', '#attendanceForm', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const data = Object.fromEntries(formData);

    $.ajax({
        url: '{{ route("edu.teacher-journal.store") }}',
        type: 'POST',
        dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify(data),
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(data) {
            if (data.success) {
                showToast('Absensi berhasil disimpan', 'success');
                closeAttendanceModal();
                setTimeout(() => location.reload(), 1500);
            } else {
                showToast(data.message || 'Gagal menyimpan absensi', 'error');
            }
        },
        error: function(error) {
            console.error('Error:', error);
            showToast('Error saving attendance', 'error');
        }
    });
});

function showToast(message, type = 'info') {
    const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
    const $toast = $(`<div class="fixed bottom-4 right-4 px-6 py-3 rounded text-white font-semibold ${bgColor}">${message}</div>`);
    
    $('body').append($toast);
    
    setTimeout(() => $toast.remove(), 3000);
}
</script>
@endsection

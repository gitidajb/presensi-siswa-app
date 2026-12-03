<?php

namespace App\Http\Controllers\Std;

use App\DataTables\Std\SiswaSummaryDataTable;
use App\DataTables\Std\SiswaSummaryDetailDataTable;
use App\DataTables\Std\AttendanceDataTable;
use App\Http\Requests\Std\AttendanceRequest;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use App\Http\Controllers\Controller;
use App\Services\Core\AttendanceScheduleServices;
use App\Services\Core\AttendanceServices;
use App\Services\Std\AttendanceCorrectionServices;
use App\Services\Std\AttendanceManualServices;
use App\Support\Rbac;
use App\Services\Std\ClassesServices;
use App\Services\Std\StudentServices;
use App\Models\Std\StdClass;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;

class AttendanceController extends Controller
{
    protected $serviceAbsensi;
    protected $serviceSiswa;
    protected $serviceKelas;
    protected $serviceJadwal;
    protected $serviceManual;
    protected $viewDir = 'pages.std.attendance.';
    protected $route = 'std.attendance';
    protected $title = 'Presensi Siswa';

     /**
     * Create a new controller instance.
     *
     * @return void
     */

    public function __construct()
    {
        $this->serviceAbsensi = new AttendanceServices();
        $this->serviceSiswa = new StudentServices();
        $this->serviceKelas = new ClassesServices();
        $this->serviceJadwal = new AttendanceScheduleServices();
        $this->serviceManual = new AttendanceManualServices();
    }
    /**
     * Daftar absensi siswa + CRUD input manual.
     * Filter: tahun ajaran, semester, kelas, status, start date, end date
     * (default: tahun ajaran & semester aktif, hari ini).
     */
    public function index(AttendanceDataTable $dataTable, Request $request)
    {
        Carbon::setLocale('id');

        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;

        $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
        $data['activeAcademicYearId'] = AcademicYear::where('status', 'Active')->value('id');
        $data['semesters'] = Semester::orderByDesc('id')->get();
        $data['activeSemesterId'] = Semester::where('status', 'Active')->value('id');
        $data['classes'] = StdClass::orderBy('name')->get();
        $data['statuses'] = AttendanceManualServices::STATUSES;
        $data['filterStatuses'] = AttendanceManualServices::FILTER_STATUSES;
        $data['students'] = $this->serviceManual->studentOptions();

        $data['today'] = date('Y-m-d');
        $data['todayText'] = Carbon::now()->translatedFormat('d F Y');

        return $dataTable->render($this->viewDir.'index', $data);
    }

    function snapshot(Request $request) 
    {
        return $this->serviceAbsensi->snapshot($request);
    }

    function summary(SiswaSummaryDataTable $dataTable, Request $request, $id=null)
    {
        if (!$id) {
            Carbon::setLocale('id');
            $data['thisMounth'] = Carbon::parse(date('Y-m-01'))->translatedFormat('01 F Y') . ' - ' . Carbon::now()->translatedFormat('d F Y');
            // $data['thisMounth'] = Carbon::parse(date('Y-m-01'))->translatedFormat('01 F Y') . ' - ' . Carbon::now()->translatedFormat('d F Y');
            // pilihan filter: tahun ajaran, semester, dan kelas (default: tahun ajaran dan semester aktif)
            $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
            $data['activeAcademicYearId'] = AcademicYear::where('status', 'Active')->value('id');
            $data['semesters'] = Semester::orderByDesc('id')->get();
            $data['activeSemesterId'] = Semester::where('status', 'Active')->value('id');
            $data['classes'] = StdClass::orderBy('name')->get();
            return $dataTable->render($this->viewDir.'summary', $data); 
        } else{
            return $this->detail($id, $request);
        }
    }

    function detail($id, ?Request $request = null) 
    {   
        try {
            $id = Crypt::decrypt($id);
            $dataTable = new SiswaSummaryDetailDataTable();
            // identitas siswa dari snapshot absensi (bukan data master)
            $siswa = $dataTable->studentHeader((int) $id);
            if (!$siswa) return redirect('summary');
            Carbon::setLocale('id');
            $data['siswa'] = $siswa;

            // Data form koreksi (modal pada summary detail): hanya bila user boleh mengedit
            if (Rbac::can('edit')) {
                $data['statuses']      = AttendanceManualServices::STATUSES;
                $data['students']      = $this->serviceManual->studentOptions();
                $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
                $data['semesters']     = Semester::orderByDesc('id')->get();
                $data['today']         = date('Y-m-d');
            }

            $data['thisMounth'] = Carbon::parse(date('Y-m-01'))->translatedFormat('01 F Y') . ' - ' . Carbon::now()->translatedFormat('d F Y');
            // periode dari filter halaman summary (start_date, end_date, academic_year_id)
            $start = $request?->query('start_date');
            $end   = $request?->query('end_date');
            if ($start || $end) {
                $start = $start ?: date('Y-m-01', strtotime($end));
                $end   = $end ?: date('Y-m-d');
                $data['thisMounth'] = Carbon::parse($start)->translatedFormat('d F Y') . ' - ' . Carbon::parse($end)->translatedFormat('d F Y');
            } elseif ($request?->query('academic_year_id') || $request?->query('semester_id')) {
                $data['thisMounth'] = 'Seluruh periode terpilih';
            }
            return $dataTable->render($this->viewDir.'summary-detail', $data); 
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            // return $e;
            return abort(404);
        } catch (\Exception $e) {
            // return $e;
            return abort(404);  // or handle the error as appropriate
        }
        
    }


    function history(Request $request, $id=null)
    {   
        if (!$id) {
            $result = $this->serviceAbsensi->jsonData($request);
            $data['data']               = $result['data'];
            $data['range']              = $result['range'];
            $data['exists']             = $result['exists'];

            $data['lembaga']            = $result['lembaga'];
            $data['lembaga_aktif']      = $result['lembaga_aktif'];            

            $data['kelas']              = $result['kelas'];
            $data['kelas_aktif']        = $result['kelas_aktif'];
            // return $data['data'];
            return view('pages.history.index', $data);
        } else{
            return $this->historyDetail($id, $request);
        }
    }

    function historyDetail($id, Request $request)
    {
        try {
            $id = Crypt::decrypt($id);
            // return $id;
            $siswaGet = $this->serviceAbsensi->historyDetail($id, $request);
            // return $siswaGet;
            $data['range']          = $siswaGet['range'];
            $data['exists']         = $siswaGet['exists'];

            $data['lembaga']        = $siswaGet['lembaga'];
            $data['lembaga_aktif']  = $siswaGet['lembaga_aktif'];            

            $data['kelas']          = $siswaGet['kelas'];
            $data['kelas_aktif']    = $siswaGet['kelas_aktif'];
            $absensi = [];
            if ($siswaGet['data']) {
                $absensi = $siswaGet['data'];
            }
            $data['data']       = $absensi;
            return view('pages.history.detail', $data);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return $e;
            // return abort(404);
        } catch (\Exception $e) {
            return $e;
            // return abort(404);  // or handle the error as appropriate
        }
        
    }


    public function scan(Request $request)
    {
        $data['absen'] = $this->serviceAbsensi->getLimit();
        // return $data;
        $data['jadwal'] = $this->serviceJadwal->json();
        $data['siswa'] = str_replace("'", "`",$this->serviceSiswa->json());
        // return var_dump($data['siswa']);
        // return $data['siswa'];
        return view($this->viewDir.'.scan', $data);
    }

    function storeScan(Request $request) 
    {
        return $this->serviceAbsensi->storeScan($request);    
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttendanceRequest $request)
    {
        return $this->serviceManual->store($request);
    }

    /**
     * Data satu absensi (JSON) untuk form edit.
     */
    public function edit(string $id)
    {
        return response()->json($this->serviceManual->edit($id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttendanceRequest $request, string $id)
    {
        // Update manual + pengecekan surat SP yang terdampak (siswa/periode lama & baru)
        return (new AttendanceCorrectionServices())->updateWithSp($request, $id);
    }

    /**
     * Koreksi absensi dari summary detail (alur edit manual + alasan opsional + ringkasan SP).
     */
    public function koreksi(AttendanceRequest $request, string $id)
    {
        abort_unless(Rbac::can('edit'), 403);

        return (new AttendanceCorrectionServices())->correct($request, $id);
    }

    /** Surat SP siswa pada periode terkait (untuk peringatan setelah koreksi). */
    public function koreksiSpLetters(Request $request, string $studentId)
    {
        abort_unless(Rbac::can('edit'), 403);

        return response()->json((new AttendanceCorrectionServices())->spOverview(
            (int) $studentId,
            $request->query('academic_year_id'),
            $request->query('semester_id')
        ));
    }

    /** Cabut manual draf SP (belum terbit); alasan pencabutan wajib. */
    public function koreksiRevokeSp(Request $request, string $letterId)
    {
        abort_unless(Rbac::can('edit'), 403);

        $request->validate(
            ['note' => ['required', 'string', 'min:3', 'max:500']],
            [
                'note.required' => 'Alasan pencabutan wajib diisi.',
                'note.min'      => 'Alasan pencabutan minimal 3 karakter.',
                'note.max'      => 'Alasan pencabutan maksimal 500 karakter.',
            ]
        );

        return (new AttendanceCorrectionServices())->revokeSpLetter($letterId, $request->input('note'));
    }

    /**
     * Remove the specified resource from storage (soft delete).
     */
    public function destroy(string $id)
    {
        return $this->serviceManual->destroy($id);
    }

}
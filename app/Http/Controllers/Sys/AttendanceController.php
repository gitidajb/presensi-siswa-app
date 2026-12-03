<?php

namespace App\Http\Controllers\Sys;

use App\DataTables\Std\SiswaSummaryDataTable;
use App\DataTables\SiswaSummaryDetailDataTable;
use App\DataTables\Std\AttendanceDataTable;
use App\Http\Requests\AbsensiRequest;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use App\Http\Controllers\Controller;
use App\Services\Core\AttendanceScheduleServices;
use App\Services\Core\AttendanceServices;
use App\Services\Std\ClassesServices;
use App\Services\Std\StudentServices;

class AttendanceController extends Controller
{
    protected $serviceAbsensi;
    protected $serviceSiswa;
    protected $serviceKelas;
    protected $serviceJadwal;
    protected $viewDir = 'pages.core.attendance.';
    protected $route = 'core.attendance';
    protected $title = 'Absensi';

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
    }
    /**
     * Display a listing of the resource.
     */
    public function index(AttendanceDataTable $dataTable, Request $request)
    {
        $data['kelas']  = $this->serviceKelas->index();
        $data['snapshot'] = lembaga()->snapshot;
        // dd($data['snapshot']);
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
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
            return $dataTable->render('pages.student.summary', $data); 
        } else{
            return $this->detail($id);
        }
    }

    function detail($id) 
    {   
        try {
            $id = Crypt::decrypt($id);
            $siswa = $this->serviceSiswa->edit($id);
            if (!$siswa) return redirect('summary');
            $dataTable = new SiswaSummaryDetailDataTable();
            Carbon::setLocale('id');
            $data['siswa'] = $siswa;
            $data['thisMounth'] = Carbon::parse(date('Y-m-01'))->translatedFormat('01 F Y') . ' - ' . Carbon::now()->translatedFormat('d F Y');
            return $dataTable->render('pages.student.summary-detail', $data); 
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
        // dd($request);
        $data['absen'] = $this->serviceAbsensi->getLimit();
        // return $data;
        $data['jadwal'] = $this->serviceJadwal->json();
        // dd($data);
        $data['siswa'] = str_replace("'", "`",$this->serviceSiswa->json());
        // dd($data);
        // return var_dump($data['siswa']);
        // return $data['siswa'];
        return view($this->viewDir.'.scan', $data);
    }

    function storeScan(Request $request) 
    {
        $data['snapshot'] = $request->snapshot; 
        $data['rfid']     = $request->rfid;
        $data['scan']     = 'scan';
        return $this->serviceAbsensi->storeScan($request);    
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AbsensiRequest $request)
    {
        return $this->serviceAbsensi->store($request);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return $this->serviceAbsensi->edit($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AbsensiRequest $request, string $id)
    {
        return $this->serviceAbsensi->update($request ,$id);
    }

}

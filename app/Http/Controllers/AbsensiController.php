<?php

namespace App\Http\Controllers;

use App\DataTables\AbsensiDataTable;
use App\DataTables\ScanDataTable;
use App\DataTables\Std\SiswaSummaryDataTable;
use App\DataTables\SiswaSummaryDetailDataTable;
use App\Http\Requests\AbsensiRequest;
use App\Http\Requests\SiswaRequest;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Siswa;
use App\Services\AbsensiServices;
use App\Services\JadwalServices;
use App\Services\KelasServices;
use App\Services\SiswaServices;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AbsensiController extends Controller
{
    protected $serviceAbsensi;
    protected $serviceSiswa;
    protected $serviceKelas;
    protected $serviceJadwal;

     /**
     * Create a new controller instance.
     *
     * @return void
     */

    public function __construct()
    {
        $this->serviceAbsensi = new AbsensiServices();
        $this->serviceSiswa = new SiswaServices();
        $this->serviceKelas = new KelasServices();
        $this->serviceJadwal = new JadwalServices();
    }
    /**
     * Display a listing of the resource.
     */
    public function index(AbsensiDataTable $dataTable, Request $request)
    {
        $data['kelas']  = $this->serviceKelas->index();
        $data['snapshot'] = lembaga()->snapshot;
        // dd($data['snapshot']);
        return $dataTable->render('pages.absensi.index', $data);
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
        $data['absen'] = $this->serviceAbsensi->getLimit();
        // return $data;
        $data['jadwal'] = $this->serviceJadwal->json();
        $data['siswa'] = str_replace("'", "`",$this->serviceSiswa->json());
        // return var_dump($data['siswa']);
        // return $data['siswa'];
        return view('pages.absensi.scan', $data);
    }

    function storeScan(Request $request) 
    {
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

<?php

namespace App\Http\Controllers\Core;

use App\DataTables\Core\AttendanceScheduleDataTable;
use App\Http\Requests\Core\AttendanceScheduleRequest;
use App\Services\Core\AttendanceScheduleServices;
use App\Services\Core\AttendanceServices;
use App\Services\Core\ScanDashboardServices;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;

/**
 * Jadwal absensi: hanya lihat & edit (7 hari sudah tersedia, tidak ada tambah/hapus).
 */
class AttendanceController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.core.attendance_schedules.';
    protected $route = 'core.attendance-schedules';
    protected $title = 'Jadwal Absensi';

    public function __construct()
    {
        $this->service = new AttendanceScheduleServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(AttendanceScheduleDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return $this->service->edit($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttendanceScheduleRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Halaman dashboard scan. Data awal dirender dari server, selanjutnya
     * diperbarui lewat AJAX (storeScan + dashboard).
     */
    public function scan(Request $request)
    {
        return view('pages.core.attendance.scan', [
            'title' => 'Scan Absensi',
            'route' => $this->route,
            'viewDir' => $this->viewDir,
            'dashboard' => (new ScanDashboardServices())->build(),
        ]);
    }

    /**
     * AJAX: proses satu scan kartu RFID.
     * Respons selalu JSON { status, type, message, data, dashboard? }.
     */
    public function storeScan(Request $request)
    {
        $rfid = trim((string) $request->input('rfid'));

        if ($rfid === '') {
            return response()->json([
                'status'  => false,
                'type'    => 'error_validation',
                'message' => 'Kode kartu kosong.',
                'data'    => ['rfid' => ''],
            ]);
        }

        // Cegah scan ganda dari kartu yang sama (reader kadang mengirim dua kali).
        $lock = null;
        try {
            $lock = Cache::lock('attendance-scan:' . md5($rfid), 5);
            if (!$lock->get()) {
                return response()->json([
                    'status'  => false,
                    'type'    => 'error_busy',
                    'message' => 'Scan terlalu cepat, mohon tunggu sebentar.',
                    'data'    => ['rfid' => $rfid],
                ]);
            }
        } catch (\Throwable $e) {
            // Driver cache tanpa dukungan lock: lanjut tanpa lock.
            $lock = null;
        }

        try {
            $result = (new AttendanceServices())->storeScan([
                'rfid'     => $rfid,
                'snapshot' => $request->input('snapshot'),
                'scan'     => 'rfid',
            ]);

            if (!empty($result['status'])) {
                $result['dashboard'] = (new ScanDashboardServices())->build();
            }

            return response()->json($result);
        } finally {
            if ($lock) {
                $lock->release();
            }
        }
    }

    /** AJAX: data dashboard terbaru (dipanggil berkala oleh halaman scan). */
    public function dashboard()
    {
        return response()->json([
            'status'    => true,
            'dashboard' => (new ScanDashboardServices())->build(),
        ]);
    }

    /** AJAX: aktif/nonaktifkan snapshot kamera untuk lembaga. */
    public function snapshot(Request $request)
    {
        (new AttendanceServices())->snapshot($request);

        return response()->json(['status' => true]);
    }
}
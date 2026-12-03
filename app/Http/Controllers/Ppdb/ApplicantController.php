<?php

namespace App\Http\Controllers\Ppdb;

use App\DataTables\Ppdb\ApplicantDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\ApplicantRegistrationRequest;
use App\Models\Ppdb\Applicant;
use App\Services\Ppdb\ApplicantServices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ApplicantController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.ppdb.applicant.';
    protected $route = 'ppdb.applicant';
    protected $title = 'Data Pendaftar';

    public function __construct()
    {
        $this->service = new ApplicantServices();
    }

    public function index(ApplicantDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }

        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['statuses'] = Applicant::STATUSES;

        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Halaman publik pendaftaran. Juga menangani cek status lewat ?token=...
     */
    public function create(Request $request)
    {
        $data = $this->service->registrationContext();
        // dd($data);
        $data['title'] = 'Pendaftaran Siswa Baru';
        $data['formAction'] = route('ppdb.registration.store');

        // Token hasil pendaftaran yang baru saja dikirim (flash)
        $data['newToken'] = session('registration_token');

        // Cek status pendaftaran
        $data['statusChecked'] = false;
        $data['statusApplicant'] = null;
        $data['statusTokenInput'] = $request->query('token');

        if ($request->filled('token')) {
            $key = 'ppdb-status:' . $request->ip();

            if (RateLimiter::tooManyAttempts($key, 20)) {
                $data['statusThrottled'] = true;
            } else {
                RateLimiter::hit($key, 60);
                $data['statusChecked'] = true;
                $data['statusApplicant'] = $this->service->findByToken((string) $request->query('token'));
            }
        }

        return view('pages.portal.fronts.pendaftaran', $data);
    }

    /**
     * Simpan pendaftaran dari halaman publik (AJAX/jQuery, dengan fallback submit biasa).
     */
    public function store(ApplicantRegistrationRequest $request)
    {
        try {
            $applicant = $this->service->register($request);
        } catch (\DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'errors' => []], 422);
            }

            return back()->withInput()->with('registration_error', $e->getMessage());
        } catch (\Throwable $th) {
            report($th);

            $message = 'Terjadi kesalahan saat menyimpan pendaftaran. Silakan coba lagi beberapa saat lagi.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => []], 500);
            }

            return back()->withInput()->with('registration_error', $message);
        }

        if ($request->expectsJson()) {
            // Token di-flash agar tampil setelah halaman dimuat ulang
            session()->flash('registration_token', $applicant->token);

            return response()->json([
                'message' => 'Pendaftaran berhasil dikirim.',
                'redirect' => route('ppdb.registration.create'),
            ]);
        }

        return redirect()
            ->to(route('ppdb.registration.create') . '#formulir')
            ->with('registration_token', $applicant->token);
    }

    /**
     * Data detail pendaftar (JSON) untuk modal detail.
     */
    public function detail(string $id)
    {
        return response()->json($this->service->detail($id));
    }

    /**
     * Tampilkan / unduh berkas persyaratan milik pendaftar (disk privat).
     */
    public function document(Request $request, string $id, string $documentId)
    {
        return $this->service->streamDocument($id, $documentId, $request->boolean('download'));
    }

    /**
     * Terima pendaftaran -> status "verified".
     */
    public function accept(Request $request, string $id)
    {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->service->updateStatus($id, 'verified', $request->input('admin_notes'));
    }

    /**
     * Tolak pendaftaran -> status "rejected" (alasan wajib diisi).
     */
    public function reject(Request $request, string $id)
    {
        $request->validate([
            'admin_notes' => ['required', 'string', 'max:1000'],
        ], [
            'admin_notes.required' => 'Alasan penolakan wajib diisi.',
        ]);

        return $this->service->updateStatus($id, 'rejected', $request->input('admin_notes'));
    }
}
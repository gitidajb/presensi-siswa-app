<?php

namespace App\Http\Controllers\Std;

use App\Http\Controllers\Controller;
use App\Services\Std\ClassesServices;
use App\Services\Std\StudentCardServices;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class StudentCardController extends Controller
{
    protected $service;
    protected $serviceKelas;
    protected $viewDir = 'pages.std.student-card.';
    protected $route = 'std.student.card';
    protected $title = 'Cetak Kartu Siswa';

    public function __construct(StudentCardServices $service, ClassesServices $serviceKelas)
    {
        $this->service      = $service;
        $this->serviceKelas = $serviceKelas;
    }

    public function index()
    {
        $data['kelas']      = $this->serviceKelas->index();
        $data['templates']  = $this->service->templates();
        $data['paperTypes'] = $this->service->paperTypes();
        $data['fileTypes']  = $this->service->fileTypes();
        $data['maxStudents'] = StudentCardServices::MAX_STUDENTS;
        $data['title']      = $this->title;
        $data['route']      = $this->route;
        $data['viewDir']    = $this->viewDir;

        return view($this->viewDir . 'index', $data);
    }

    public function students(Request $request)
    {
        return $this->service->studentsByClass($request->class_id);
    }

    /**
     * Preview kartu 1 siswa (modal detail siswa): JSON {status, data:{front, back, templates, ...}}
     */
    public function preview(Request $request, $id)
    {
        try {
            return response()->json([
                'status' => true,
                'data'   => $this->service->previewCard($id, $request->query('template_id')),
            ]);
        } catch (DomainException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Student card preview failed: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'status'  => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal menampilkan kartu siswa.',
            ], 500);
        }
    }

    /**
     * Data kartu (HTML + CSS) untuk dirender menjadi PNG/JPG di browser:
     * JSON {status, data:{template_id, flat, css, cards:[{folder, side, html}]}}
     */
    public function render(Request $request)
    {
        $request->validate([
            'student_ids'   => 'required|array|min:1|max:' . StudentCardServices::MAX_STUDENTS,
            'student_ids.*' => 'distinct',
            'template_id'   => 'required|exists:core_card_templates,id',
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa.',
            'student_ids.min'      => 'Pilih minimal satu siswa.',
            'student_ids.max'      => 'Maksimal ' . StudentCardServices::MAX_STUDENTS . ' siswa per cetak.',
            'template_id.required' => 'Pilih jenis kartu terlebih dahulu.',
        ]);

        try {
            return response()
                ->json(['status' => true, 'data' => $this->service->browserCards($request)])
                ->header('Cache-Control', 'no-store, max-age=0');
        } catch (DomainException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Student card render data failed: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'status'  => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal menyiapkan data kartu siswa.',
            ], 500);
        }
    }

    /**
     * Dipanggil via fetch/AJAX.
     *  sukses  => file (zip/pdf) langsung diunduh, lalu dihapus dari server
     *  gagal   => JSON {status:false, message}
     * (Versi lama: `if ($result)` selalu true, sehingga error tetap di-redirect
     *  ke URL yang tidak ada.)
     */
    public function print(Request $request)
    {
        $request->validate([
            'student_ids'   => 'required|array|min:1|max:' . StudentCardServices::MAX_STUDENTS,
            'student_ids.*' => 'distinct',
            'template_id'   => 'required|exists:core_card_templates,id',
            'file_type'     => 'required|string|in:pdf,image,jpg',
            'paper_type'    => ['nullable', 'required_if:file_type,pdf', 'string', Rule::in(array_keys($this->service->paperTypes()))],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa.',
            'student_ids.min'      => 'Pilih minimal satu siswa.',
            'student_ids.max'      => 'Maksimal ' . StudentCardServices::MAX_STUDENTS . ' siswa per cetak.',
            'template_id.required' => 'Pilih jenis kartu terlebih dahulu.',
            'file_type.required'   => 'Pilih jenis file terlebih dahulu.',
            'paper_type.required_if' => 'Pilih jenis kertas untuk file PDF.',
        ]);

        try {
            $data = $this->service->print($request)['data'];

            // File dikirim langsung ke browser lalu DIHAPUS dari server (tidak ada cache/arsip)
            return response()
                ->download($data['full_path'], $data['file'], [
                    'Content-Type'  => $data['mime'],
                    'Cache-Control' => 'no-store, max-age=0',
                ])
                ->deleteFileAfterSend(true);
        } catch (DomainException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Student card print failed: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'status'  => false,
                'message' => config('app.debug')
                    ? $e->getMessage()
                    : 'Terjadi kesalahan saat mencetak kartu siswa. Silakan coba lagi atau hubungi admin.',
            ], 500);
        }
    }
}
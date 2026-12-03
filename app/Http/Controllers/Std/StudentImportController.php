<?php

namespace App\Http\Controllers\Std;

use App\Http\Controllers\Controller;
use App\Models\Ppdb\Jurusan;
use App\Models\Std\StdClass;
use App\Services\Std\StudentImportServices;
use Illuminate\Http\Request;

/**
 * Halaman Import Excel siswa: unduh template -> unggah -> preview/edit sel -> import.
 */
class StudentImportController extends Controller
{
    protected StudentImportServices $service;
    protected string $viewDir = 'pages.std.student.';

    public function __construct()
    {
        $this->service = new StudentImportServices();
    }

    public function index()
    {
        $data['title']    = 'Import Excel Siswa';
        $data['columns']  = StudentImportServices::COLUMNS;
        $data['classes']  = StdClass::orderBy('sort_order')->orderBy('name')->get(['code', 'name']);
        $data['jurusans'] = Jurusan::where('is_active', true)->orderBy('name')->get(['code', 'name']);
        $data['hasTemplate'] = file_exists(public_path(StudentImportServices::TEMPLATE_PATH));

        return view($this->viewDir . 'import', $data);
    }

    public function template()
    {
        $path = public_path(StudentImportServices::TEMPLATE_PATH);
        abort_unless(file_exists($path), 404, 'File template belum tersedia.');

        return response()->download($path, 'template-excel-import-siswa.xlsx');
    }

    /** Baca file Excel dan kembalikan seluruh baris beserta hasil validasinya. */
    public function preview(Request $request)
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120']],
            [
                'file.required' => 'Pilih file Excel terlebih dahulu.',
                'file.mimes'    => 'File harus berformat .xlsx atau .xls.',
                'file.max'      => 'Ukuran file maksimal 5 MB.',
                'file.uploaded' => 'File gagal diunggah. Ukuran file mungkin melebihi batas server.',
            ]
        );

        try {
            $rows = $this->service->parse($request->file('file'));

            return response()->json([
                'status'  => true,
                'message' => 'File terbaca.',
                'data'    => ['rows' => $this->service->validateRows($rows)],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => false, 'message' => 'File tidak dapat dibaca: ' . $e->getMessage()], 422);
        }
    }

    /** Validasi ulang baris yang sudah diedit di halaman preview. */
    public function validateRows(Request $request)
    {
        $rows = $this->rowsFrom($request);

        return response()->json([
            'status'  => true,
            'message' => 'Validasi selesai.',
            'data'    => ['rows' => $this->service->validateRows($rows)],
        ]);
    }

    /** Import baris yang valid; baris gagal dikembalikan beserta keterangannya. */
    public function commit(Request $request)
    {
        $rows = $this->rowsFrom($request);

        try {
            $result = $this->service->commit($rows);

            return response()->json([
                'status'  => true,
                'message' => $result['imported'] . ' siswa berhasil diimport' . ($result['failed'] ? ', ' . $result['failed'] . ' baris gagal.' : '.'),
                'data'    => $result,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => false, 'message' => 'Import gagal: ' . $e->getMessage()], 500);
        }
    }

    protected function rowsFrom(Request $request): array
    {
        $request->validate(['rows' => ['required', 'array', 'min:1', 'max:' . StudentImportServices::MAX_ROWS]], [
            'rows.required' => 'Tidak ada data untuk diproses.',
            'rows.max'      => 'Jumlah baris melebihi batas ' . StudentImportServices::MAX_ROWS . '.',
        ]);

        return $request->input('rows');
    }
}

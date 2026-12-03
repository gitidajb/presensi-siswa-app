<?php

namespace App\Http\Controllers\Edu;

use App\DataTables\Edu\StudentSpLetterDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Edu\StudentSpLetterRequest;
use App\Services\Edu\StudentSpLetterServices;
use App\Models\Edu\SpRule;
use App\Models\Edu\StudentSpLetter;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Support\SnapshotQuery;
use Illuminate\Http\Request;

class StudentSpLetterController extends Controller
{
    protected $service;
    protected $viewDir = 'pages.edu.student-sp-letter.';
    protected $route = 'edu.student-sp-letter';
    protected $title = 'Surat Peringatan';

    public function __construct()
    {
        $this->service = new StudentSpLetterServices();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(StudentSpLetterDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->service->index();
        }
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        $data['students'] = Student::orderBy('name')->get();
        $data['spRules'] = SpRule::where('is_active', true)->orderBy('sp_level')->orderBy('name')->get();
        $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
        $data['semesters'] = Semester::orderByDesc('id')->get();
        // Opsi kelas = kelas yang tercatat di snapshot surat
        $data['classes'] = SnapshotQuery::options(StudentSpLetter::query(), 'edu_student_sp_letters.snapshot', 'student.class');
        return $dataTable->render($this->viewDir . 'index', $data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function letter(string $id)
    {
        $minute = StudentSpLetter::with(['student', 'spRule'])->findOrFail($id);

        // Cetak surat hanya untuk surat berstatus published (Diterbitkan).
        abort_unless($minute->status === 'published', 403, 'Surat hanya dapat dicetak bila berstatus Diterbitkan.');

        // SKET (Surat Perjanjian) memakai template sendiri; kop sama dengan SP.
        $view = $this->service->levelOf($minute) === StudentSpLetterServices::LEVEL_SKET ? 'letter-sket' : 'letter';

        return view($this->viewDir . $view, ['m' => $minute]);
    }

    /**
     * Cetak SPEM (Surat Pemanggilan Wali). Hanya untuk SP II & SKET yang berstatus Diterbitkan;
     * kop sama dengan surat SP. Surat lama tanpa nomor SPEM dibuatkan nomornya saat pertama dibuka.
     */
    public function summons(string $id)
    {
        $letter = $this->service->ensureSummons($id);

        return view($this->viewDir . 'letter-spem', ['m' => $letter]);
    }

    /**
     * Detail surat peringatan (JSON) untuk modal detail.
     */
    public function show(string $id)
    {
        return $this->service->show($id);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StudentSpLetterRequest $request)
    {
        return $this->service->store($request);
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
    public function update(StudentSpLetterRequest $request, string $id)
    {
        return $this->service->update($request, $id);
    }

    /**
     * Terbitkan surat (draf -> published) dan buat nomor surat otomatis.
     * SP II & SKET: wajib menyertakan spem_date (hari & tanggal pemanggilan wali) untuk snapshot.spem.
     */
    public function publish(Request $request, string $id)
    {
        // spem_date (Y-m-d) hanya dipakai SP II & SKET; divalidasi di service karena level baru diketahui di sana.
        return $this->service->publish($id, $request->only('spem_date'));
    }

    /**
     * Batalkan draf (draft -> revoked); alasan wajib. Surat yang bukan draf tidak dapat diubah.
     */
    public function revoke(Request $request, string $id)
    {
        $request->validate(
            ['note' => ['required', 'string', 'min:3', 'max:500']],
            [
                'note.required' => 'Alasan pembatalan wajib diisi.',
                'note.min'      => 'Alasan pembatalan minimal 3 karakter.',
                'note.max'      => 'Alasan pembatalan maksimal 500 karakter.',
            ]
        );

        return $this->service->revokeDraft($id, $request->input('note'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->service->destroy($id);
    }
}
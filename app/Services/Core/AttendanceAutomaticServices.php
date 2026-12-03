<?php

namespace App\Services\Core;

use App\Helpers\ResponderHelper;
use App\Models\Core\AttendanceAutomatic;
use App\Models\Core\AttendanceAutomaticPerson;
use App\Models\Std\Student;
use Illuminate\Support\Facades\DB;

class AttendanceAutomaticServices
{
    use ResponderHelper;

    protected $model;

    public function __construct()
    {
        $this->model = new AttendanceAutomatic();
    }

    function index()
    {
        return $this->model->withCount('studentPersons')->get();
    }

    function store($request)
    {
        try {
            DB::beginTransaction();

            $payload = $this->model->rawPayloadInsert($request);
            $insert  = $this->model->create($payload);
            $this->syncStudents($insert, $request->input('student_ids', []));

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Detail read-only untuk modal: header + daftar peserta (siswa) beserta kelas terakhir.
     */
    function show($id)
    {
        $find = $this->model->with(['createdBy:id,username', 'updatedBy:id,username'])->findOrFail($id);

        $studentIds = $find->studentPersons()->pluck('referenceable_id')->all();

        $students = Student::with('classRoomLatest.class:id,name')
            ->whereIn('id', $studentIds)
            ->orderBy('name')
            ->get()
            ->map(fn ($s) => [
                'id'         => $s->id,
                'name'       => $s->name,
                'nisn'       => $s->nisn,
                'nipd'       => $s->nipd,
                'gender'     => $s->gender,
                'status'     => $s->status,
                'class_name' => $s->classRoomLatest?->class?->name,
                'avatar_url' => $s->avatar_url,
            ])
            ->values();

        return response()->json([
            'id'          => $find->id,
            'name'        => $find->name,
            'description' => $find->description,
            'is_active'   => (bool) $find->is_active,
            'status'      => $find->status ?: 'Hadir',
            'start_date'  => $find->start_date?->format('Y-m-d'),
            'end_date'    => $find->end_date?->format('Y-m-d'),
            'period'      => $this->periodLabel($find),
            // Kosong = semua hari (grup lama)
            'active_days' => empty($find->active_days) ? AttendanceAutomatic::DAYS : array_values($find->active_days),
            'created_at'  => $find->created_at?->translatedFormat('d F Y, H:i'),
            'updated_at'  => $find->updated_at?->translatedFormat('d F Y, H:i'),
            'created_by'  => $find->createdBy?->username,
            'updated_by'  => $find->updatedBy?->username,
            'total'       => $students->count(),
            'total_active' => $students->where('status', 'Aktif')->count(),
            'students'    => $students,
        ]);
    }

    /** Label periode: kosong = tanpa batas tanggal. */
    protected function periodLabel($find): string
    {
        $start = $find->start_date?->translatedFormat('d F Y');
        $end   = $find->end_date?->translatedFormat('d F Y');

        if (!$start && !$end) {
            return 'Tanpa batas tanggal';
        }
        if ($start && $end) {
            return $start === $end ? $start : $start . ' s/d ' . $end;
        }

        return $start ? 'Mulai ' . $start : 'Sampai ' . $end;
    }

    /** Tambah siswa ke daftar peserta (dari halaman detail). */
    function addStudents($request, $id)
    {
        try {
            DB::beginTransaction();

            $find     = $this->model->findOrFail($id);
            $ids      = collect($request->input('student_ids', []))->map(fn ($v) => (int) $v)->unique()->values();
            $existing = $find->studentPersons()->pluck('referenceable_id')->map(fn ($v) => (int) $v);
            $newIds   = $ids->diff($existing);

            foreach ($newIds as $studentId) {
                $find->persons()->create([
                    'referenceable_type' => Student::class,
                    'referenceable_id'   => $studentId,
                ]);
            }

            DB::commit();
            return $this->responseSuccess(200, $newIds->count() . ' siswa ditambahkan.', ['added' => $newIds->count()]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 400);
        }
    }

    /** Hapus satu siswa dari daftar peserta (dari halaman detail). */
    function removeStudent($id, $studentId)
    {
        try {
            $find = $this->model->findOrFail($id);
            $find->studentPersons()->where('referenceable_id', $studentId)->delete();

            return $this->responseSuccess(200, 'Siswa dihapus dari daftar.', null);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 400);
        }
    }

    function edit($id)
    {
        $find = $this->model->findOrFail($id);

        $studentIds = $find->studentPersons()->pluck('referenceable_id')->all();
        $students   = Student::with('classRoomLatest.class:id,name')
            ->whereIn('id', $studentIds)
            ->orderBy('name')
            ->get(['id', 'name', 'nisn', 'nipd', 'gender'])
            ->map(fn ($s) => ['text' => $this->studentLabel($s)] + $this->studentRow($s))
            ->values();

        $find->setAttribute('students', $students);

        return $find;
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $find    = $this->model->findOrFail($id);
            $payload = $this->model->rawPayloadUpdate($request, $find);

            $find->update($payload);
            $this->syncStudents($find, $request->input('student_ids', []));

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        try {
            DB::beginTransaction();

            $find = $this->model->findOrFail($id);
            $find->persons()->delete();
            $find->delete();

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 400);
        }
    }

    /**
     * Pencarian siswa (ajax). Hanya siswa aktif pada lembaga berjalan.
     * Parameter: q (nama / NISN / NIPD), class_id (kelas terakhir siswa), exclude_automatic (id header),
     * format=table -> daftar lengkap untuk tabel checklist (lihat listStudents), selain itu format select2.
     */
    function searchStudents($request)
    {
        if ($request->input('format') === 'table') {
            return $this->listStudents($request);
        }

        $classId = (int) $request->input('class_id');

        // Per kelas bisa lebih dari 30 siswa, jadi batasnya dilonggarkan saat kelas dipilih
        $results = $this->activeStudentQuery($request)
            ->with('classRoomLatest.class:id,name')
            ->orderBy('name')
            ->limit($classId > 0 ? 100 : 30)
            ->get(['id', 'name', 'nisn'])
            ->map(fn ($s) => ['id' => $s->id, 'text' => $this->studentLabel($s)])
            ->values();

        return response()->json(['results' => $results]);
    }

    /**
     * Daftar siswa untuk tabel checklist pada form tambah / edit.
     * Kelas dipilih -> semua siswa aktif kelas itu (maks. 500); tanpa kelas -> hasil pencarian (maks. 100).
     */
    function listStudents($request)
    {
        $classId = (int) $request->input('class_id');

        $rows = $this->activeStudentQuery($request)
            ->with('classRoomLatest.class:id,name')
            ->orderBy('name')
            ->limit($classId > 0 ? 500 : 100)
            ->get(['id', 'name', 'nisn', 'nipd', 'gender'])
            ->map(fn ($s) => $this->studentRow($s))
            ->values();

        return response()->json(['results' => $rows, 'total' => $rows->count()]);
    }

    /** Query dasar siswa aktif lembaga berjalan + filter kelas / kata kunci / pengecualian peserta. */
    protected function activeStudentQuery($request)
    {
        $keyword = trim((string) $request->input('q', ''));

        $query = Student::query()->where('status', 'Aktif');

        if (session()->has('lembaga') && session('lembaga')['id']) {
            $query->where('school_institution_id', session('lembaga')['id']);
        }

        // Filter kelas: kelas terakhir siswa (riwayat std_student_classrooms terbaru)
        $classId = (int) $request->input('class_id');
        if ($classId > 0) {
            $query->whereHas('classRoomLatest', fn ($c) => $c->where('class_id', $classId));
        }

        // Sembunyikan siswa yang sudah menjadi peserta pada header tertentu
        if ($request->filled('exclude_automatic')) {
            $query->whereNotIn('id', AttendanceAutomaticPerson::where('group_id', $request->input('exclude_automatic'))
                ->where('referenceable_type', Student::class)
                ->select('referenceable_id'));
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'ilike', '%' . $keyword . '%')
                  ->orWhere('nisn', 'ilike', '%' . $keyword . '%')
                  ->orWhere('nipd', 'ilike', '%' . $keyword . '%');
            });
        }

        return $query;
    }

    /** Satu baris siswa untuk tabel checklist. */
    protected function studentRow($student): array
    {
        return [
            'id'         => $student->id,
            'name'       => $student->name,
            'nisn'       => $student->nisn,
            'nipd'       => $student->nipd,
            'gender'     => $student->gender,
            'class_name' => $student->classRoomLatest?->class?->name,
        ];
    }

    /**
     * Samakan daftar siswa (tipe Student) pada header. Tipe lain (mis. Teacher) tidak disentuh.
     */
    protected function syncStudents(AttendanceAutomatic $header, array $studentIds): void
    {
        $studentIds = collect($studentIds)->map(fn ($v) => (int) $v)->unique()->values();

        $header->studentPersons()
            ->whereNotIn('referenceable_id', $studentIds)
            ->delete();

        $existing = $header->studentPersons()->pluck('referenceable_id')->map(fn ($v) => (int) $v);

        foreach ($studentIds->diff($existing) as $studentId) {
            $header->persons()->create([
                'referenceable_type' => Student::class,
                'referenceable_id'   => $studentId,
            ]);
        }
    }

    protected function studentLabel($student): string
    {
        return ($student->nisn ? $student->nisn : '') . ' ● ' . ( $student?->classRoomLatest?->class?->name ) . ' ● ' . $student->name;
    }
}
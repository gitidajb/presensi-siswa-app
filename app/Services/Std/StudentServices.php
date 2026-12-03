<?php

namespace App\Services\Std;

use App\Helpers\ResponderHelper;
use App\Http\Resources\AbsensiResource;
use App\Models\Core\Attendance;
use App\Models\Core\Person;
use App\Models\Edu\StudentAchievement;
use App\Models\Edu\StudentPoint;
use App\Models\Edu\StudentPointTransaction;
use App\Models\Edu\StudentViolation;
use App\Models\Core\Role;
use App\Models\Std\StdClass;
use App\Models\Std\StudentBoarding;
use App\Models\Sys\Boarding;
use App\Models\Std\Student;
use App\Models\Std\StudentClassroom;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use App\Services\Core\ImageUploadService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SebastianBergmann\Diff\Chunk;

class StudentServices
{
    use ResponderHelper;

    protected $modelSiswa;
    protected $modelPerson;
    protected $modelKelas;
    protected $modelCoreRole;
    protected ImageUploadService $photos;

    /** Folder foto siswa di disk media */
    protected const AVATAR_DIR = 'students/avatar';

    /** Folder dokumen siswa di disk media (ditambah /{student_id}) */
    protected const DOCUMENT_DIR = 'students/documents';

    /** File yang diunggah selama request ini; dihapus bila transaksi dibatalkan */
    protected array $newFiles = [];

    /** File lama yang tergantikan / dihapus; baru dihapus setelah transaksi berhasil */
    protected array $oldFiles = [];


    /** Maksimal baris history point yang dikirim ke modal detail */
    protected const POINT_HISTORY_PER_PAGE = 10;   // default baris per halaman History Point
    protected const POINT_HISTORY_MAX_PER_PAGE = 100;

    public function __construct()
    {
        $this->photos = new ImageUploadService();
        $this->modelSiswa = new Student();
        $this->modelKelas = new StdClass();
        $this->modelCoreRole = new Role();
        $this->modelPerson = new Person();
    }

    function index()
    {
        $data = $this->modelSiswa->orderBy('id', 'asc');
        if (request()->column && request()->value) {
            $data->where(request()->column, request()->value);
        }
        return $data->get();
    }

    function json()
    {
        // Eager load relationships and limit attendances to today's date
        $data = $this->modelSiswa->where('status', 'Aktif')
            ->with(['attendances' => function ($q) {
                $q->whereDate('date', date('Y-m-d'));
            }, 'code', 'class'])
            ->orderBy('id', 'asc');

        // if (auth()->user()->role->name != 'Administrator' && auth()->user()->role->name != 'ajb') {
        // $data->where('lembaga_sekolah_id', session('lembaga')['id']);
        // }

        $data = $data->get();
        $result = [];
        foreach ($data as $key => $value) {
            // attendance may be a collection (because of with); take first if exists
            $attendance = null;
            if ($value->relationLoaded('attendances') && $value->attendances->count() > 0) {
                $attendance = $value->attendances->first();
            }

            $absensi = null;
            if ($attendance) {
                $absensi = [
                    'status_kehadiran' => $attendance->status ?? null,
                    'terlambat'        => $attendance->late_duration ?? null,
                    'jam_masuk'        => $attendance->check_in ? Carbon::parse($attendance->check_in)->format('H:i:s') : null,
                    'jam_keluar'       => $attendance->check_out ? Carbon::parse($attendance->check_out)->format('H:i:s') : null,
                ];
            }

            // determine key: prefer student code if available, otherwise fallback to id-based key
            $studentKey = null;
            if ($value->relationLoaded('code') && $value->code && isset($value->code->code)) {
                $studentKey = $value->code->code;
            } else {
                // fallback - use predictable id key to avoid collisions
                $studentKey = 's_' . $value->id;
            }

            $result[$studentKey] = [
                'id'           => $value->id,
                'nama_lengkap' => $value->full_name ?? ($value->fullName ?? null),
                'kode_siswa'   => $value->code->code ?? null,
                'kelas'        => $value->class->name ?? null,
                'absensi'      => $absensi,
                'avatar'       => $value->avatar ? $this->photos->url($value->avatar) : null,
            ];
        }

        return json_encode($result);
    }

    /** Kolom std_students yang boleh diisi dari form */
    protected array $studentFields = [
        'class_id',
        'major_id',
        'name',
        'gender',
        'nisn',
        'nik',
        'nipd',
        'registration_number',
        'birth_place',
        'birth_date',
        'religion',
        'phone',
        'mobile',
        'email',
        'skhun_number',
        'exam_participant_number',
        'diploma_number',
        'special_needs',
        'birth_certificate_number',
        'family_card_number',
        'birth_order',
        'siblings_description',
        'siblings_count',
        'latitude',
        'longitude',
        'status',
        'notes',
    ];

    /** status => kolom timestamp std_students */
    protected array $statusDateColumns = [
        'Aktif'     => 'actived_at',
        'Non Aktif' => 'inactived_at',
        'Mutasi'    => 'mutated_at',
        'Lulus'     => 'graduated_at',
    ];

    /** Relasi yang dimuat untuk form edit & detail (harus ada di model Student) */
    protected array $detailRelations = [
        'class.homeroomTeacher',
        'jurusan',
        'addresses',
        'parents',
        'educations',
        'enrollments.academicYear',
        'measurements',
        'transportations',
        'assistances',
        'bankAccounts',
        'documents',
        'registrations',
        'boardings.boarding',
    ];

    function store($request)
    {
        $newAvatar = null;
        $this->newFiles = $this->oldFiles = [];

        try {
            DB::beginTransaction();

            $payload = $this->studentPayload($request);
            $payload['school_institution_id'] = lembaga()->id;
            $payload['created_by'] = auth()->id();
            $payload['avatar'] = ImageUploadService::DEFAULT_AVATAR;
            if ($request->hasFile('avatar')) {
                $newAvatar = $this->photos->upload($request->file('avatar'), self::AVATAR_DIR, 'avatar');
                $payload['avatar'] = $newAvatar;
            }

            $student = $this->modelSiswa->create($payload);
            $this->syncRelations($student, $request);
            $this->createDefaultPersonCode($student->id, $payload['school_institution_id']);

            DB::commit();
            $this->flushObsoleteFiles();
            return $this->responseSuccess(200, 'Success.', $student);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->photos->delete($newAvatar);   // jangan tinggalkan file yatim bila simpan gagal
            $this->discardNewFiles();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /**
     * Buat data core_persons untuk siswa baru dengan kode default yang unik
     * (kode kartu/RFID bisa diganti kemudian lewat updateCode()).
     * Format: STD + id siswa 8 digit, mis. STD00000123.
     * Kolom core_persons.code unique (termasuk data terhapus), jadi bila bentrok
     * dengan kode yang sudah dipakai ditambahkan akhiran acak sampai unik.
     */
    public function createDefaultPersonCode(int $studentId, int $institutionId): Person
    {
        $base = 'STD' . str_pad((string) $studentId, 8, '0', STR_PAD_LEFT);
        $code = $base;

        for ($i = 0; Person::withTrashed()->where('code', $code)->exists(); $i++) {
            $code = $i < 10
                ? $base . '-' . Str::upper(Str::random(4))
                : 'STD-' . Str::upper(Str::random(12));
        }

        return Person::create([
            'school_institution_id' => $institutionId ?? lembaga()->id,
            'code'                  => $code,
            'referenceable_id'      => $studentId,
            'referenceable_type'    => Student::class,
            'status'                => 'active',
        ]);
    }

    /**
     * Detail siswa (form edit & modal detail).
     *
     * $filters (dikirim dropdown di header modal detail): academic_year_id, semester_id, class_id (array id), custom.
     *  - tanpa 'custom'  => default: tahun akademik aktif, semester aktif & kelas terakhir siswa saat ini
     *  - 'custom' = 1    => memakai pilihan user apa adanya (kosong = semua)
     * Total poin, catatan pelanggaran, catatan prestasi, surat peringatan (hanya periode) dan history point
     * hanya memuat data sesuai filter tersebut.
     */
    function edit($id, array $filters = [])
    {
        $latestClassroom = StudentClassroom::with('class:id,name')->where('student_id', $id)->orderByDesc('id')->first();
        $f = $this->detailFilters($filters, $id, $latestClassroom);
        $page    = (int) ($filters['history_page'] ?? 1);
        $perPage = (int) ($filters['history_per_page'] ?? self::POINT_HISTORY_PER_PAGE);

        // pindah halaman History Point: cukup kirim history-nya saja (tanpa memuat ulang seluruh detail siswa)
        if (($filters['only'] ?? null) === 'history') {
            return $this->pointHistory((int) $id, $f, $page, $perPage);
        }

        $student = $this->modelSiswa
            ->with($this->detailRelations)
            ->with(['violations' => fn($q) => $this->constrainDetailPeriod($q, $f)->with(['category', 'counselingMinutesLatest'])])
            // catatan prestasi siswa (terbaru di atas) beserta kategori & tingkatannya
            ->with(['achievements' => fn($q) => $this->constrainDetailPeriod($q, $f)->with('category.achievementSeverity')->orderByDesc('occurred_at')->orderByDesc('id')])
            // rekap poin pelanggaran & prestasi (edu_student_points), relasi yang sama dipakai tabel siswa
            ->with(['latestPoint', 'classRoomLatest.class'])
            // surat peringatan siswa (terbaru di atas); tidak punya kelas, jadi hanya mengikuti periode
            ->with(['spLetters' => fn($q) => $this->constrainDetailPeriod($q, $f)->with('spRule')->orderByDesc('issued_at')->orderByDesc('id')])
            ->find($id);

        if ($student) {
            $student->setAttribute('point_summary', $this->pointSummary($student, $f));
            $student->setAttribute('point_history', $this->pointHistory($student->id, $f, $page, $perPage));
            $student->setAttribute('detail_filter', $this->detailFilterPayload($student->id, $f));
            $student->setAttribute('rombel_lock', $this->rombelLock($student));
        }

        return $student;
    }

    /**
     * Filter detail yang valid: daftar id tahun akademik, semester & kelas (kosong = tidak difilter).
     * Tanpa 'custom' => default tahun akademik aktif, semester aktif & kelas terakhir siswa.
     * 'classroom_id' = id baris std_student_classrooms milik siswa pada kelas terpilih
     * (edu_student_violations / achievements / points / point_transactions menyimpan classroom_id, bukan class_id).
     */
    protected function detailFilters(array $filters, $studentId = null, $latestClassroom = null): array
    {
        $ids = function ($key) use ($filters) {
            $value = $filters[$key] ?? [];
            if (is_string($value)) {
                $value = explode(',', $value);
            }

            return is_array($value)
                ? array_values(array_unique(array_map('intval', array_filter($value, fn($x) => is_scalar($x) && ctype_digit((string) $x) && (int) $x > 0))))
                : [];
        };

        $custom = !empty($filters['custom']);

        if ($custom) {
            $f = [
                'academic_year_id' => $ids('academic_year_id'),
                'semester_id'      => $ids('semester_id'),
                'class_id'         => $ids('class_id'),
            ];
        } else {
            $yearId     = AcademicYear::where('status', 'Active')->orderByDesc('id')->value('id');
            $semesterId = Semester::where('status', 'Active')->orderByDesc('id')->value('id');
            $classId    = $latestClassroom?->class_id;

            $f = [
                'academic_year_id' => $yearId ? [(int) $yearId] : [],
                'semester_id'      => $semesterId ? [(int) $semesterId] : [],
                'class_id'         => $classId ? [(int) $classId] : [],
            ];
        }

        $f['custom']       = $custom;
        $f['classroom_id'] = [];

        if ($f['class_id'] && $studentId) {
            $f['classroom_id'] = StudentClassroom::where('student_id', $studentId)
                ->whereIn('class_id', $f['class_id'])
                ->pluck('id')
                ->map(fn($x) => (int) $x)
                ->all();
        }

        return $f;
    }

    protected function hasDetailFilter(array $f): bool
    {
        return (bool) ($f['academic_year_id'] || $f['semester_id'] || $f['class_id']);
    }

    /** Pilihan & nilai terpilih dropdown filter di header modal detail. */
    protected function detailFilterPayload(int $studentId, array $f): array
    {
        $classes = StudentClassroom::with('class:id,name')
            ->where('student_id', $studentId)
            ->orderByDesc('id')
            ->get()
            ->pluck('class')
            ->filter()
            ->unique('id')
            ->map(fn($c) => ['id' => $c->id, 'name' => $c->name])
            ->values();

        return [
            'is_default' => !$f['custom'],
            'selected'   => [
                'academic_year_id' => $f['academic_year_id'],
                'semester_id'      => $f['semester_id'],
                'class_id'         => $f['class_id'],
            ],
            'options'    => [
                'academic_years' => AcademicYear::orderByDesc('id')->get(['id', 'name'])->map(fn($x) => ['id' => $x->id, 'name' => $x->name])->values(),
                'semesters'      => Semester::orderBy('id')->get(['id', 'name'])->map(fn($x) => ['id' => $x->id, 'name' => $x->name])->values(),
                'classes'        => $classes,
            ],
        ];
    }

    /**
     * Batasi query (model edu_* yang punya academic_year_id & semester_id, dan classroom_id bila ada) sesuai filter.
     */
    protected function constrainDetailPeriod($q, array $f)
    {
        $table = $q->getModel()->getTable();

        if ($f['academic_year_id']) {
            $q->whereIn("{$table}.academic_year_id", $f['academic_year_id']);
        }
        if ($f['semester_id']) {
            $q->whereIn("{$table}.semester_id", $f['semester_id']);
        }
        // surat peringatan tidak punya classroom_id, jadi tidak ikut difilter kelas
        if ($f['class_id'] && in_array('classroom_id', $q->getModel()->getFillable(), true)) {
            $q->whereIn("{$table}.classroom_id", $f['classroom_id'] ?: [0]);
        }

        return $q;
    }

    /**
     * Total poin pelanggaran & prestasi untuk modal detail.
     * Ada filter -> jumlah rekap poin (edu_student_points) yang cocok filter; tanpa filter -> rekap poin terbaru.
     */
    protected function pointSummary($student, array $f): array
    {
        if (!$this->hasDetailFilter($f)) {
            return [
                'violation_points' => (int) ($student->latestPoint->violation_points ?? 0),
                'reward_points'    => (int) ($student->latestPoint->reward_points ?? 0),
                'filtered'         => false,
            ];
        }

        $q = $this->constrainDetailPeriod(StudentPoint::query()->where('student_id', $student->id), $f);

        return [
            'violation_points' => (int) (clone $q)->sum('violation_points'),
            'reward_points'    => (int) (clone $q)->sum('reward_points'),
            'filtered'         => true,
        ];
    }

    /**
     * History point siswa dari edu_student_point_transactions (terbaru di atas), mengikuti filter.
     * summary dihitung dari seluruh transaksi yang cocok filter; items dipaginasi (server-side) per $perPage baris.
     */
    protected function pointHistory(int $studentId, array $f, int $page = 1, int $perPage = self::POINT_HISTORY_PER_PAGE): array
    {
        $perPage = max(5, min($perPage, self::POINT_HISTORY_MAX_PER_PAGE));

        $base = $this->constrainDetailPeriod(StudentPointTransaction::query()->where('student_id', $studentId),$f);

        $sum = (clone $base)->selectRaw(
            'COALESCE(SUM(CASE WHEN points_delta > 0 THEN points_delta ELSE 0 END), 0) AS reward, ' .
                'COALESCE(SUM(CASE WHEN points_delta < 0 THEN -points_delta ELSE 0 END), 0) AS violation, ' .
                'COUNT(*) AS total'
        )->first();

        $total    = (int) $sum->total;
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page     = max(1, min($page, $lastPage));

        $rows = (clone $base)
            ->with(['academicYear', 'semester', 'classroom.class'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        // Sumber transaksi dimuat sekali per jenis
        $ids = fn(string $type) => $rows
            ->where('source_type', $type)
            ->pluck('source_id')
            ->filter()
            ->unique()
            ->values();

        $violations = StudentViolation::with('category')
            ->whereIn('id', $ids(\App\Models\Edu\StudentViolation::class))
            ->get()
            ->keyBy('id');

        $achievements = StudentAchievement::with('category')
            ->whereIn('id', $ids(\App\Models\Edu\StudentAchievement::class))
            ->get()
            ->keyBy('id');

        $attendances = Attendance::withTrashed()
            ->whereIn('id', $ids(\App\Models\Core\Attendance::class))
            ->get(['id', 'date', 'status'])
            ->keyBy('id');

        $items = $rows->map(function ($t) use ($violations, $achievements, $attendances) {
            $label = 'Lainnya';
            $title = class_basename((string) $t->source_type);
            $desc  = null;

            if ($t->source_type === \App\Models\Edu\StudentViolation::class) {
                $v = $violations->get($t->source_id);

                $label = 'Pelanggaran';
                $title = $v?->category?->name ?? 'Pelanggaran';
                $desc  = $v?->description;
            } elseif ($t->source_type === \App\Models\Edu\StudentAchievement::class) {
                $a = $achievements->get($t->source_id);

                $label = 'Prestasi';
                $title = $a?->category?->name ?? 'Prestasi';
                $desc  = $a?->description;
            } elseif ($t->source_type === \App\Models\Core\Attendance::class) {
                $at = $attendances->get($t->source_id);

                $label = 'Absensi';
                // judul & keterangan dibuat otomatis saat transaksi poin absensi dicatat
                $title = $t->title ?: ($at?->title ?: 'Absensi');
                $desc  = $t->description ?: ($at?->description ?: null);
            }

            return [
                'id'            => $t->id,
                'occurred_at'   => $t->occurred_at,
                'points_delta'  => (int) $t->points_delta,
                'source_type'   => $t->source_type,
                'source_label'  => $label,
                'title'         => $title,
                'description'   => $desc,
                'academic_year' => $t->academicYear?->name,
                'semester'      => $t->semester?->name,
                'class'         => $t->classroom?->class?->name,
            ];
        })->values()->all();

        return [
            'summary' => [
                'reward'    => (int) $sum->reward,
                'violation' => (int) $sum->violation,
                'net'       => (int) $sum->reward - (int) $sum->violation,
                'total'     => $total,
                'shown'     => count($items),
            ],
            'pagination' => [
                'page'      => $page,
                'per_page'  => $perPage,
                'last_page' => $lastPage,
                'total'     => $total,
                'from'      => $total ? ($page - 1) * $perPage + 1 : 0,
                'to'        => $total ? ($page - 1) * $perPage + count($items) : 0,
            ],
            'items' => $items,
        ];
    }

    function update($request, $id)
    {
        $newAvatar = null;
        $oldAvatar = null;
        $this->newFiles = $this->oldFiles = [];

        try {
            DB::beginTransaction();

            $student = $this->modelSiswa->findOrFail($id);

            // tahun ajaran & kelas yang sudah terisi tidak boleh diubah dari form edit
            $this->enforceRombelLock($request, $student);

            $payload = $this->studentPayload($request, $student);
            $payload['updated_by'] = auth()->id();
            if ($request->hasFile('avatar')) {
                $oldAvatar = $student->avatar;
                $newAvatar = $this->photos->upload($request->file('avatar'), self::AVATAR_DIR, 'avatar');
                $payload['avatar'] = $newAvatar;
            }

            $student->update($payload);
            $this->syncRelations($student->fresh(), $request);

            DB::commit();

            // foto lama baru dihapus setelah data tersimpan (foto bawaan tidak pernah dihapus)
            $this->photos->delete($oldAvatar);
            $this->flushObsoleteFiles();

            return $this->responseSuccess(200, 'Success.', $student);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->photos->delete($newAvatar);
            $this->discardNewFiles();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    /** Hapus file lama (dokumen yang diganti / dihapus) setelah transaksi sukses. */
    protected function flushObsoleteFiles(): void
    {
        foreach (array_unique($this->oldFiles) as $path) {
            $this->photos->delete($path);
        }

        $this->newFiles = $this->oldFiles = [];
    }

    /** Buang file yang sempat diunggah bila transaksi dibatalkan. */
    protected function discardNewFiles(): void
    {
        foreach (array_unique($this->newFiles) as $path) {
            $this->photos->delete($path);
        }

        $this->newFiles = $this->oldFiles = [];
    }

    /**
     * Tahun ajaran & kelas siswa yang sudah tercatat (sumber kebenaran untuk form edit).
     * Tahun ajaran = rombel saat ini (std_student_enrollments), cadangan classroom terakhir.
     * Kelas        = classroom terakhir (std_student_classrooms), cadangan std_students.class_id.
     * Mengembalikan ['academic_year' => ['id','name']|null, 'class' => ['id','name']|null].
     */
    protected function rombelLock($student): array
    {
        $classroom  = StudentClassroom::with('class:id,name')->where('student_id', $student->id)->orderByDesc('id')->first();
        $enrollment = $student->enrollments()->with('academicYear:id,name')->orderByDesc('is_current')->orderBy('id')->first();

        $yearId = $enrollment?->academic_year_id ?: $classroom?->academic_year_id;
        $year   = null;
        if ($yearId) {
            $year = ['id' => (int) $yearId, 'name' => $enrollment?->academicYear?->name ?: AcademicYear::find($yearId)?->name];
        }

        $classId = $classroom?->class_id ?: $student->class_id;
        $class   = null;
        if ($classId) {
            $class = ['id' => (int) $classId, 'name' => $classroom?->class?->name ?: (StdClass::find($classId)?->name ?: $student->current_classroom)];
        }

        return ['academic_year' => $year, 'class' => $class];
    }

    /** Timpa input tahun ajaran / kelas dengan data lama bila sudah ada (jaga dari manipulasi request). */
    protected function enforceRombelLock($request, $student): void
    {
        $lock = $this->rombelLock($student);

        if ($lock['class']) {
            $request->merge(['class_id' => $lock['class']['id']]);
        }

        if ($lock['academic_year']) {
            $request->merge(['enrollment' => array_merge((array) $request->input('enrollment', []), [
                'academic_year_id' => $lock['academic_year']['id'],
            ])]);
        }
    }

    /** Payload kolom std_students */
    protected function studentPayload($request, $existing = null): array
    {
        $payload = array_map(fn($v) => $v === '' ? null : $v, $request->only($this->studentFields));

        if (!empty($payload['class_id'])) {
            $payload['current_classroom'] = optional($this->modelKelas->find($payload['class_id']))->name;
        }

        $status = $payload['status'] = $request->input('status') ?: 'Aktif';
        $column = $this->statusDateColumns[$status];
        $date   = $request->input('status_date');

        if ($date && $existing) {
            $oldColumn = $this->statusDateColumns[$existing->status] ?? null;

            if ($existing->status !== $status) {
                // status berubah tapi tanggal masih bawaan status lama -> bukan tanggal status baru
                if ($oldColumn && $existing->{$oldColumn} && Carbon::parse($date)->isSameDay($existing->{$oldColumn})) {
                    $date = null;
                }
            } elseif ($existing->{$column} && Carbon::parse($date)->isSameDay($existing->{$column})) {
                $date = null;   // tanggal tidak diubah -> jangan timpa (jam asli tetap)
            }
        }

        if ($date) {
            $payload[$column] = $date;
        } elseif (!$existing || !$existing->{$column}) {
            $payload[$column] = now();      // status baru tanpa tanggal -> isi otomatis
        }

        return $payload;
    }

    /** Simpan semua tabel turunan (upsert; semua kolom kosong = baris lama dikosongkan) */
    protected function syncRelations($student, $request): void
    {
        $in = fn($key) => (array) $request->input($key, []);
        // std_student_classrooms
        $classroom = $request->input('class_id');
        if ($classroom) {
            $semester_id = Semester::where('status', 'Active')->first()->id;
            $student->classRoomLatest()->updateOrCreate(
                [
                    'school_institution_id' => $student->school_institution_id,
                    'academic_year_id' => $request->input('enrollment')['academic_year_id'] ?? null,
                    'semester_id' => $semester_id,
                ],
                [
                    'class_id' => $request->input('class_id'),
                ]
            );
        }

        // std_student_addresses
        $addrKeys = ['address', 'rt', 'rw', 'hamlet', 'village', 'district', 'regency', 'province', 'postal_code', 'latitude', 'longitude', 'notes'];
        foreach (['domicile', 'registration'] as $type) {
            $this->saveRow($student->addresses(), ['address_type' => $type], $in("addresses.$type"), $addrKeys, ['is_primary' => $type === 'domicile']);
        }

        // std_student_parents
        $parentKeys = ['name', 'nik', 'birth_date', 'birth_year', 'education', 'occupation', 'income', 'address', 'status', 'notes'];
        foreach (['father', 'mother', 'guardian'] as $rel) {
            $this->saveRow($student->parents(), ['relationship' => $rel], $in("parents.$rel"), $parentKeys);
        }

        // std_student_educations (skhun_number ikut disalin dari biodata)
        $this->saveRow(
            $student->educations(),
            [],
            $in('education') + ['skhun_number' => $request->input('skhun_number')],
            ['school_name', 'school_address', 'education_level', 'graduation_year', 'skhun_number', 'notes']
        );

        // std_student_enrollments (selalu = rombel saat ini)
        $row = $this->saveRow(
            $student->enrollments(),
            ['is_current' => true],
            $in('enrollment'),
            ['academic_year_id', 'study_group', 'status', 'enrolled_at', 'ended_at', 'notes'],
            [
                'school_institution_id' => $student->school_institution_id,
                'class_id'              => $student->class_id,
                'nipd'                  => $student->nipd,
            ]
        );
        if ($row) {
            $student->enrollments()->where('id', '!=', $row->id)->update(['is_current' => false]);
        }

        // std_student_registrations
        $this->saveRow(
            $student->registrations(),
            [],
            $in('registration'),
            ['registration_date', 'committee', 'major_choice_1', 'major_choice_2', 'notes'],
            [
                'school_institution_id' => $student->school_institution_id,
                'registration_number'   => $student->registration_number,
            ]
        );

        // std_student_measurements
        $this->saveRow($student->measurements(), [], $in('measurement'), ['height_cm', 'weight_kg', 'head_circumference_cm', 'measurement_date', 'notes']);

        // std_student_transportations
        $this->saveRow($student->transportations(), [], $in('transportation'), ['living_arrangement', 'transportation', 'distance_to_school_km', 'travel_time', 'notes']);

        // std_student_assistances
        $astKeys = ['is_kps_recipient', 'kps_number', 'is_kip_recipient', 'kip_number', 'kip_name', 'kks_number', 'is_pip_eligible', 'pip_eligibility_reason', 'notes'];
        $ast = $this->clean($in('assistance'), $astKeys);
        foreach (['is_kps_recipient', 'is_kip_recipient', 'is_pip_eligible'] as $k) {
            if (array_key_exists($k, $ast) && $ast[$k] !== null) {
                $ast[$k] = (bool) (int) $ast[$k];
            }
        }
        $this->saveRow($student->assistances(), [], $ast, $astKeys);

        // std_student_bank_accounts (rekening utama)
        $this->saveRow($student->bankAccounts(), ['is_primary' => true], $in('bank'), ['bank_name', 'account_number', 'account_holder', 'notes']);

        // std_student_boardings (asrama saat ini; riwayat tetap disimpan)
        if ($request->has('boarding')) {
            $this->saveBoarding($student, $in('boarding'));
        }

        // std_student_documents (repeater)
        foreach ((array) $request->input('documents', []) as $i => $doc) {
            $existing = !empty($doc['id']) ? $student->documents()->find($doc['id']) : null;

            if ($existing && ($doc['_delete'] ?? '0') == '1') {
                if ($existing->file_path) {
                    $this->oldFiles[] = $existing->file_path;
                }
                $existing->delete();
                continue;
            }

            $data = $this->clean($doc, ['document_type', 'document_number', 'status', 'notes']);

            if ($file = $request->file("documents.$i.file")) {
                // 'banner' (sisi terpanjang 1920px) agar foto dokumen tetap terbaca; PDF/DOC diunggah apa adanya
                $path = $this->photos->upload($file, self::DOCUMENT_DIR . '/' . $student->id, 'banner');
                $this->newFiles[] = $path;

                $data['file_name'] = $file->getClientOriginalName();
                $data['mime_type'] = $file->getClientMimeType();
                $data['file_size'] = $file->getSize();
                $data['file_path'] = $path;

                if ($existing?->file_path) {
                    $this->oldFiles[] = $existing->file_path;
                }
            }

            if ($existing) {
                $existing->update($data + ['updated_by' => auth()->id()]);
            } elseif (!empty($data['document_type'])) {
                $student->documents()->create($data + ['created_by' => auth()->id()]);
            }
        }
    }

    /**
     * Simpan asrama siswa (std_student_boardings) dengan tetap menjaga riwayat.
     *  - asrama dikosongkan        : penghuni aktif ditandai 'Keluar' (baris tidak dihapus)
     *  - asrama sama dengan terakhir: baris terakhir diperbarui (kamar, tanggal, catatan)
     *  - asrama berbeda / belum ada : penghuni aktif lama ditandai 'Keluar', lalu dibuat baris baru
     * Tanggal keluar terisi => status 'Keluar'. Kapasitas & jenis (Putra/Putri) asrama dicek sebelum siswa masuk.
     */
    protected function saveBoarding($student, array $raw): void
    {
        $data     = $this->clean($raw, ['boarding_id', 'room', 'entered_at', 'exited_at', 'notes']);
        $latest   = $student->boardings()->first();   // baris terakhir (terbaru di atas)
        $today    = now()->toDateString();
        $isActive = fn($row) => $row && $row->status === StudentBoarding::STATUS_ACTIVE;

        // asrama dikosongkan -> siswa dianggap keluar dari asrama
        if (empty($data['boarding_id'])) {
            if ($isActive($latest)) {
                $latest->update([
                    'status'    => StudentBoarding::STATUS_EXITED,
                    'exited_at' => $data['exited_at'] ?? $today,
                ]);
            }
            return;
        }

        $boarding  = Boarding::findOrFail($data['boarding_id']);
        $exitedAt  = $data['exited_at'] ?? null;
        $status    = $exitedAt ? StudentBoarding::STATUS_EXITED : StudentBoarding::STATUS_ACTIVE;
        $sameOne   = $latest && (int) $latest->boarding_id === (int) $boarding->id;

        // siswa yang akan (kembali) menghuni asrama: cek jenis & kapasitas
        if ($status === StudentBoarding::STATUS_ACTIVE && !($sameOne && $isActive($latest))) {
            if (!$boarding->acceptsGender($student->gender)) {
                throw new \RuntimeException("Asrama {$boarding->name} khusus {$boarding->type}, tidak sesuai dengan jenis kelamin siswa.");
            }
            if ($boarding->capacity) {
                $occupants = $boarding->studentBoardings()->active()->where('student_id', '!=', $student->id)->count();
                if ($occupants >= $boarding->capacity) {
                    throw new \RuntimeException("Kapasitas asrama {$boarding->name} sudah penuh ({$boarding->capacity} siswa).");
                }
            }
        }

        if ($sameOne) {
            $latest->update([
                'room'       => $data['room'] ?? null,
                'entered_at' => $data['entered_at'] ?? optional($latest->entered_at)->toDateString() ?? $today,
                'exited_at'  => $exitedAt,
                'status'     => $status,
                'notes'      => $data['notes'] ?? null,
            ]);
            return;
        }

        // pindah asrama: tutup penghuni aktif sebelumnya
        if ($isActive($latest)) {
            $latest->update([
                'status'    => StudentBoarding::STATUS_EXITED,
                'exited_at' => $data['entered_at'] ?? $today,
            ]);
        }

        $student->boardings()->create([
            'school_institution_id' => $student->school_institution_id,
            'boarding_id'           => $boarding->id,
            'room'                  => $data['room'] ?? null,
            'entered_at'            => $data['entered_at'] ?? $today,
            'exited_at'             => $exitedAt,
            'status'                => $status,
            'notes'                 => $data['notes'] ?? null,
        ]);
    }

    /**
     * Simpan satu baris relasi.
     * - ada isi  : updateOrCreate
     * - kosong   : baris lama (jika ada) dikosongkan, supaya data yang dihapus di form ikut terhapus
     */
    protected function saveRow(HasMany $relation, array $match, array $raw, array $keys, array $extra = [])
    {
        $data = $this->clean($raw, $keys);

        if ($this->hasValue($data)) {
            return $relation->updateOrCreate($match, $data + $extra);
        }

        $row = $relation->where($match)->first();
        if ($row) {
            $row->update(array_fill_keys($keys, null));
        }

        return $row;
    }

    protected function hasValue($data): bool
    {
        return is_array($data) && collect($data)->filter(fn($v) => $v !== null && $v !== '')->isNotEmpty();
    }

    protected function clean(array $data, array $keys): array
    {
        return array_map(fn($v) => $v === '' ? null : $v, Arr::only($data, $keys));
    }

    /**
     * Ubah kode kartu (RFID) siswa.
     * Sukses: JSON {status:true, data:{code}}. Gagal: JSON {status:false, message} dengan kode HTTP sesuai.
     */
    function updateCode($request, $id)
    {
        $code = trim((string) $request->value);

        if ($code === '') {
            return $this->responseFailed('Kode kartu tidak boleh kosong.', 422);
        }
        if (mb_strlen($code) > 255) {
            return $this->responseFailed('Kode kartu maksimal 255 karakter.', 422);
        }

        $student = $this->modelSiswa->find($id);
        if (!$student) {
            return $this->responseFailed('Data siswa tidak ditemukan.', 404);
        }

        try {
            DB::beginTransaction();

            // data kode milik siswa ini (termasuk yang pernah terhapus, agar kode tidak dobel)
            $person = Person::withTrashed()
                ->where('referenceable_type', Student::class)
                ->where('referenceable_id', $student->id)
                ->first();

            // kode harus unik di seluruh data (kolom core_persons.code unique, termasuk data terhapus)
            $used = Person::withTrashed()
                ->where('code', $code)
                ->when($person, fn($q) => $q->where('id', '!=', $person->id))
                ->first();
            if ($used) {
                DB::rollBack();
                $owner = $used->trashed() ? null : $used->referenceable;
                $who = $owner?->name ?? $owner?->full_name;
                return $this->responseFailed(
                    $who ? "Kode kartu sudah dipakai oleh {$who}." : 'Kode kartu sudah terdaftar pada data lain.',
                    422
                );
            }

            if ($person) {
                if ($person->trashed()) {
                    $person->restore();
                }
                $person->update(['code' => $code, 'status' => 'active']);
            } else {
                Person::create([
                    'school_institution_id' => lembaga()->id,
                    'code'                  => $code,
                    'referenceable_id'      => $student->id,
                    'referenceable_type'    => Student::class,
                    'status'                => 'active',
                ]);
            }

            DB::commit();
            return $this->responseSuccess(200, 'Kode kartu berhasil diperbarui.', ['code' => $code]);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            // balapan antar request: kode yang sama tersimpan lebih dulu
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {   // 23505 = unique_violation (PostgreSQL)
                return $this->responseFailed('Kode kartu sudah terdaftar pada data lain.', 422);
            }
            report($e);
            return $this->responseFailed('Gagal memperbarui kode kartu.', 500);
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);
            return $this->responseFailed('Gagal memperbarui kode kartu.', 500);
        }
    }

    function destroy($id)
    {
        $find = $this->modelSiswa->find($id);
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }

    public function import($excel)
    {
        DB::beginTransaction();
        try {
            $dataInsert = [];
            $allData = [];

            foreach ($excel[0] as $key => $value) {
                // Lewati header baris pertama (asumsi data mulai baris ke-4)
                if ($key >= 3 && !empty($value[0])) {
                    $data = [
                        'full_name'             => $value[0],
                        'class_name'            => $value[1],
                        'student_number'        => $value[2],
                        'student_code'          => $value[3],
                        'place_of_birth'        => $value[4],
                        'date_of_birth'         => $value[5],
                        'address'               => $value[6],
                        'gender'                => $value[7],
                        'phone_number'          => $value[8],
                        'mother_name'           => $value[9],
                        'father_name'           => $value[10],
                        'school_institution_id' => session('lembaga')['id'],
                    ];

                    // Cek apakah siswa sudah ada berdasarkan nomor induk atau kode
                    $existing = $this->modelSiswa
                        ->where('student_number', $value[2])
                        ->first();
                    $existingCode = $this->modelPerson->where('code', $data['student_code'])->first();

                    if (!$existing && !$existingCode) {
                        // Cari kelas berdasarkan nama
                        $class = $this->modelKelas
                            ->where('name', $value[1])
                            ->where('school_institution_id', session('lembaga')['id'])
                            ->first();

                        if ($class) {
                            $data['class_id'] = $class->id;
                            $dataInsert[] = $this->modelSiswa->rawPayloadImport($data);
                            $data['import'] = true;
                            $allData[] = $data;
                        } else {
                            // Kelas tidak ditemukan
                            $data['import'] = false;
                            $data['error'] = 'Kelas tidak ditemukan';
                            $allData[] = $data;
                        }
                    } else {
                        // Siswa sudah ada
                        $data['import'] = false;
                        $data['error'] = 'Siswa sudah terdaftar';
                        $allData[] = $data;
                    }
                }
            }

            // Insert ke database dalam batch (chunk 100)
            // dd($data);
            foreach ($dataInsert as $key => $value) {
                $role = $this->modelCoreRole->where('school_institution_id', lembaga()->id)->first();
                $student_code = $value['student_code'];
                unset($value['student_code']);
                $insert = $this->modelSiswa->create($value);
                $insert->code()->create([
                    'code'                  => $student_code,         // ambil dari data insert
                    'role_id'               => $role->id,
                    'school_institution_id' => $value['school_institution_id'], // atau lembaga()->id
                    'referenceable_id'      => $insert->id,
                    'referenceable_type'    => 'App\Models\Std\Student',
                ]);
            }
            // if (count($dataInsert) > 0) {
            //     collect($dataInsert)->chunk(100)->each(function ($chunk) {
            //         $this->modelSiswa->insert($chunk->toArray());
            //     });
            // }
            DB::commit();
            return [
                'status'      => true,
                'message'     => 'Import selesai.',
                'data'        => $allData,
                'data_insert' => $dataInsert
            ];
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }


    function resend($request)
    {
        try {
            DB::beginTransaction();
            $payload = $this->modelSiswa->rawPayloadInsert($request);
            $c2 = $this->modelKelas->where('name', $request->class_name)->where('school_institution_id', session('lembaga')['id'])->first();
            if (!$c2) {
                return ['status' => false, 'message' => 'Kelas tidak ditemukan.'];
            }
            $payload['school_institution_id'] = lembaga()->id;
            $payload['class_id'] = $c2->id;
            $payload['avatar'] = ImageUploadService::DEFAULT_AVATAR;

            $this->modelSiswa->create($payload);
            DB::commit();
            return $request;
        } catch (\Throwable $th) {
            return $th;
            return ['status' => false];
        }
    }
}
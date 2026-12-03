<?php

namespace App\DataTables\Std;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Semester;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class StudentDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'kelas', 'vocation', 'asrama', 'label_status', 'pelanggaran', 'prestasi', 'nama_lengkap', 'student_code', 'tetala', 'created_at'])
            ->addColumn('action', function ($row) {
                $btnDelete = '<button class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm mr-2" onclick="return hapus(' . $row->id . ');"><i class="fa fa-trash"></i></button>';
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#show-confirmation-modal" onclick="return showData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm mr-2" title="Detail"><i class="fa fa-eye"></i></button>
                    <button data-tw-toggle="modal" data-tw-target="#edit-confirmation-modal" onclick="return editData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2"><i class="fa fa-edit"></i></button>
                    ' . $btnDelete . '
                </div>
                ';
                return $data;
            })
            ->addColumn('label_status', function ($row) {
                // 'Aktif','Non Aktif','Mutasi','Lulus' buatkan badge
                if ($row->status == 'Aktif') {
                    return '<span class="bg-primary text-white tooltip cursor-pointer p-1 rounded text-xs">' . $row->status . '</span>';
                }
                if ($row->status == 'Lulus') {
                    return '<span class="bg-success text-white tooltip cursor-pointer p-1 rounded text-xs">' . $row->status . '</span>';
                }
                if ($row->status == 'Mutasi') {
                    return '<span class="bg-pending text-white tooltip cursor-pointer p-1 rounded text-xs">' . $row->status . '</span>';
                }
                if ($row->status == 'Non Aktif') {
                    return '<span class="bg-danger text-white tooltip cursor-pointer p-1 rounded text-xs">' . $row->status . '</span>';
                }
            })
            // ->addColumn('tahun', function ($row) {
            //     if ($row->status == 'Aktif') {
            //         return $row->actived_at ? Carbon::parse($row->actived_at)->format('Y/m/d') : '-';
            //     }
            //     if ($row->status == 'Lulus') {
            //         return $row->graduated_at ? Carbon::parse($row->graduated_at)->format('Y/m/d') : '-';
            //     }
            //     if ($row->status == 'Mutasi') {
            //         return $row->mutated_at ? Carbon::parse($row->mutated_at)->format('Y/m/d') : '-';
            //     }
            //     if ($row->status == 'Non Aktif') {
            //         return $row->inactived_at ? Carbon::parse($row->inactived_at)->format('Y/m/d') : '-';
            //     }

            //     return '-';
            // })
            ->addColumn('pelanggaran', function ($row) {
                // poin mengikuti filter (tahun akademik / semester / kelas); tanpa filter = rekap poin terbaru
                $point = $row->f_violation_points ?? '';
                return $point;
            })
            ->addColumn('prestasi', function ($row) {
                return $row->f_reward_points ?? '';
            })
            ->addColumn('student_code', function ($row) {
                $student_code = e($row->code ? $row->code->code : '');
                return '
                    <span class="editable" data-id="' . $row->id . '" data-code="' . $student_code . '" data-field="student_code">' . $student_code . '</span>
                    <i class="edit-icon" style="cursor:pointer" data-id="' . $row->id . '" data-code="' . $student_code . '" data-field="student_code">✏️</i>
                ';
            })
            ->addColumn('kelas', function ($row) {
                return e($row?->classRoomLatest?->class?->name ?? '-');
            })
            ->addColumn('vocation', function ($row) {
                // jurusan siswa (sys_majors); kode jurusan sebagai keterangan kecil
                $jurusan = $row->jurusan;
                if (!$jurusan) {
                    return '-';
                }
                $name = e($jurusan->name ?? '-');
                return $jurusan->code ? $name . '<div class="text-slate-500 text-xs">' . e($jurusan->code) . '</div>' : $name;
            })
            ->addColumn('asrama', function ($row) {
                // asrama saat ini = baris terakhir std_student_boardings yang masih berstatus Aktif
                $boarding = $row->boardingLatest;
                if (!$boarding || $boarding->status !== \App\Models\Std\StudentBoarding::STATUS_ACTIVE) {
                    return '-';
                }
                $name = e($boarding->boarding?->name ?? '-');
                return $boarding->room ? $name . '<div class="text-slate-500 text-xs">Kamar ' . e($boarding->room) . '</div>' : $name;
            })
            ->addColumn('tetala', function ($row) {
                Carbon::setLocale('id');
                if (!$row->birth_date) {
                    return $row->birth_place ?? '-';
                }
                return ($row->birth_place ?? '-') . ', ' . Carbon::parse($row->birth_date)->translatedFormat('d F Y');
            })
            ->addColumn('nama_lengkap', function ($row) {
                $avatar = e(app(\App\Services\Core\ImageUploadService::class)->url($row->avatar));
                return '<div class="flex items-center">
                <div class="w-10 h-10 flex-none image-fit rounded-md overflow-hidden">
                    <img alt="Avatar" src="' . $avatar . '">
                </div>
                <div class="ml-4 mr-auto">
                    <div class="font-medium">' . $row->name . '</div>
                    <div class="font-small text-slate-500">' . $row->nik . '</div>
                </div>
            </div>';
            })
            ->addColumn('address', function ($row) {
                $addr = $row->addresses->firstWhere('address_type', 'domicile');
                return $addr && $addr->address ? e($addr->address) : '-';
            })
            ->addColumn('father_name', function ($row) {
                $father = $row->parents->firstWhere('relationship', 'father');
                return $father && $father->name ? e($father->name) : '-';
            })
            ->addColumn('mother_name', function ($row) {
                $mother = $row->parents->firstWhere('relationship', 'mother');
                return $mother && $mother->name ? e($mother->name) : '-';
            })
            ->addColumn('created_at', function ($row) {
                Carbon::setLocale('id');
                return $row->created_at ? Carbon::parse($row->created_at)->translatedFormat('d F Y') : '-';
            })

            // ✅ Kolom yang bisa diurut
            ->orderColumn('nama_lengkap', 'std_students.name $1')
            ->orderColumn('kelas', function ($query, $order) {
                $direction = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

                $query->orderByRaw("
                    (
                        SELECT c.name
                        FROM std_student_classrooms sc
                        INNER JOIN std_classes c ON c.id = sc.class_id
                        WHERE sc.student_id = std_students.id
                        AND sc.deleted_at IS NULL
                        ORDER BY sc.id DESC
                        LIMIT 1
                    ) {$direction}
                ");
            })
            ->orderColumn('vocation', function ($query, $order) {
                $direction = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

                $query->orderByRaw("(SELECT j.name FROM sys_majors j WHERE j.id = std_students.major_id) {$direction}");
            })
            ->orderColumn('asrama', function ($query, $order) {
                $direction = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

                $query->orderByRaw("
                    (
                        SELECT b.name
                        FROM std_student_boardings sb
                        INNER JOIN sys_boardings b ON b.id = sb.boarding_id
                        WHERE sb.student_id = std_students.id
                        AND sb.status = 'Aktif'
                        AND sb.deleted_at IS NULL
                        ORDER BY sb.id DESC
                        LIMIT 1
                    ) {$direction}
                ");
            })
            ->orderColumn('nipd', 'std_students.nipd $1')
            ->orderColumn('gender', 'std_students.gender $1')
            ->orderColumn('mobile', 'std_students.mobile $1')
            ->orderColumn('created_at', 'std_students.created_at $1')
            ->orderColumn('pelanggaran', function ($query, $order) {
                $this->orderByPoint($query, 'f_violation_points', $order);
            })
            ->orderColumn('prestasi', function ($query, $order) {
                $this->orderByPoint($query, 'f_reward_points', $order);
            })

            // filterable
            ->filterColumn('nama_lengkap', function ($query, $keyword) {
                $query->where('std_students.name', 'ilike', "%{$keyword}%");
                $query->orWhere('std_students.nik', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('nisn', function ($query, $keyword) {
                $query->where('std_students.nisn', 'ilike', "%{$keyword}%");
            })
            ->filterColumn('nipd', function ($query, $keyword) {
                $query->where('std_students.nipd', 'ilike', "%{$keyword}%");
            })

            // ->filterColumn('kelas', function ($query, $keyword) {
            //     $query->whereHas('classRoomLatest.class', function ($q) use ($keyword) {
            //         $q->where('std_classes.name', 'LIKE', "%{$keyword}%");
            //     });
            // })
            // filter kelas (kolom): kelas pada snapshot absensi periode ini
            ->filterColumn('kelas', fn($query, $keyword) => $this->applyClassFilter($query, $keyword))
            ->filterColumn('vocation', function ($query, $keyword) {
                $query->whereExists(function ($q) use ($keyword) {
                    $q->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('sys_majors as j')
                        ->whereColumn('j.id', 'std_students.major_id')
                        ->where(function ($w) use ($keyword) {
                            $w->where('j.name', 'ilike', "%{$keyword}%")
                                ->orWhere('j.code', 'ilike', "%{$keyword}%");
                        });
                });
            })
            ->filterColumn('asrama', function ($query, $keyword) {
                $query->whereExists(function ($q) use ($keyword) {
                    $q->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('std_student_boardings as sb')
                        ->join('sys_boardings as b', 'b.id', '=', 'sb.boarding_id')
                        ->whereColumn('sb.student_id', 'std_students.id')
                        ->where('sb.status', 'Aktif')
                        ->whereNull('sb.deleted_at')
                        ->where('b.name', 'ilike', "%{$keyword}%");
                });
            })
            ->filterColumn('tetala', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('std_students.birth_place', 'ilike', "%{$keyword}%")
                        ->orWhereRaw('CAST(std_students.birth_date AS TEXT) ILIKE ?', ["%{$keyword}%"]);
                });
            })
            ->filterColumn('status', function ($query, $keyword) {
                $query->where('std_students.status', $keyword);
            })
            // ->filterColumn('tahun', function ($query, $keyword) {
            //     $query->where(function ($q) use ($keyword) {
            //         $q->where('std_students.actived_at', 'ilike', "%{$keyword}%")
            //             ->orWhere('std_students.graduated_at', 'ilike', "%{$keyword}%")
            //             ->orWhere('std_students.mutated_at', 'ilike', "%{$keyword}%")
            //             ->orWhere('std_students.inactived_at', 'ilike', "%{$keyword}%");
            //     });
            // })

            ->setRowId('id');
    }

    // ------------------------------------------------------------------
    // FILTER
    //  - Tahun Akademik & Semester : hanya memfilter POIN (pelanggaran & prestasi) dan surat peringatan
    //  - Kelas & Status            : hanya memfilter SISWA
    //  - Cari Siswa                : nama / NIK / NISN / NIPD / kode kartu (RFID)
    // Semua filter bisa multiple select (dikirim sebagai array; kosong = semua).
    // ------------------------------------------------------------------

    /** Nilai filter bertipe id dari request (array atau "1,2"); hanya angka > 0. */
    protected function idsFilter(string $key): array
    {
        $value = request($key);
        if (is_string($value)) {
            $value = explode(',', $value);
        }
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', array_filter($value, fn($v) => is_scalar($v) && ctype_digit((string) $v) && (int) $v > 0))));
    }

    /** Status siswa yang dipilih (hanya status yang diizinkan). */
    protected function statusFilter(): array
    {
        $value = request('student_status');
        if (is_string($value)) {
            $value = [$value];
        }

        return is_array($value) ? array_values(array_intersect($value, ['Aktif', 'Non Aktif', 'Mutasi'])) : [];
    }

    /** Ada filter tahun akademik / semester (membatasi poin). */
    protected function hasPointFilter(): bool
    {
        return $this->idsFilter('academic_year_id') || $this->idsFilter('semester_id');
    }

    /** Cari siswa: nama, NIK, NISN, NIPD, atau kode kartu (RFID, core_persons.code). */
    protected function applyKeywordFilter($query, string $keyword): void
    {
        $like = '%' . addcslashes($keyword, '%_\\') . '%';

        $query->where(function ($q) use ($like) {
            $q->where('std_students.name', 'ilike', $like)
                ->orWhere('std_students.nik', 'ilike', $like)
                ->orWhere('std_students.nisn', 'ilike', $like)
                ->orWhere('std_students.nipd', 'ilike', $like)
                ->orWhere('codes.code', 'ilike', $like);
        });
    }

    /** Filter kelas (satu atau banyak): kelas terakhir siswa. */
    protected function applyClassFilter($query, $classIds)
    {
        $classIds = array_values(array_filter(array_map('intval', (array) $classIds)));
        if (!$classIds) {
            return;
        }

        $query->whereHas('classRoomLatest', fn($a) => $a->whereIn('class_id', $classIds));
    }

    protected function activeAcademicYearIds(): array
    {
        return AcademicYear::query()
            ->where('status', 'Aktif')
            ->pluck('id')
            ->toArray();
    }

    protected function activeSemesterIds(): array
    {
        return Semester::query()
            ->where('status', 'Aktif')
            ->pluck('id')
            ->toArray();
    }
    /**
     * Subquery poin (edu_student_points) per siswa untuk kolom pelanggaran / prestasi.
     *  - ada filter tahun akademik / semester -> total poin pada rekap yang cocok filter
     *  - tanpa filter                         -> rekap poin terbaru (perilaku sebelumnya)
     */
    protected function pointSubQuery(string $column)
    {
        if (!in_array($column, ['violation_points', 'reward_points'], true)) {
            throw new \InvalidArgumentException('Kolom poin tidak dikenal.');
        }

        $sub = DB::table('edu_student_points as sp')
            ->whereColumn('sp.student_id', 'std_students.id')
            ->whereNull('sp.deleted_at');

        // Kelas aktif / kelas terakhir siswa
        // $sub->whereRaw('sp.classroom_id = (
        //     SELECT sc.id
        //     FROM std_student_classrooms AS sc
        //     WHERE sc.student_id = std_students.id
        //     AND sc.deleted_at IS NULL
        //     ORDER BY sc.id DESC
        //     LIMIT 1
        // )');

        // samakan dengan global scope StudentPoint (filter lembaga sekolah)
        if (session()->has('lembaga') && session('lembaga')['id']) {
            $sub->where('sp.school_institution_id', session('lembaga')['id']);
        }

        if (!$this->hasPointFilter()) {
            return $sub->select("sp.{$column}")->orderByDesc('sp.id')->limit(1);
        }

        if ($years = $this->idsFilter('academic_year_id') ?? $this->activeAcademicYearIds()) {
            $sub->whereIn('sp.academic_year_id', $years);
        }

        if ($semesters = $this->idsFilter('semester_id') ?? $this->activeSemesterIds()) {
            $sub->whereIn('sp.semester_id', $semesters);
        }

        return $sub->selectRaw("COALESCE(SUM(sp.{$column}), 0)");
    }

    /** Urutkan berdasarkan kolom poin hasil subquery (alias f_*); siswa tanpa poin dianggap 0. */
    private function orderByPoint($query, string $alias, $direction): void
    {
        if (!in_array($alias, ['f_violation_points', 'f_reward_points'], true)) {
            return;
        }

        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $query->orderByRaw("COALESCE({$alias}, 0) {$direction}");
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(Student $model): QueryBuilder
    {
        $query = $model
            ->with([
                'addresses',
                'parents',
                'code',
                'classRoomLatest.class',
                'jurusan',
                'boardingLatest.boarding',
                // surat peringatan mengikuti filter tahun akademik / semester
                'spLetters' => function ($q) {
                    if ($years = $this->idsFilter('academic_year_id')) {
                        $q->whereIn('academic_year_id', $years);
                    }
                    if ($semesters = $this->idsFilter('semester_id')) {
                        $q->whereIn('semester_id', $semesters);
                    }
                    $q->with('spRule');
                },
            ])
            ->select('std_students.*')
            ->selectSub($this->pointSubQuery('violation_points'), 'f_violation_points')
            ->selectSub($this->pointSubQuery('reward_points'), 'f_reward_points')
            ->where('std_students.status', '!=', 'Lulus')
            ->leftJoin('core_persons as codes', function ($join) {
                $join->on('codes.referenceable_id', '=', 'std_students.id')
                    ->where('codes.referenceable_type', '=', Student::class)
                    ->whereNull('codes.deleted_at');
            });

        // cari siswa: nama / NIK / NISN / NIPD / kode kartu (RFID)
        if ($keyword = trim((string) request('keyword'))) {
            $this->applyKeywordFilter($query, $keyword);
        }

        // kelas (multiple)
        $this->applyClassFilter($query, $this->idsFilter('class_id'));

        // status siswa (multiple)
        if ($statuses = $this->statusFilter()) {
            $query->whereIn('std_students.status', $statuses);
        }

        return $query;
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        $getColumns = $this->getColumns();
        $parameters = GlobalConfigDatatable::parameters($getColumns);
        return $this->builder()
            ->setTableId('datatable')
            ->columns($getColumns)
            ->minifiedAjax()
            ->ajax([
                'type' => 'GET',
                'beforeSend' => 'function() { $("#loading").removeClass("hide"); }',
                'complete' => GlobalConfigDatatable::getInitColumnSearchScript($getColumns),
                'data' => 'function(d) {
                    d.keyword          = $("#input-filter-keyword").val();
                    d.academic_year_id = $("#input-filter-academic_year_id").val() || [];
                    d.semester_id      = $("#input-filter-semester_id").val() || [];
                    d.class_id         = $("#input-filter-class_id").val() || [];
                    d.student_status   = $("#input-filter-status").val() || [];
                }',
            ])
            ->dom(GlobalConfigDatatable::dom())
            ->orderBy(count($getColumns) - 1, 'desc')
            ->parameters($parameters);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {

        $column[] = Column::computed('action')->exportable(false)->printable(false)->width(60)->addClass('text-center');
        $column[] = Column::make('nama_lengkap')->title('Nama Lengkap');
        $column[] = Column::make('kelas')->title('Kelas');

        $column[] = Column::make('pelanggaran')->title('Pelanggaran');
        $column[] = Column::make('prestasi')->title('Prestasi');
        // $column[] = Column::make('vocation')->title('Jurusan');
        $column[] = Column::make('asrama')->title('Asrama');

        $column[] = Column::make('nisn')->title('NISN');
        $column[] = Column::make('nipd')->title('NIPD');
        $column[] = Column::make('student_code')->title('RPID');
        $column[] = Column::make('label_status')->title('Status');
        // $column[] = Column::make('tahun')->title('Tahun');
        $column[] = Column::make('tetala')->title('Tanggal Lahir');
        $column[] = Column::make('address')->title('Alamat');
        $column[] = Column::make('gender')->title('L/P');
        $column[] = Column::make('mobile')->title('No. Telp');
        $column[] = Column::make('father_name')->title('Bpk');
        $column[] = Column::make('mother_name')->title('Ibu');
        $column[] = Column::make('created_at')->title('Tanggal Buat');

        return $column;
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Student_' . date('YmdHis');
    }
}
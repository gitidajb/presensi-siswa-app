<?php

namespace App\DataTables\Edu;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Edu\StudentCounselingMinute;
use App\Services\Edu\StudentCounselingMinuteServices;
use App\Support\SnapshotQuery;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class StudentCounselingMinuteDataTable extends DataTable
{
    protected ?StudentCounselingMinuteServices $snapService = null;

    /** @var array<int,array> cache snapshot per baris */
    protected array $snapshots = [];

    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['action', 'created_at', 'student', 'class', 'violation', 'period', 'problem', 'agreement', 'result', 'status', 'session_at'])
            ->addColumn('action', function ($row) {
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#show-confirmation-modal" onclick="return showData(' . $row->student_violation_id . ')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm mr-2" title="Detail"><i class="fa fa-eye"></i></button>
                    <a class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2" href="' . route('edu.student-violation.minute', $row->id) . '" target="_blank"><i class="fa fa-print" style="margin-left:-14px"></i> <span style="margin-bottom: -30px; margin-right:-30px">BA</span> </a>
                </div>
                ';
                return $data;
            })
            // Kolom detail: semua dibaca dari snapshot (dibekukan saat berita acara dibuat); relasi hanya cadangan data lama.
            ->addColumn('student', function ($row) {
                $nisn = $this->val($row, 'student.nisn', optional($row->student)->nisn);

                return '<div class="font-medium">' . e($this->val($row, 'student.name', optional($row->student)->name) ?: '-') . '</div>'
                    . ($nisn ? '<div class="text-xs text-slate-500">NISN ' . e($nisn) . '</div>' : '');
            })
            ->addColumn('class', function ($row) {
                $wali = $this->val($row, 'student.homeroom_teacher');

                return '<div>' . e($this->val($row, 'student.class') ?: '-') . '</div>'
                    . ($wali ? '<div class="text-xs text-slate-500">Wali: ' . e($wali) . '</div>' : '');
            })
            ->addColumn('violation', function ($row) {
                $category = $this->val($row, 'violation.category');
                if (!$category && !$this->val($row, 'violation.description')) {
                    return '-';
                }
                $point = $this->val($row, 'violation.point');
                $at    = $this->val($row, 'violation.occurred_at');
                $meta  = collect([$point !== null ? $point . ' poin' : null, $at ? Carbon::parse($at)->format('d/m/Y') : null])->filter()->implode(' • ');

                return '<div class="font-medium">' . e($category ?: '-') . '</div>'
                    . ($meta !== '' ? '<div class="text-xs text-slate-500">' . e($meta) . '</div>' : '')
                    . $this->clip($this->val($row, 'violation.description'), 70);
            })
            ->addColumn('period', function ($row) {
                $ay  = $this->val($row, 'period.academic_year');
                $sem = $this->val($row, 'period.semester');

                return $ay || $sem
                    ? '<div>' . e($ay ?: '-') . '</div><div class="text-xs text-slate-500">Semester ' . e($sem ?: '-') . '</div>'
                    : '-';
            })
            ->addColumn('problem', fn($row) => $this->clip($this->val($row, 'content.problem', $row->problem_description), 90) ?: '-')
            ->addColumn('agreement', fn($row) => $this->clip($this->val($row, 'content.agreement', $row->action_agreement), 90) ?: '-')
            ->addColumn('result', fn($row) => $this->clip($this->val($row, 'content.result', $row->counseling_result), 90) ?: '-')
            ->addColumn('session_at', function ($row) {
                $at      = $this->val($row, 'minute.session_at', $row->session_at);
                $counsel = $this->val($row, 'signatories.counselor');

                return ($at ? '<div>' . Carbon::parse($at)->format('d/m/Y H:i') . '</div>' : '<div>-</div>')
                    . ($counsel ? '<div class="text-xs text-slate-500">BK: ' . e($counsel) . '</div>' : '');
            })
            ->addColumn('status', fn($row) => '<span class="px-2 py-1 rounded-full text-xs font-medium bg-slate-200 text-slate-600">'
                . e(ucfirst(str_replace('_', ' ', (string) $this->val($row, 'minute.status', $row->status)))) . '</span>')

            // Pencarian (termasuk relasi); menggantikan global search bawaan Yajra
            ->filter(function ($query) {
                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                $q->orWhere('document_number', 'ilike', '%' . $key . '%');
                $q->orWhere('problem_description', 'ilike', '%' . $key . '%');
                $q->orWhereHas('student', fn($w) => $w->where('name', 'ilike', '%' . $key . '%')->orWhere('nisn', 'ilike', '%' . $key . '%'));
                // snapshot: kelas, wali kelas, nama siswa, dan jenis pelanggaran saat berita acara dibuat
                SnapshotQuery::orLike($q, 'edu_student_counseling_minutes.snapshot', ['student.name', 'student.nisn', 'student.class', 'student.homeroom_teacher', 'violation.category'], $key);
                    });
                }
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('document_number', 'edu_student_counseling_minutes.document_number $1')
            ->orderColumn('session_at', 'edu_student_counseling_minutes.session_at $1')
            ->orderColumn('status', 'edu_student_counseling_minutes.status $1')
            ->orderColumn('created_at', 'edu_student_counseling_minutes.created_at $1')

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(StudentCounselingMinute $model): QueryBuilder
    {
        $query = $model->query()->with(['student']);
        $col   = 'edu_student_counseling_minutes.snapshot';

        // Semua filter membaca snapshot (period / student.class / violation.category_id)
        SnapshotQuery::whereEquals($query, $col, 'period.academic_year_id', request('academic_year_id'));
        SnapshotQuery::whereEquals($query, $col, 'period.semester_id', request('semester_id'));
        SnapshotQuery::whereEquals($query, $col, 'student.class', request('class'));
        SnapshotQuery::whereEquals($query, $col, 'violation.category_id', request('category_id'));

        return $query;
    }

    /** Snapshot berita acara (array), di-cache per baris. Data lama tanpa snapshot -> []. */
    protected function snapshot($row): array
    {
        return $this->snapshots[$row->id] ??= ($this->snapService ??= app(StudentCounselingMinuteServices::class))
            ->decodeSnapshot($row->snapshot) ?? [];
    }

    /** Nilai dari snapshot; kosong -> cadangan. */
    protected function val($row, string $path, $fallback = null)
    {
        $v = data_get($this->snapshot($row), $path);

        return ($v === null || $v === '') ? $fallback : $v;
    }

    /** Teks dipotong dengan teks lengkap di tooltip (title). */
    protected function clip(?string $text, int $limit): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        return '<div class="text-xs" title="' . e($text) . '">' . e(Str::limit($text, $limit)) . '</div>';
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
                'complete' => 'function() { $("#loading").addClass("hide"); }',
                'data' => 'function(d) {
                    d.academic_year_id = $("#filter-academic-year").val();
                    d.semester_id = $("#filter-semester").val();
                    d.class = $("#filter-class").val();
                    d.category_id = $("#filter-category").val();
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
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(60)
                  ->addClass('text-center'),
            Column::make('document_number')->title('Nomor'),
            Column::computed('student')->title('Siswa'),
            Column::computed('class')->title('Kelas'),
            Column::computed('violation')->title('Pelanggaran'),
            Column::computed('period')->title('Periode'),
            Column::computed('problem')->title('Masalah'),
            Column::computed('agreement')->title('Tindakan'),
            Column::computed('result')->title('Hasil Konseling'),
            Column::make('session_at')->title('Waktu'),
            Column::make('status')->title('Status'),
            Column::make('created_at'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'StudentCounselingMinute_' . date('YmdHis');
    }
}

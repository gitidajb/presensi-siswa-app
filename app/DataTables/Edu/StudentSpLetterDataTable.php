<?php

namespace App\DataTables\Edu;

use App\DataTables\GlobalConfigDatatable;
use App\Models\Edu\StudentSpLetter;
use App\Support\SnapshotQuery;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class StudentSpLetterDataTable extends DataTable
{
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
            ->rawColumns(['action', 'created_at', 'document_path', 'letter_number', 'status', 'student', 'class', 'spRule', 'period', 'points'])
            ->addColumn('action', function ($row) {
                $data = '
                <div class="flex justify-center items-center">
                    <button data-tw-toggle="modal" data-tw-target="#show-confirmation-modal" onclick="return showData(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-success-soft btn-sm mr-2" title="Detail"><i class="fa fa-eye"></i></button>
                    ' . ($row->status === 'published'
                        ? '<a class="btn btn-rounded w-8 h-8 btn-warning-soft btn-sm mr-2" href="' . route('edu.student-sp-letter.letter', $row->id) . '" target="_blank"><i class="fa fa-print" style="margin-left:px"></i> <span style="margin-bottom: -30px; margin-right:-30px; width:30px">'.optional($row->spRule)->code.'</span> </a>'
                        : ''). '
                    ' . ($row->status === 'published' && in_array((int) $this->val($row, 'sp.level', optional($row->spRule)->sp_level), \App\Services\Edu\StudentSpLetterServices::SUMMONS_LEVELS, true)
                        ? '<a class="btn btn-rounded w-8 h-8 btn-secondary-soft btn-sm mr-2" href="' . route('edu.student-sp-letter.summons', $row->id) . '" target="_blank" title="Cetak SPEM (Surat Pemanggilan Wali)"><i class="fa fa-envelope-open-text"></i></a>'
                        : '') . '
                    ' . ($row->status === 'draft' && \App\Support\Rbac::can('edit')
                        ? '<button onclick="return terbit(' . $row->id . ', ' . (in_array((int) $this->val($row, 'sp.level', optional($row->spRule)->sp_level), \App\Services\Edu\StudentSpLetterServices::SUMMONS_LEVELS, true) ? 'true' : 'false') . ')" class="btn btn-rounded w-8 h-8 btn-primary-soft btn-sm mr-2" title="Terbitkan"><i class="fa fa-paper-plane"></i></button>'
                        : '') . '
                    ' . ($row->status === 'draft' && \App\Support\Rbac::can('edit')
                        ? '<button onclick="return batalkan(' . $row->id . ')" class="btn btn-rounded w-8 h-8 btn-danger-soft btn-sm mr-2" title="Batalkan"><i class="fa fa-ban"></i></button>'
                        : '') . '
                </div>
                ';
                return $data;
            })
            // Kolom detail: semua dibaca dari snapshot (dibekukan saat draf dibuat); relasi hanya cadangan surat lama.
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
            ->addColumn('spRule', function ($row) {
                $code  = $this->val($row, 'sp.code', optional($row->spRule)->code);
                $name  = $this->val($row, 'sp.name', optional($row->spRule)->name);
                $level = (int) $this->val($row, 'sp.level', optional($row->spRule)->sp_level);
                $color = [1 => 'bg-warning/20 text-warning', 2 => 'bg-orange-200 text-orange-700', 3 => 'bg-danger/20 text-danger', 4 => 'bg-slate-800 text-white'][$level] ?? 'bg-slate-200 text-slate-600';

                return '<span class="px-2 py-1 rounded-full text-xs font-medium ' . $color . '">' . e($code ?: '-') . '</span>'
                    . '<div class="text-xs text-slate-500 mt-1">' . e($name) . '</div>';
            })
            ->addColumn('period', function ($row) {
                $ay  = $this->val($row, 'period.academic_year', optional($row->academicYear)->name);
                $sem = $this->val($row, 'period.semester', optional($row->semester)->name);

                return '<div>' . e($ay ?: '-') . '</div><div class="text-xs text-slate-500">Semester ' . e($sem ?: '-') . '</div>';
            })
            ->addColumn('points', function ($row) {
                $snap  = $this->snapshot($row);
                $total = $this->val($row, 'total_points');
                $limit = $this->val($row, 'sp.point', optional($row->spRule)->point);
                if ($total === null && !$snap) {
                    return '-';
                }

                $items = collect(data_get($snap, 'point_details.items', []));
                $shown = $items->take(3)->map(fn ($i) => e($i['label']) . ' ' . (int) $i['count'] . 'x')->implode(', ');
                $more  = $items->count() > 3 ? ' <span class="text-slate-400">+' . ($items->count() - 3) . '</span>' : '';

                return '<div class="font-medium">' . (int) $total . ($limit ? ' / ' . (int) $limit : '') . ' poin</div>'
                    . ($shown !== '' ? '<div class="text-xs text-slate-500">' . $shown . $more . '</div>' : '');
            })
            ->addColumn('issued_at', fn($row) => $row->issued_at ? Carbon::parse($row->issued_at)->format('d/m/Y') : '-')
            ->editColumn('letter_number', fn($row) => $row->letter_number
                ? e($row->letter_number)
                : '<span class="text-slate-400 italic">Belum diterbitkan</span>')
            ->addColumn('status', function ($row) {
                $map = [
                    'draft'        => ['Draf', 'bg-slate-200 text-slate-600'],
                    'published'    => ['Diterbitkan', 'bg-success/20 text-success'],
                    'acknowledged' => ['Diterima', 'bg-primary/20 text-primary'],
                    'revoked'      => ['Dicabut', 'bg-danger/20 text-danger'],
                ];
                [$label, $class] = $map[$row->status] ?? [ucfirst($row->status), 'bg-slate-200 text-slate-600'];

                return '<span class="px-2 py-1 rounded-full text-xs font-medium ' . $class . '">' . $label . '</span>';
            })
            ->addColumn('document_path', fn($row) => $row->document_path
                ? '<a href="' . Storage::url($row->document_path) . '" target="_blank" class="text-primary underline">Lihat</a>'
                : '-')

            // Pencarian (termasuk relasi); menggantikan global search bawaan Yajra
            ->filter(function ($query) {
                if ($key = request()->search['value'] ?? null) {
                    $query->where(function ($q) use ($key) {
                $q->orWhere('letter_number', 'ilike', '%' . $key . '%');
                $q->orWhere('reason_description', 'ilike', '%' . $key . '%');
                $q->orWhereHas('student', fn($w) => $w->where('name', 'ilike', '%' . $key . '%')->orWhere('nisn', 'ilike', '%' . $key . '%'));
                $q->orWhereHas('spRule', fn($w) => $w->where('name', 'ilike', '%' . $key . '%'));
                // snapshot: kelas, wali kelas, nama siswa saat surat dibuat
                SnapshotQuery::orLike($q, 'edu_student_sp_letters.snapshot', ['student.name', 'student.nisn', 'student.class', 'student.homeroom_teacher'], $key);
                    });
                }
            })
            ->addColumn('created_at', function ($row) {
                return GlobalConfigDatatable::formatCreatedAt($row->created_at);
            })

            // ORDER COLUMNS
            ->orderColumn('letter_number', 'edu_student_sp_letters.letter_number $1')
            ->orderColumn('issued_at', 'edu_student_sp_letters.issued_at $1')
            ->orderColumn('status', 'edu_student_sp_letters.status $1')
            ->orderColumn('created_at', 'edu_student_sp_letters.created_at $1')

            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(StudentSpLetter $model): QueryBuilder
    {
        $query = $model->query()->with(['student', 'spRule', 'academicYear', 'semester']);

        // Tahun ajaran, semester, dan aturan SP: kolom surat (sama dengan period / sp di snapshot saat dibuat)
        foreach (['academic_year_id', 'semester_id', 'sp_rule_id'] as $field) {
            if (request()->filled($field)) {
                $query->where('edu_student_sp_letters.' . $field, request($field));
            }
        }

        // Kelas: dari snapshot (kelas siswa saat surat dibuat)
        SnapshotQuery::whereEquals($query, 'edu_student_sp_letters.snapshot', 'student.class', request('class'));

        return $query;
    }

    /** Snapshot surat (array), di-cache per baris. Surat lama tanpa snapshot -> []. */
    protected function snapshot($row): array
    {
        return $this->snapshots[$row->id] ??= (function () use ($row) {
            $s = is_array($row->snapshot) ? $row->snapshot : json_decode((string) $row->snapshot, true);
            if (is_string($s)) {
                $s = json_decode($s, true);   // snapshot lama bisa ter-encode dua kali
            }

            return is_array($s) ? $s : [];
        })();
    }

    /** Nilai dari snapshot; kosong -> cadangan. */
    protected function val($row, string $path, $fallback = null)
    {
        $v = data_get($this->snapshot($row), $path);

        return ($v === null || $v === '') ? $fallback : $v;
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
                    d.sp_rule_id = $("#filter-sp").val();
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
            Column::make('letter_number')->title('Nomor Surat'),
            Column::computed('student')->title('Siswa'),
            Column::computed('class')->title('Kelas'),
            Column::computed('spRule')->title('SP'),
            Column::computed('period')->title('Periode'),
            Column::computed('points')->title('Poin & Rincian'),
            Column::make('issued_at')->title('Terbit'),
            Column::make('status')->title('Status'),
            Column::computed('document_path')->title('Dokumen'),
            Column::make('created_at'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'StudentSpLetter_' . date('YmdHis');
    }
}
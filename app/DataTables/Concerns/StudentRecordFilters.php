<?php

namespace App\DataTables\Concerns;

/**
 * Filter daftar prestasi & pelanggaran siswa (student-achievement, record-student-achievement,
 * student-violation, record-student-violation). Berdasarkan data tabel (bukan snapshot):
 *   academic_year_id, semester_id, category_id -> kolom pada tabel itu sendiri
 *   class_id                                  -> kelas siswa saat dicatat (classroom_id -> std_student_classrooms.class_id)
 * Parameter dibaca dari request; nilai kosong diabaikan.
 */
trait StudentRecordFilters
{
    protected function applyRecordFilters($query, string $table)
    {
        foreach (['academic_year_id', 'semester_id', 'category_id'] as $field) {
            if (request()->filled($field)) {
                $query->where($table . '.' . $field, request($field));
            }
        }

        if (request()->filled('class_id')) {
            $classId = request('class_id');
            $query->whereIn($table . '.classroom_id', function ($sub) use ($classId) {
                $sub->select('id')->from('std_student_classrooms')
                    ->where('class_id', $classId)
                    ->whereNull('deleted_at');
            });
        }

        return $query;
    }

    /** Jumlah per status untuk badge tab, mengikuti filter yang aktif (status tab tidak ikut difilter). */
    protected function filteredStatusCounts(string $modelClass, bool $ownOnly = false): array
    {
        $table = (new $modelClass)->getTable();
        $query = $modelClass::query();

        $this->applyRecordFilters($query, $table);

        if ($ownOnly) {
            $query->where($table . '.created_by', auth()->id());
        }

        return $query->selectRaw($table . '.status as status, COUNT(*) as total')
            ->groupBy($table . '.status')
            ->pluck('total', 'status')
            ->all();
    }

    /** Fungsi JS ajax.data: status tab + nilai semua filter pada halaman. */
    protected function filterAjaxData(): string
    {
        return 'function(d) {
            d.status = window.vStatus || "all";
            d.academic_year_id = $("#filter-academic-year").val();
            d.semester_id = $("#filter-semester").val();
            d.class_id = $("#filter-class").val();
            d.category_id = $("#filter-category").val();
        }';
    }
}

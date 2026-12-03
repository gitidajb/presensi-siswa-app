<?php

namespace App\Services\Std;

use App\Helpers\ResponderHelper;
use App\Models\Std\StdClass;
use App\Models\Std\Student;
use App\Models\Sys\Semester;
use Illuminate\Support\Facades\DB;

class PromotionServices
{
    use ResponderHelper;

    protected $modelStudent;

    public function __construct()
    {
        $this->modelStudent = new Student();
    }

    /**
     * Return students for a given class id
     */
    public function studentsByClass($classId)
    {
        if (!$classId) {
            return $this->responseFailed('Class id is required', 422);
        }

        $data = $this->modelStudent
            ->whereHas('classRoomLatest', function ($query) use ($classId) {
                $query->where('class_id', $classId);
            })
            ->where('status', '!=', 'Lulus')
            ->with('classRoomLatest.class')
            ->orderBy('name', 'asc')
            ->get();

        return $this->responseSuccess(200, 'Success', $data);
    }

    /**
     * Promote students to target class
     * Request should contain:
     * - student_ids: array of student IDs
     * - target_class_id: integer
     */
    public function promote($request)
    {
        $studentIds = $request->student_ids ?? [];
        $targetClassId = $request->target_class_id ?? null;

        if (empty($studentIds) || !$targetClassId) {
            return $this->responseFailed('student_ids and target_class_id are required', 422);
        }

        try {
            DB::beginTransaction();

            $students = $this->modelStudent
                ->whereIn('id', $studentIds)
                ->get();

            $class = StdClass::findOrFail($targetClassId);

            $semester_id = Semester::where('status', 'Active')->first()->id;
            $academic_year_id = Semester::where('status', 'Active')->first()->id;

            foreach ($students as $student) {
                $student->classRooms()->create([
                    'class_id' => $class->id,
                    'school_institution_id' => $class->school_institution_id,
                    'academic_year_id' => $academic_year_id,
                    'semester_id' => $semester_id,
                ]);
            }

            DB::commit();

            return $this->responseSuccess(200, 'Success', [
                'updated' => $students->count(),
                'created' => $students->count(),
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            return $this->responseFailed($th->getMessage(), 500);
        }
    }
}

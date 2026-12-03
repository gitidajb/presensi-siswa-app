<?php

namespace App\Http\Controllers\Std;

use App\DataTables\Std\StudentDataTable;
use App\DataTables\Std\SiswaSummaryDataTable;
use App\Http\Requests\Std\StudentRequest;
use App\Imports\ImportExcels;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\Controller;
use App\Services\Std\ClassesServices;
use App\Services\Std\StudentServices;
use App\Models\Ppdb\Jurusan;
use App\Models\Std\StdClass;
use App\Models\Sys\AcademicYear;
use App\Models\Sys\Boarding;
use App\Models\Sys\Semester;

class StudentController extends Controller
{
    protected $serviceSiswa;
    protected $serviceKelas;
    protected $viewDir = 'pages.std.student.';
    protected $route = 'std.student';
    protected $title = 'Siswa';

    public function __construct()
    {
        $this->serviceSiswa = new StudentServices();
        $this->serviceKelas = new ClassesServices();
    }
    /**
     * Display a listing of the resource.
     */
    public function index(StudentDataTable $dataTable, Request $request)
    {
        
        $data['kelas']  = $this->serviceKelas->index();
        $data['academicYears'] = AcademicYear::orderByDesc('id')->get();
        $data['semesters'] = Semester::orderByDesc('id')->get();
        $data['classes'] = StdClass::orderBy('name')->get();
        $data['statuses'] = ['Aktif', 'Non Aktif', 'Mutasi'];
        // pilihan asrama di form siswa (tab Asrama); asrama nonaktif tetap ikut agar data lama tidak hilang saat diedit
        $data['boardings'] = Boarding::orderByDesc('is_active')->orderBy('name')->get(['id', 'code', 'name', 'type', 'capacity', 'is_active']);
        // pilihan jurusan di form siswa (sys_majors); jurusan nonaktif tetap ikut agar data lama tidak hilang saat diedit
        $data['jurusans'] = Jurusan::orderByDesc('is_active')->orderBy('name')->get(['id', 'code', 'name', 'is_active']);
        $data['title'] = $this->title;
        $data['route'] = $this->route;
        $data['viewDir'] = $this->viewDir;
        return $dataTable->render($this->viewDir.'index', $data);
    }


    public function getUsers(Request $request)
    {
        if ($request->ajax()) {

            $query = User::query();

            if ($key = $request->name) {
                $query->with(['company' => function($subQuery) use ($key) {
                    $subQuery->where('name', 'ilike', '%' . $key . '%');
                }]);
            }

            return DataTables::of($query)
                ->addIndexColumn() // Adds an index column
                ->addColumn('action', function ($row) {
                    // Add custom action buttons
                    return '<a href="/users/edit/' . $row->id . '" class="btn btn-primary btn-sm">Edit</a>
                            <a href="/users/delete/' . $row->id . '" class="btn btn-danger btn-sm">Delete</a>';
                })
                ->rawColumns(['action']) // Allow raw HTML in the 'action' column
                ->make(true);
        }
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(StudentRequest $request)
    {
        return $this->serviceSiswa->store($request);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, string $id)
    {
        // modal detail mengirim filter tahun akademik, semester & kelas (bisa lebih dari satu) dari dropdown di header modal.
        // Tanpa parameter 'custom' => default tahun akademik aktif, semester aktif & kelas terakhir siswa.
        // Form edit tidak mengirimnya.
        return $this->serviceSiswa->edit($id, $request->only(['academic_year_id', 'semester_id', 'class_id', 'custom', 'only', 'history_page', 'history_per_page']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StudentRequest $request, string $id)
    {
        return $this->serviceSiswa->update($request ,$id);
    }

     /**
     * updateCode the specified resource in storage.
     */
    public function updateCode(Request $request, string $id)
    {
        return $this->serviceSiswa->updateCode($request ,$id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->serviceSiswa->destroy($id);
    }




    function import(StudentRequest $request)
    {
        $excel = Excel::toArray(new ImportExcels, $request->file('file'));
        return $this->serviceSiswa->import($excel);
    }

    function resend(StudentRequest $request) 
    {
        return $this->serviceSiswa->resend($request);    
    }
}
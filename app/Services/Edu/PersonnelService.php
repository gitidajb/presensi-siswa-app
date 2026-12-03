<?php

namespace App\Services\Edu;

use App\Helpers\ResponderHelper;
use App\Models\Core\Person;
use App\Models\Edu\Personnel;
use App\Models\Sys\Role as SysRole;
use App\Models\User;
use App\Services\Core\ImageUploadService;
use App\Support\Rbac;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class PersonnelService
{
    use ResponderHelper;

    protected $model;
    protected $modelPerson;
    protected ImageUploadService $files;

    /** Folder bukti prestasi (di disk media / Google Drive) & sisi terpanjang maksimal foto (piksel). */
    protected const EVIDENCE_DIR      = 'personnel/avatar';
    protected const EVIDENCE_MAX_SIDE = 1280;

    public function __construct()
    {
        $this->model = new Personnel();
        $this->modelPerson = new Person();
        $this->files = app(ImageUploadService::class);
    }

    /** Foto diperkecil + dikompres, PDF diunggah apa adanya; disimpan di disk media (MEDIA_DISK). */
    protected function uploadAvatar($file): string
    {
        return $this->files->upload($file, self::EVIDENCE_DIR, self::EVIDENCE_MAX_SIDE);
    }
    
    /**
     * Hapus bukti lama hanya bila tidak lagi dirujuk riwayat status.
     * Riwayat status menyimpan path bukti yang sama (jejak audit), jadi file itu tidak boleh hilang.
     */
    protected function deleteAvatarIfUnused(?string $path): void
    {
        if ($path && !Personnel::where('avatar', $path)->exists()) {
            $this->files->delete($path);
        }
    }
    // ------------------------------------------------------------------
    // Akun login & role
    // ------------------------------------------------------------------

    /** Role yang boleh dipilih user login pada form akun. */
    public function accountRoles()
    {
        return SysRole::query()
            ->when(!Rbac::isSuper(auth()->user()), fn ($q) => $q->where(function ($w) {
                $w->whereNull('is_main')->orWhere('is_main', 0);
            }))
            ->orderBy('name')
            ->get(['id', 'name', 'is_main']);
    }

    /** Ringkasan hak akses sebuah role untuk preview di form (tanpa mengubah apa pun). */
    public function rolePermissions($roleId): array
    {
        $role = SysRole::query()->findOrFail($roleId);

        if ($role->is_main && !Rbac::isSuper(auth()->user())) {
            abort(403, 'Role utama tidak dapat dilihat.');
        }

        $base = [
            'id'       => $role->id,
            'role'     => $role->name,
            'super'    => (bool) $role->is_main,
            'can_edit' => Rbac::can('edit', 'sys.roles'),
        ];

        if ($role->is_main) {
            return $base + ['total' => 0, 'groups' => []];
        }

        Rbac::syncPermissions();
        $granted = Rbac::syncRole($role)->permissions()->pluck('name')->flip();

        $groups = [];
        $total  = 0;
        foreach (Rbac::grouped() as $group => $leaves) {
            $items = [];
            foreach ($leaves as $leaf) {
                $actions = [];
                $any     = false;
                foreach ($leaf['actions'] as $action) {
                    $on = $granted->has($leaf['route'] . '.' . $action);
                    $any = $any || $on;
                    $total += $on ? 1 : 0;
                    $actions[] = ['key' => $action, 'on' => $on];
                }
                if ($any) {
                    $items[] = ['label' => $leaf['label'], 'actions' => $actions];
                }
            }
            if ($items) {
                $groups[] = ['group' => $group, 'items' => $items];
            }
        }

        return $base + ['total' => $total, 'groups' => $groups];
    }

    /**
     * Buat / ubah akun login untuk personnel. Role spatie ikut tersinkron lewat event saved pada model User.
     * - Switch aktif   : buat akun baru atau perbarui akun yang sudah tertaut.
     * - Switch nonaktif: akun yang sudah ada dinonaktifkan (tidak dihapus).
     * Diabaikan bila user login tidak berhak mengubah modul Users.
     */
    protected function syncAccount(Personnel $personnel, $request): void
    {
        if (!Rbac::can('edit', 'sys.users')) {
            return;
        }

        $user = User::query()->where('personnel_id', $personnel->id)->first();

        // Akun utama hanya boleh diubah super admin; akun sendiri tidak boleh dikunci
        if ($user) {
            $mainUser = SysRole::withoutGlobalScopes()->whereKey($user->role_id)->where('is_main', true)->exists();
            if (($mainUser && !Rbac::isSuper(auth()->user())) || (int) $user->id === (int) auth()->id()) {
                if ((int) $user->id === (int) auth()->id() && $request->boolean('create_account')) {
                    // akun sendiri: hanya username & password yang boleh diubah, bukan role/status
                    $this->saveAccount($user, $personnel, $request, false);
                }
                return;
            }
        }

        if (!$request->boolean('create_account')) {
            if ($user) {
                $user->update(['status' => 'inactive']);
            }
            return;
        }

        $this->saveAccount($user ?: new User(), $personnel, $request, true);
    }

    protected function saveAccount(User $user, Personnel $personnel, $request, bool $withRoleStatus): void
    {
        $isNew = !$user->exists;

        $payload = [
            'username'     => $request->account_username,
            'email'        => $personnel->email,
            'phone_number' => $personnel->phone_number ?: null,
            'gender'       => $personnel->gender === 'P' ? 'female' : 'male',
            'personnel_id' => $personnel->id,
        ];

        if ($request->filled('account_password')) {
            $payload['password'] = bcrypt($request->account_password);
        }

        if ($withRoleStatus) {
            $payload['role_id'] = $request->account_role_id;
            $payload['status']  = $request->account_status ?: 'active';
        }

        if ($isNew) {
            $payload['avatar'] = $personnel->avatar ?: 'avatar/user.png';
            $payload['school_institution_id'] = session('lembaga')['id'] ?? auth()->user()?->school_institution_id ?? 1;
        }

        $user->fill($payload)->save();
    }

    public function ajax($request)
    {
        $query = $this->model
            ->where('is_active', true)
            ->orderBy('name', 'asc');
        
        if ($request->has('param') && $request->has('value')) {
            if ($request->param == 'subject_id') {
                $query->whereHas('subjects', function ($q) use ($request) {
                    $q->where('subject_id', $request->value);
                });
            }
        }
        return $query->get();
    }

    public function all()
    {
        return $this->model
            ->where('school_institution_id', auth()->user()->school_institution_id)
            ->where('is_active', true)
            ->orderBy('full_name', 'asc')
            ->get();
    }

    public function findOrFail($id)
    {
        return $this->model->findOrFail($id);
    }

    public function generatePersonnelCode($schoolInstitutionId)
    {
        $lastPersonnel = $this->modelPerson
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$lastPersonnel) {
            return '00000000001';
        }
        $lastCode = (int) $lastPersonnel->code;
        $newCode = str_pad($lastCode + 1, 11, '0', STR_PAD_LEFT);
        return $newCode;


    }

    public function store($request)
    {
        try {
            DB::beginTransaction();
            $payload = $this->model->rawPayloadInsert($request);
            if ($request->hasFile('avatar')) {
                $newAvatar = $this->uploadAvatar($request->file('avatar'));
                $payload['avatar'] = $newAvatar;
            }
            $create = $this->model->create($payload);

            $payloadDivisions = [];
            foreach ($request->division as $division) {
                $payloadDivisions[] = [
                    'role_id' => $division,
                    'personnel_id' => $create->id,
                    'school_institution_id' => lembaga()->id,
                ];
            }

            $create->divisions()->createMany($payloadDivisions);

            $payloadSubjects = [];
            if (!empty($request->subjects)) {
                foreach ($request->subjects as $subject) {
                    $payloadSubjects[] = [
                        'subject_id' => $subject,
                        'personnel_id' => $create->id,
                        'school_institution_id' => lembaga()->id,
                    ];
                }
            }

            $create->subjects()->createMany($payloadSubjects);

            $create->code()->updateOrCreate([
                'school_institution_id' => lembaga()->id,
                'referenceable_id'  => $create->id,
                'referenceable_type' => 'App\Models\Edu\Personnel',
            ],[
                'code' => $request->value ?? $this->generatePersonnelCode(lembaga()->id),
                'status'    => 'active'
            ]);

            $this->syncAccount($create, $request);

            DB::commit();
            return $this->responseSuccess(200, 'Personnel berhasil ditambahkan', $create);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    public function show($id)
    {
        try {
            $personnel = $this->model->with('divisions', 'subjects')->findOrFail($id);

            // Akun login (tanpa password) hanya dikirim ke user yang berhak mengelola akun
            if (Rbac::can('view', 'sys.users')) {
                $acc = User::query()->where('personnel_id', $personnel->id)->first();
                $personnel->setAttribute('account', $acc ? [
                    'id'       => $acc->id,
                    'username' => $acc->username,
                    'role_id'  => $acc->role_id,
                    'status'   => $acc->status,
                ] : null);
            }

            return $personnel;
        } catch (\Throwable $th) {
            return back()->with('error', $th->getMessage());
        }
    }

    public function update($request, $id)
    {
        try {
            DB::beginTransaction();
            $personnel = $this->model->findOrFail($id);
            $payload = $this->model->rawPayloadUpdate($request, $personnel);
            $oldAvatar = null;
            if ($request->hasFile('avatar')) {
                $oldAvatar = $personnel->avatar_url;
                $newAvatar = $this->uploadAvatar($request->file('avatar'));
                $payload['avatar'] = $newAvatar;
            }
            $personnel->update($payload);

            $payloadDivisions = [];
            $personnel->divisions()->delete();
            foreach ($request->division as $division) {
                $payloadDivisions[] = [
                    'role_id' => $division,
                    'personnel_id' => $personnel->id,
                    'school_institution_id' => lembaga()->id,
                ];
            }

            $payloadSubjects = [];
            $personnel->subjects()->delete();
            foreach ($request->subjects as $subject) {
                $payloadSubjects[] = [
                    'subject_id' => $subject,
                    'personnel_id' => $personnel->id,
                    'school_institution_id' => lembaga()->id,
                ];
            }

            $personnel->divisions()->createMany($payloadDivisions);
            $personnel->subjects()->createMany($payloadSubjects);

            $this->syncAccount($personnel, $request);

            $this->deleteAvatarIfUnused($oldAvatar);

            DB::commit();
            return $this->responseSuccess(200, 'Personnel berhasil diupdate', $personnel);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function updateCode($request, $id) 
    {
        try {
            DB::beginTransaction();

            $find = $this->model->find($id);

            $find->code()->updateOrCreate([
                'school_institution_id' => lembaga()->id,
                'referenceable_id'  => $find->id,
                'referenceable_type' => 'App\Models\Edu\Personnel',
            ],[
                'code' => $request->value,
                'status'    => 'active'
            ]);
            DB::commit();
            return $request->value;
        } catch (\Throwable $th) {
            return $this->responseFailed('Gagal', 401, $request->value);
        }    
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $personnel = $this->model->find($id);
            if (!$personnel) {
                DB::rollBack();
                return $this->responseFailed('Data guru/staff tidak ditemukan.', 404);
            }

            $avatar = $personnel->avatar_url;

            // Akun login ikut dinonaktifkan agar tidak bisa masuk lagi (data akun tidak dihapus)
            User::query()->where('personnel_id', $personnel->id)
                ->where('id', '!=', auth()->id())
                ->update(['status' => 'inactive']);

            // Soft delete: deleted_by diisi lewat hook deleting pada model Personnel.
            $personnel->delete();

            DB::commit();

            return $this->responseSuccess(200, 'Personnel berhasil dihapus', $personnel);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    public function datatable()
    {
        $query = $this->model
            ->where('school_institution_id', auth()->user()->school_institution_id)
            ->select(['id', 'nip', 'full_name', 'email', 'phone_number', 'position', 'department', 'status', 'hire_date', 'is_active']);

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('action', function ($row) {
                $btn = '<div class="btn-group btn-group-sm" role="group">';
                $btn .= '<a href="' . route('personnel.edit', $row->id) . '" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Edit</a>';
                $btn .= '<form action="' . route('personnel.destroy', $row->id) . '" method="POST" style="display:inline;">' . csrf_field() . method_field('DELETE');
                $btn .= '<button type="submit" class="btn btn-danger btn-sm" onclick="return confirm(\'Apakah Anda yakin?\')"><i class="fas fa-trash"></i> Hapus</button>';
                $btn .= '</form></div>';
                return $btn;
            })
            ->editColumn('hire_date', function ($row) {
                return $row->hire_date ? $row->hire_date->format('d-m-Y') : '-';
            })
            ->editColumn('is_active', function ($row) {
                return $row->is_active ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>';
            })
            ->rawColumns(['action', 'is_active'])
            ->toJson();
    }
}
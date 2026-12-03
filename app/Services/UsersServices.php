<?php
namespace App\Services;

use App\Helpers\ResponderHelper;
use App\Models\LogActivity;
use App\Models\LogActivityViews;
use App\Models\RoomProblems;
use App\Models\User;
use App\Services\Core\ImageUploadService;
use App\Support\Rbac;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UsersServices
{
    use ResponderHelper;

    /** Folder foto user di disk media */
    protected const AVATAR_DIR = 'users/avatar';

    /** Foto user: sisi terpanjang 1280px ('photo'), dikejar <= 1 MB (klien sudah crop & resize lebih dulu) */
    protected const AVATAR_TARGET_KB = 1024;

    protected $modelUsers;
    public function __construct()
    {
        $this->modelUsers = new User();
    }

    function index() 
    {
        $data = $this->modelUsers->with(['role', 'personnel'])->orderBy('id', 'asc');
        if (request()->column && request()->value) {
            $data->where(request()->column, request()->value);
        }
        return $data->get();
    }

    function store($request)
    {
        $photos    = app(ImageUploadService::class);
        $newAvatar = null;

        try {
            DB::beginTransaction();

            $payload = $this->modelUsers->rawPayloadInsert($request);

            if ($request->hasFile('avatar')) {
                $newAvatar         = $photos->upload($request->file('avatar'), self::AVATAR_DIR, 'photo', self::AVATAR_TARGET_KB);
                $payload['avatar'] = $newAvatar;
            }

            $insert = $this->modelUsers->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            $photos->delete($newAvatar);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    function edit($id)
    {
        // avatar_url dikirim ke form edit agar preview mengikuti disk media (lokal / Google Drive)
        return $this->modelUsers->findOrFail($id)->append('avatar_url');
    }

    function update($request, $id)
    {
        $photos    = app(ImageUploadService::class);
        $newAvatar = null;
        $oldAvatar = null;

        try {
            DB::beginTransaction();

            $find = $this->modelUsers->findOrFail($id);

            // Hanya super admin yang boleh mengubah user ber-role utama
            if ($this->isMainUser($find) && !Rbac::isSuper(auth()->user())) {
                DB::rollBack();
                return $this->responseFailed('Anda tidak diizinkan mengubah user dengan role utama.', 403);
            }

            $payload = $this->modelUsers->rawPayloadUpdate($request, $find);

            // Cegah mengunci diri sendiri: role & status akun sendiri tidak bisa diubah
            if ((int) $find->id === (int) auth()->id()) {
                $payload['role_id'] = $find->role_id;
                $payload['status']  = $find->status;
            }

            if ($request->hasFile('avatar')) {
                $oldAvatar         = $find->avatar;
                $newAvatar         = $photos->upload($request->file('avatar'), self::AVATAR_DIR, 'photo', self::AVATAR_TARGET_KB);
                $payload['avatar'] = $newAvatar;
            }

            $find->update($payload);
            DB::commit();

            // foto lama baru dihapus setelah data tersimpan (foto bawaan tidak pernah dihapus),
            // dan hanya bila tidak dipakai record lain (akun yang dibuat dari guru/staff berbagi file foto dengan personnel)
            if ($oldAvatar && !$this->avatarInUse($oldAvatar, (int) $find->id)) {
                $photos->delete($oldAvatar);
            }

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            $photos->delete($newAvatar);
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    /** Apakah file foto masih dipakai user lain atau guru/staff (termasuk yang terhapus). */
    protected function avatarInUse(string $path, int $exceptUserId): bool
    {
        return User::withoutGlobalScopes()->withTrashed()->where('avatar', $path)->where('id', '!=', $exceptUserId)->exists()
            || \App\Models\Edu\Personnel::withoutGlobalScopes()->withTrashed()->where('avatar', $path)->exists();
    }

    function destroy($id)
    {
        try {
            $find = $this->modelUsers->findOrFail($id);

            if ((int) $find->id === (int) auth()->id()) {
                return $this->responseFailed('Anda tidak dapat menghapus akun sendiri.', 422);
            }
            if ($this->isMainUser($find)) {
                return $this->responseFailed('User dengan role utama tidak dapat dihapus.', 422);
            }

            $find->delete();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    protected function isMainUser($user): bool
    {
        return (bool) \App\Models\Sys\Role::withoutGlobalScopes()
            ->whereKey($user->role_id)
            ->where('is_main', true)
            ->exists();
    }

    /**
     * Update profile milik user yang sedang login.
     * Hanya field aman yang boleh diubah (role/status/lembaga tidak disentuh).
     */
    function updateProfile($request)
    {
        $photos    = app(ImageUploadService::class);
        $newAvatar = null;

        try {
            DB::beginTransaction();

            $user = $this->modelUsers->findOrFail(auth()->id());

            $payload = [
                'username'     => $request->username,
                'email'        => $request->email,
                'phone_number' => $request->phone_number ?: null,
                'gender'       => $request->gender,
            ];

            $oldAvatar = null;
            if ($request->hasFile('avatar')) {
                $oldAvatar         = $user->avatar;
                // foto diperkecil (rasio tetap) dan disimpan di disk media (MEDIA_DISK: lokal / Google Drive / S3)
                $newAvatar         = $photos->upload($request->file('avatar'), 'users/avatar', 'avatar');
                $payload['avatar'] = $newAvatar;
            }

            $user->update($payload);
            DB::commit();

            // Hapus foto lama hanya bila hasil upload user (bukan avatar default)
            // delete() sudah mengabaikan avatar bawaan; mendukung path lokal maupun "gdrive:<id>"
            if ($oldAvatar) {
                $photos->delete($oldAvatar);
            }

            return $this->responseSuccess(200, 'Profile berhasil diperbarui.', [
                'username'   => $user->username,
                'email'      => $user->email,
                'avatar_url' => $user->avatar_url,
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            $photos->delete($newAvatar);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    /**
     * Ganti password user yang sedang login.
     * Validasi (password lama, minimal 8, konfirmasi) ada di ChangePasswordRequest.
     */
    function changePassword($request)
    {
        try {
            $user = $this->modelUsers->findOrFail(auth()->id());

            $user->update([
                'password'       => Hash::make($request->new_password),
                // token "remember me" lama ikut tidak berlaku
                'remember_token' => Str::random(60),
            ]);

            return $this->responseSuccess(200, 'Password berhasil diubah.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 500);
        }
    }
}
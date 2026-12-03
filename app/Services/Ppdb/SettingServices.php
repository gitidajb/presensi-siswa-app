<?php

namespace App\Services\Ppdb;

use App\Helpers\ResponderHelper;
use App\Models\Ppdb\Setting;
use Illuminate\Support\Facades\DB;
use App\Services\Core\ImageUploadService;

class SettingServices
{
    use ResponderHelper;

    protected $model;
    protected ImageUploadService $files;

    public function __construct()
    {
        $this->model = new Setting();
        $this->files = app(ImageUploadService::class);
    }

    function index()
    {
        return $this->model->all();
    }

    function store($request)
    {
        $newFile = null;

        try {
            DB::beginTransaction();

            $value = $request->input('value');
            if ($request->hasFile('file')) {
                // foto diperkecil + dikompres, PDF diunggah apa adanya; disimpan di disk media (MEDIA_DISK)
                $newFile = $this->files->upload($request->file('file'), Setting::UPLOAD_DIR, Setting::IMAGE_MAX_SIDE);
                $value = $newFile;
            }

            $insert = $this->model->create([
                'school_institution_id' => lembaga()->id,
                'key' => $request->key,
                'value' => $value,
            ]);

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->files->delete($newFile);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function edit($id)
    {
        $find = $this->model->find($id);

        if ($find) {
            // untuk pratinjau foto di form edit
            $find->setAttribute('value_url', Setting::resolveUrl($find->value));
            $find->setAttribute('is_image', Setting::isImageKey($find->key) && Setting::isUploaded($find->value) || preg_match('/\.(jpe?g|png|webp)$/i', (string) $find->value) === 1);
        }

        return $find;
    }

    function update($request, $id)
    {
        $newFile = null;

        try {
            DB::beginTransaction();

            $find = $this->model->findOrFail($id);
            $oldValue = $find->value;

            $value = $request->has('value') ? $request->input('value') : $find->value;
            if ($request->hasFile('file')) {
                // foto diperkecil + dikompres, PDF diunggah apa adanya; disimpan di disk media (MEDIA_DISK)
                $newFile = $this->files->upload($request->file('file'), Setting::UPLOAD_DIR, Setting::IMAGE_MAX_SIDE);
                $value = $newFile;
            }

            $find->update([
                'key' => $request->key,
                'value' => $value,
            ]);

            DB::commit();

            // hapus file lama bila diganti / nilainya diubah ke yang lain
            if ($oldValue !== $value) {
                $this->deleteUploaded($oldValue);
            }

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->files->delete($newFile);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function destroy($id)
    {
        $find = $this->model->find($id);

        if (!$find) {
            return $this->responseFailed('Pengaturan tidak ditemukan.', 404);
        }

        $value = $find->value;
        $find->delete();
        $this->deleteUploaded($value);

        return $this->responseSuccess(200, 'Success.', $find);
    }

    /** Hapus file hanya jika berasal dari upload pengaturan (bukan URL / aset bawaan). Mendukung path lokal & "gdrive:<id>". */
    protected function deleteUploaded(?string $value): void
    {
        if ($value && Setting::isUploaded($value)) {
            $this->files->delete($value);
        }
    }
}
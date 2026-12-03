<?php

namespace App\Services\Portal;

use App\Helpers\ResponderHelper;
use App\Models\Portal\News;
use App\Models\Portal\NewsCategory;
use App\Models\Portal\Comment;
use App\Models\Portal\Menu;
use Illuminate\Support\Facades\DB;
use App\Services\Core\ImageUploadService;

class NewsServices
{
    use ResponderHelper;

    protected $modelNews;
    protected $modelNewsCategory;
    protected $modelNewsComment;
    public function __construct()
    {
        $this->modelNews = new News();
        $this->modelNewsCategory = new NewsCategory();
        $this->modelNewsComment = new Comment();
    }

    function index()
    {
        $query = $this->modelNews->where('is_published', true)->whereNull('parent_id')->get();
        foreach ($query as $key => &$child) {
            $child->children = $this->getCategoryChildren($child->id);
        }
        return $query;
    }

    function findByCarousel()
    {
        return $this->modelNews->orderBy('id', 'desc')->with('kategoris.menu')->where('is_carousel', true)->where('is_published', true)->get();
    }

    function news()
    {
        return $this->modelNews->orderBy('id', 'desc')->with('kategoris.menu')->where('is_published', true)->limit(7)->get();
    }

    function last($news, $limit)
    {
        return $this->modelNews->orderBy('id', 'desc')
            ->whereNotIn('id', [$news->id])
            ->with('kategoris.menu')
            ->where('is_published', true)
            ->limit($limit)
            ->get();
    }

    function related($news, $limit)
    {
        $menu_id = $news->kategoris->first()->portal_menu_id;
        return $this->modelNews->orderBy('id', 'desc')
            ->with('kategoris.menu')->where('is_published', true)
            ->whereNotIn('id', [$news->id])
            ->whereHas('kategoris', function ($query) use ($menu_id) {
                return $query->where('portal_menu_id', $menu_id);
            })
            ->limit($limit)
            ->get();
    }

    function all()
    {
        return $this->modelNews->orderBy('id', 'desc')->with('kategoris.menu')->where('is_published', true)->get();
    }

    function findByMenu($id)
    {
        return $this->modelNews
            ->where('is_published', true)
            ->whereHas('kategoris', function ($query) use ($id) {
                return $query->where('portal_menu_id', $id);
            })
            ->get();
    }

    function findBySlug($slug)
    {
        return $this->modelNews->where('slug', $slug)->where('is_published', true)->first();
    }

    private function getCategoryChildren($parentId)
    {
        $categories = Menu::orderBy('sort_order', 'asc')->where('parent_id', $parentId)->get();
        foreach ($categories as &$category) {
            $category->children = $this->getCategoryChildren($category->id);
        }
        return $categories;
    }

    function edit($id)
    {
        return $this->modelNews->with('kategoris.menu', 'tags')->find($id);
    }

    function comment($request, $id)
    {
        try {
            DB::beginTransaction();
            $payload = $this->modelNewsComment->rawPayloadInsert($request);
            if (auth()->check()) {
                $payload['name'] = auth()->user()->name;
                $payload['email'] = auth()->user()->email;
                $payload['user_id'] = auth()->user()->id;
            } else {
                if (session('guest')) {
                    $payload['name'] = session('guest')['name'];
                    $payload['email'] = session('guest')['email'];
                    $payload['user_id'] = null;
                } else {
                    session(['guest' => ['name' => request()->name, 'email' => request()->email]]);
                    $payload['name'] = request()->name ?? 'Anonim';
                    $payload['email'] = request()->email ?? 'anonim@mail.me';
                    $payload['user_id'] = null;
                }
            }

            $this->modelNewsComment->create($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.');
        } catch (\Throwable $th) {
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function update($request, $id)
    {
        $photos       = app(ImageUploadService::class);
        $newThumbnail = null;

        try {
            DB::beginTransaction();

            $find = $this->modelNews->findOrFail($id);

            // Payload update
            $payload = $this->modelNews->rawPayloadUpdate($request, $find);
            $payload['is_published'] = $request->published == 'on' ? 1 : 0;

            $oldThumbnail = null;
            if ($request->hasFile('thumbnail')) {
                $oldThumbnail         = $find->thumbnail;
                // foto diperkecil + dikompres (rasio tetap) dan disimpan di disk media (MEDIA_DISK: lokal / Google Drive / S3)
                $newThumbnail         = $photos->upload($request->file('thumbnail'), 'berita/thumbnail', 'thumbnail');
                $payload['thumbnail'] = $newThumbnail;
            }

            $find->kategoris()->delete();
            foreach ($request->portal_menu_id as $key => $value) {
                $kategori = [
                    'portal_menu_id'   => (int) $value,
                    'portal_news_id' => $find->id
                ];
                $find->kategoris()->create($kategori);
            }

            $find->tags()->delete();
            foreach ($request->tags as $key => $value) {
                $find->tags()->create([
                    'portal_news_id' => $find->id,
                    'portal_tag_id' => $value
                ]);
            }

            // update
            $find->update($payload);
            DB::commit();

            // Hapus thumbnail lama setelah data tersimpan; mendukung path lokal maupun "gdrive:<id>"
            if ($oldThumbnail) {
                $photos->delete($oldThumbnail);
            }

            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            $photos->delete($newThumbnail);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 401);
        }
    }

    function store($request)
    {
        $photos       = app(ImageUploadService::class);
        $newThumbnail = null;

        try {
            DB::beginTransaction();

            // Payload insert
            $payload = $this->modelNews->rawPayloadInsert($request);

            // foto diperkecil + dikompres (rasio tetap) dan disimpan di disk media (MEDIA_DISK: lokal / Google Drive / S3)
            $newThumbnail         = $photos->upload($request->file('thumbnail'), 'berita/thumbnail', 'thumbnail');
            $payload['thumbnail'] = $newThumbnail;

            $insert = $this->modelNews->create($payload);

            foreach ($request->portal_menu_id as $key => $value) {
                $kategori = [
                    'portal_menu_id'   => $value,
                    'portal_news_id' => $insert->id
                ];
                $this->modelNewsCategory->create($kategori);
            }

            if ($request->tags) {
                # code...
                foreach ($request->tags as $key => $value) {
                    $insert->tags()->create([
                        'portal_news_id' => $insert->id,
                        'portal_tag_id' => $value
                    ]);
                }
            }

            DB::commit();
            return $this->responseSuccess(200, 'Success.', $insert);
        } catch (\Throwable $th) {
            DB::rollBack();
            $photos->delete($newThumbnail);   // jangan tinggalkan file yatim bila simpan gagal
            return $this->responseFailed($th->getMessage(), 401);
        }
    }


    function destroy($id)
    {
        $find = $this->modelNews->find($id);
        $find->kategoris()->delete();
        $find->komentarsAll()->delete();
        $find->delete();
        return $this->responseSuccess(200, 'Success.', $find);
    }
}

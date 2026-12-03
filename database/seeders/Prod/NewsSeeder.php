<?php

namespace Database\Seeders\Prod;

use App\Models\Portal\News;
use App\Models\Portal\BeritaKategori;
use App\Models\Portal\BeritaTags;
use App\Models\Portal\NewsCategory;
use App\Models\Portal\Tags;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\Storage;

class NewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create('id_ID');


        $thumbnailList = [
            'public/news/news-700x435-1.jpg',
            'public/news/news-700x435-2.jpg',
            'public/news/news-700x435-3.jpg',
            'public/news/news-800x500-1.jpg',
            'public/news/news-800x500-2.jpg',
            'public/news/news-800x500-3.jpg'
        ];

        // $yt = public_path('logo/yt.png');
        // Storage::disk('public')->put('medsos/yt.png', file_get_contents($yt));

        foreach ($thumbnailList as $key => $value) {
            Storage::disk('public')->put('berita/' . basename($value), file_get_contents($value));
        }

        // Daftar portal_menu_id sesuai menu yang ada
        $menuIds = [
            1, // Beranda
            2, // Artikel
            3, // Profil
            4, // Visi dan Misi
            5, // Prestasi
            6, // Guru dan Staf
            7, // Fasilitas
            8, // Informasi
            9, // Agenda
            10 // Pengumuman
        ];

        $tags = ['Pendidikan', 'Sekolah', 'Guru', 'Siswa', 'Kurikulum', 'Ekstrakurikuler', 'Prestasi', 'Fasilitas', 'Teknologi', 'Inovasi'];

        foreach ($tags as $tag) {
            Tags::updateOrCreate([
                'name' => $tag
                ],[
                'slug' => Str::slug($tag),
                'color' => null,
                'created_by' => 1,
                'updated_by' => null,
                'deleted_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($menuIds as $menuId) {
            for ($i = 1; $i <= 6; $i++) {
                $title = $faker->sentence(6);
                $berita = News::create([
                    'slug' => Str::slug($title),
                    'title' => $title,
                    'content' => $faker->paragraphs(6, true),
                    'thumbnail' => 'berita/' . basename($thumbnailList[array_rand($thumbnailList)]),
                    'description' => $faker->text(200),
                    'is_published' => 1,
                    'is_carousel' => $faker->boolean(20) ? 1 : 0, // 20% jadi carousel
                    'created_by' => 1,
                    'updated_by' => null,
                    'deleted_by' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // pastikan $berita adalah model, bukan builder
                NewsCategory::create([
                    'portal_menu_id' => $menuId,
                    'portal_news_id' => $berita->id,
                    'created_by' => 1,
                    'updated_by' => null,
                    'deleted_by' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }


    }
}

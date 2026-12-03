<?php

namespace Database\Seeders\Prod;

use App\Models\Portal\AlumniStories;
use App\Models\Portal\SocialMedia;
use App\Models\Portal\Menu;
use App\Models\Portal\Sections;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PortalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menus = [
            [
                'id'            => '1',
                'name'          => 'Beranda',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-warehouse"><path d="M22 8.35V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8.35A2 2 0 0 1 3.26 6.5l8-3.2a2 2 0 0 1 1.48 0l8 3.2A2 2 0 0 1 22 8.35Z"/><path d="M6 18h12"/><path d="M6 14h12"/><rect width="12" height="12" x="6" y="10"/></svg>',
                'url'           => '',
                'parent_id'     => null,
                'sort_order'    => '1',
                'is_active'     => '1',
            ],
            [
                'id'            => '2',
                'name'          => 'Artikel',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-newspaper"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
                'url'           => '',
                'parent_id'     => null,
                'sort_order'    => '2',
                'is_active'     => '1',
            ],
            [
                'id'            => '3',
                'name'          => 'Profil',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-graduation-cap"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>',
                'url'           => '',
                'parent_id'     => null,
                'sort_order'    => '3',
                'is_active'     => '1',
            ],
            [
                'id'            => '4',
                'name'          => 'Visi Dan Misi',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-telescope"><path d="m10.065 12.493-6.18 1.318a.934.934 0 0 1-1.108-.702l-.537-2.15a1.07 1.07 0 0 1 .691-1.265l13.504-4.44"/><path d="m13.56 11.747 4.332-.924"/><path d="m16 21-3.105-6.21"/><path d="M16.485 5.94a2 2 0 0 1 1.455-2.425l1.09-.272a1 1 0 0 1 1.212.727l1.515 6.06a1 1 0 0 1-.727 1.213l-1.09.272a2 2 0 0 1-2.425-1.455z"/><path d="m6.158 8.633 1.114 4.456"/><path d="m8 21 3.105-6.21"/><circle cx="12" cy="13" r="2"/></svg>',
                'url'           => '',
                'parent_id'     => '3',
                'sort_order'    => '4',
                'is_active'     => '1',
            ],
            [
                'id'            => '5',
                'name'          => 'Prestasi',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-trophy"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>',
                'url'           => '',
                'parent_id'     => '3',
                'sort_order'    => '5',
                'is_active'     => '1',
            ],
            [
                'id'            => '6',
                'name'          => 'Guru Dan Staf',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-users-round"><path d="M18 21a8 8 0 0 0-16 0"/><circle cx="10" cy="8" r="5"/><path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3"/></svg>',
                'url'           => '',
                'parent_id'     => '3',
                'sort_order'    => '6',
                'is_active'     => '1',
            ],
            [
                'id'            => '7',
                'name'          => 'Fasilitas',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-list-todo"><rect x="3" y="5" width="6" height="6" rx="1"/><path d="m3 17 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/></svg>',
                'url'           => '',
                'parent_id'     => '3',
                'sort_order'    => '7',
                'is_active'     => '1',
            ],
            [
                'id'            => '8',
                'name'          => 'Informasi',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-newspaper"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
                'url'           => '',
                'parent_id'     => null,
                'sort_order'    => '8',
                'is_active'     => '1',
            ],
            [
                'id'            => '9',
                'name'          => 'Agenda',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-calendar-1"><path d="M11 14h1v4"/><path d="M16 2v4"/><path d="M3 10h18"/><path d="M8 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/></svg>',
                'url'           => '',
                'parent_id'     => '8',
                'sort_order'    => '9',
                'is_active'     => '1',
            ],
            [
                'id'            => '10',
                'name'          => 'Pengumuman',
                'icons'         => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide w-4 h-4 lucide-scroll-text"><path d="M15 12h-5"/><path d="M15 8h-5"/><path d="M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/></svg>',
                'url'           => '',
                'parent_id'     => '8',
                'sort_order'    => '9',
                'is_active'     => '1',
            ],
        ];

        foreach ($menus as $menu) {
            Menu::updateOrCreate(
                ['id' => $menu['id']],
                $menu
            );
        }

        $portal_medsos = [
            ['name' => 'Instagram', 'url' => 'https://www.instagram.com/sekolah_teladan', 'icon' => 'medsos/ig.png'],
            ['name' => 'Twitter',   'url' => 'https://twitter.com/sekolah_teladan',       'icon' => 'medsos/tw.png'],
            ['name' => 'Facebook',  'url' => 'https://www.facebook.com/sekolah_teladan',  'icon' => 'medsos/fb.png'],
            ['name' => 'Youtube',   'url' => 'https://www.youtube.com/sekolah_teladan',   'icon' => 'medsos/yt.png'],
        ];

        foreach ($portal_medsos as $medsos) {
            SocialMedia::updateOrCreate(
                ['name' => $medsos['name']],
                $medsos
            );
        }

        $ig = public_path('logo/ig.png');
        Storage::disk('public')->put('medsos/ig.png', file_get_contents($ig));

        $tw = public_path('logo/tw.png');
        Storage::disk('public')->put('medsos/tw.png', file_get_contents($tw));

        $fb = public_path('logo/fb.png');
        Storage::disk('public')->put('medsos/fb.png', file_get_contents($fb));

        $yt = public_path('logo/yt.png');
        Storage::disk('public')->put('medsos/yt.png', file_get_contents($yt));

        $portal_cerita_alumni = [
            [
                'name' => 'Anonim',
                'story' => 'Sekolah ini mengubah saya dari keluarga yang tidak memprioritaskan pendidikan dan tidak mempunyai cita-cita, jadi bisa upgrade diri hingga diterima di Universitas Petir.',
                'year' => 2023
            ],
            [
                'name' => 'Anonim',
                'story' => 'Sekolah ini mengubah saya dari keluarga yang tidak memprioritaskan pendidikan dan tidak mempunyai cita-cita, jadi bisa upgrade diri hingga diterima di Universitas Petir.',
                'year' => 2023
            ],
            [
                'name' => 'Anonim',
                'story' => 'Sekolah ini mengubah saya dari keluarga yang tidak memprioritaskan pendidikan dan tidak mempunyai cita-cita, jadi bisa upgrade diri hingga diterima di Universitas Petir.',
                'year' => 2023
            ],
            [
                'name' => 'Anonim',
                'story' => 'Sekolah ini mengubah saya dari keluarga yang tidak memprioritaskan pendidikan dan tidak mempunyai cita-cita, jadi bisa upgrade diri hingga diterima di Universitas Petir.',
                'year' => 2023
            ],
            [
                'name' => 'Anonim',
                'story' => 'Sekolah ini mengubah saya dari keluarga yang tidak memprioritaskan pendidikan dan tidak mempunyai cita-cita, jadi bisa upgrade diri hingga diterima di Universitas Petir.',
                'year' => 2023
            ],
            [
                'name' => 'Anonim',
                'story' => 'Sekolah ini mengubah saya dari keluarga yang tidak memprioritaskan pendidikan dan tidak mempunyai cita-cita, jadi bisa upgrade diri hingga diterima di Universitas Petir.',
                'year' => 2023
            ]
        ];

        foreach ($portal_cerita_alumni as $key => $cerita_alumni) {
            AlumniStories::updateOrCreate(
                ['id' => $key + 1],
                $cerita_alumni
            );
        }

        $portal_sections = [
            [
                'title' => 'Artikel',
                'description' => 'Artikel Tebaru',
                'portal_menu_id' => 2,
                'is_background' => false,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'title' => 'Agenda',
                'description' => 'Agenda Kegiatan Sekolah Teladan',
                'portal_menu_id' => 9,
                'is_background' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'title' => 'Prestasi',
                'description' => 'Prestasi Pendidik dan Peserta Didik',
                'portal_menu_id' => 10,
                'is_background' => false,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'title' => 'Daftar Guru',
                'description' => 'Daftar Guru Dan Staf',
                'portal_menu_id' => 6,
                'is_background' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        foreach ($portal_sections as $section) {
            Sections::updateOrCreate(
                ['title' => $section['title']],
                $section
            );
        }
    }
}

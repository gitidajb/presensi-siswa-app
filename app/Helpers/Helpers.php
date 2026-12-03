<?php

use App\Models\Configs;
use App\Models\Core\AttendanceSchedule;
use App\Models\Edu\SpRule;
use App\Models\Jadwal;
use App\Models\LembagaSekolah;
use App\Models\Portal\SocialMedia;
use App\Models\Portal\Menu;
use App\Models\Ppdb\RegistrationSchedule;
use App\Models\Ppdb\Setting;
use App\Models\Sys\SchoolInstitution;
use Carbon\Carbon;

function rp($angka)
{
    try {
        $hasil_rupiah = number_format($angka, '0', ',', '.');
        return $hasil_rupiah;
    } catch (\Throwable $th) {
        return 0;
    }
}

function nameInitials($name)
{
    // === DAFTAR GELAR AWAL (PREFIXES) ===
    $prefixes = [
        'H',
        'H.',
        'Hj',
        'Hj.',
        'Dr',
        'Dr.',
        'Prof',
        'Prof.',
        'Ir',
        'Ir.',
        'K',
        'K.',
        'KH',
        'KH.',
        'Ust',
        'Ust.',
        'Ustadz',
        'Ustadzah'
    ];

    // === DAFTAR GELAR AKHIR (SUFFIXES) ===
    $suffixes = [
        'S.Kom',
        'S,Kom',
        'S.E',
        'S.H',
        'S.Pd',
        'S.Pd.I',
        'S.Ag',
        'M.Pd',
        'M.Ag',
        'M.Si',
        'M.Kom',
        'M.M',
        'M.T',
        'M.Kes',
        'Ph.D',
        'PhD',
        'Drs',
        'Drs.',
        'Drh',
        'Drh.'
    ];

    // Bersihkan spasi
    $name = trim($name);

    // === Hapus gelar akhir ===
    foreach ($suffixes as $suf) {
        // Hilangkan gelar apapun di akhir kalimat
        $name = preg_replace('/\s*' . preg_quote($suf, '/') . '\s*$/i', '', $name);
    }

    // Pecah nama jadi array
    $parts = preg_split('/\s+/', $name);

    // === Hapus gelar awal ===
    while (!empty($parts)) {
        // Normalisasi (hilangkan titik)
        $clean = str_replace('.', '', $parts[0]);

        // Jika cocok prefix, hapus
        if (in_array(strtolower($clean), array_map('strtolower', array_map(fn($x) => str_replace('.', '', $x), $prefixes)))) {
            array_shift($parts);
        } else {
            break;
        }
    }

    // Ambil huruf awal setiap kata
    $initials = '';
    foreach ($parts as $p) {
        $initials .= strtoupper($p[0]);
    }

    return $initials;
}

function sp($point)
{
    return SpRule::where('point', '<=', $point)->orderBy('point', 'desc')->first();
}

function uploadFile($file, $directory = 'uploads', $disk = 'public')
{
    if (!$file) {
        return null;
    }
    return $file->storeAs($directory, date('YmdHis') . '-' . $file->getClientOriginalName(), $disk);
}

function getWorkPattern()
{
    $jadwal = Jadwal::get();
}

function cutDescription($text, $count, $link = false)
{
    $kata = explode(' ', $text);
    if (count($kata) > $count) {
        return implode(' ', array_slice($kata, 0, $count)) . ' . . . <br><a href="' . $link . '" class="text-success">Lihat Selengkapnya >></a>';
    }
    return $text . '<br><a href="' . $link . '" class="text-success">Lihat Selengkapnya >></a>';
}

function cutTitle($text, $count = 17)
{
    $kata = explode(' ', $text);
    if (count($kata) > $count) {
        return implode(' ', array_slice($kata, 0, $count)) . ' . . . ';
    }
    return $text;
}

function checkTerlambat($jam)
{
    Carbon::setLocale('id');
    $jadwal = Jadwal::where('hari', Carbon::parse(date('Y-m-d'))->translatedFormat('l'))->first();
    if (!$jadwal) {
        return false;
    }
    if (Carbon::parse(date($jadwal->jam_mulai))->translatedFormat('H:i:s') < $jam) {
        $time1 = Carbon::createFromTimeString($jam);
        $time2 = Carbon::createFromTimeString(Carbon::parse(date($jadwal->jam_mulai))->translatedFormat('H:i:s'));
        $diff = $time1->diff($time2);
        $selisih = $diff->format('%H:%I:%S');
        return [
            'status'    => 'Lambat',
            'terlambat' => $selisih
        ];
    } else {
        return [
            'status'    => 'Hadir',
            'terlambat' => NULL
        ];
    }
    return false;
}
function secondsToTime($seconds)
{
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;

    return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
}
function lembaga($status = 'Aktif')
{
    // return request()->lembaga;
    if ($status == 'Aktif') {
        if (session('lembaga') == null) {
            $lembaga = SchoolInstitution::where('status', 'Active')->first();
            return $lembaga;
        } else {
            return SchoolInstitution::where('status', 'Active')->find(session('lembaga')['id']);
        }
    } else {
        $lembaga = SchoolInstitution::where('status', 'Active')->get();
        return $lembaga;
    }
}

function activeDaysInThisMonth()
{
    Carbon::setLocale('id');
    $endDate = date('d');

    $jadwal = AttendanceSchedule::get();

    $libur = [];
    foreach ($jadwal as $key => $value) {
        if ($value->status == 'Libur') {
            $libur[] = $value->hari;
        }
    }


    $data = [];
    foreach (range(01, $endDate) as $key => $value) {

        if (in_array(Carbon::parse(date('Y-m-' . ($value)))->translatedFormat('l'), $libur)) {
            $data[] =  Carbon::parse(date('Y-m-' . ($value)))->translatedFormat('l j F Y');
        }
    }
    return $endDate - count($data);
}

function mainMenu()
{
    return [
        // ==========================================
        // 1. APPLICATION / MODUL UTAMA
        // ==========================================
        [
            'items' => [
                [
                    'type'  => 'item',
                    'route' => 'home',
                    'label' => 'Beranda',
                    'icon'  => '<i data-lucide="home"></i>',
                ]
            ]   
        ],
        [
            'section' => 'Master Data',
            'items' => [
                [
                    'type'  => 'group',
                    'label' => 'Akademik',
                    'icon'  => '<i data-lucide="book-open"></i>',
                    'items' => [
                        [
                            'route' => 'sys.academic-year',
                            'label' => 'Tahun Akademik',
                            'icon'  => '<i data-lucide="list"></i>',
                        ],
                        [
                            'route' => 'sys.semester',
                            'label' => 'Semester',
                            'icon'  => '<i data-lucide="calendar"></i>',
                        ],
                        [
                            'route' => 'sys.academic-calendar',
                            'label' => 'Kalender Akademik',
                            'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-check preview-icon"><path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="m9 15 2 2 4-4"/></svg>',
                        ],
                        [
                            'route' => 'ppdb.jurusan',
                            'label' => 'Jurusan',
                            'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-list-todo preview-icon"><path d="M13 5h8"/><path d="M13 12h8"/><path d="M13 19h8"/><path d="m3 17 2 2 4-4"/><rect x="3" y="4" width="6" height="6" rx="1"/></svg>',
                        ],
                        [
                            'route' => 'std.classes',
                            'label' => 'Kelas & Rombel',
                            'icon'  => '<i data-lucide="layers"></i>',
                        ],
                        [
                            'route' => 'std.student.promotion',
                            'label' => 'Kenaikan Kelas',
                            'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-list-checks preview-icon"><path d="M13 5h8"/><path d="M13 12h8"/><path d="M13 19h8"/><path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/></svg>', // Diubah dari arrow-up-narrow-wide agar aman
                        ],
                        [
                            'route' => 'std.student.graduation',
                            'label' => 'Kelulusan',
                            'icon'  => '<i data-lucide="award"></i>',
                        ],
                        [
                            'route' => 'core.attendance-schedules',
                            'label' => 'Jadwal Presensi',
                            'actions' => ['view', 'edit'], // edit only: tanpa tambah/hapus
                            'covers'  => ['core.special-schedules'], // Jadwal Khusus ikut permission menu ini
                            'icon'  => '<i data-lucide="clock"></i>', // Diubah dari alarm-clock (opsional, clock lebih stabil)
                        ],
                        [
                            'route' => 'core.attendance-automatic',
                            'label' => 'Presensi Otomatis',
                            'icon'  => '<i data-lucide="user-check"></i>',
                        ],
                        [
                            'route' => 'edu.subject',
                            'label' => 'Mata Pelajaran',
                            'icon'  => '<i data-lucide="book"></i>',
                        ],
                    ],
                ],
                [
                    'type'  => 'group',
                    'label' => 'Kesiswaan',
                    'icon'  => '<i data-lucide="graduation-cap"></i>',
                    'items' => [
                        [
                            'route' => 'std.student',
                            'label' => 'Siswa',
                            'icon'  => '<i data-lucide="users"></i>',
                        ],
                        [
                            'route' => 'sys.boarding',
                            'label' => 'Asrama',
                            'icon'  => '<i data-lucide="home"></i>',
                        ],
                        
                        [
                            'route' => 'core.card-template.index',
                            'covers' => ['core.card-template'],
                            'label' => 'Desain Kartu',
                            'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-palette preview-icon"><path d="M12 22a1 1 0 0 1 0-20 10 9 0 0 1 10 9 5 5 0 0 1-5 5h-2.25a1.75 1.75 0 0 0-1.4 2.8l.3.4a1.75 1.75 0 0 1-1.4 2.8z"/><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/></svg>',
                        ],
                        [
                            'route' => 'std.student.card',
                            'label' => 'Unduh Kartu Siswa',
                            'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-id-card preview-icon"><path d="M13 19a4 4 0 00-8 0"/><path d="M16 10h2"/><path d="M16 14h2"/><circle cx="9" cy="12" r="3"/><rect x="2" y="5" width="20" height="14" rx="2"/></svg>',
                        ],
                    ],
                ],
                [
                    'type'  => 'group',
                    'label' => 'Guru & Staff',
                    'icon'  => '<i data-lucide="users"></i>',
                    'items' => [
                        [
                            'route' => 'edu.teachers-and-staff',
                            'label' => 'Guru & Staff',
                            'icon'  => '<i data-lucide="user-check"></i>',
                        ],
                        [
                            'route' => 'core.division',
                            'label' => 'Divisi',
                            'icon'  => '<i data-lucide="git-branch"></i>',
                        ],
                    ],
                ],
                [
                    'type'  => 'group',
                    'label' => 'Presensi',
                    'icon'  => '<i data-lucide="calendar"></i>',
                    'items' => [
                        [
                            'route' => 'std.attendance',
                            'covers' => ['core.attendance'],
                            'label' => 'Presensi Hari Ini',
                            'icon'  => '<i data-lucide="file-text"></i>', // Diubah dari calendar-clock
                        ],
                        [
                            'route' => 'summary',
                            'label' => 'Ringkasan Presensi',
                            'icon'  => '<i data-lucide="calendar"></i>', // Diubah dari notebook-pen
                        ],
                        // [
                        //     'route' => 'history',
                        //     'label' => 'History Absensi',
                        //     'icon'  => '<i data-lucide="history"></i>', // Diubah dari notebook-text
                        // ],
                    ],
                ],
            ]
        ],
        [
            'section' => 'Application',
            'items'=> [
                [
                    'type'  => 'group',
                    'label' => 'Kedisiplinan',
                    'icon'  => '<i data-lucide="shield-alert"></i>',
                    'items' => [
                        [
                            'type'  => 'group',
                            'label' => 'Pelanggaran',
                            'icon'  => '<i data-lucide="shield-alert"></i>',
                            'items' => [
                                [
                                    'route' => 'edu.violation-severity',
                                    'label' => 'Level',
                                    'icon'  => '<i data-lucide="shield-alert"></i>',
                                ],
                                [
                                    'route' => 'edu.violation-category',
                                    'label' => 'Kategori',
                                    'icon'  => '<i data-lucide="list-checks"></i>',
                                ],
                                [
                                    'route' => 'edu.sp-rule',
                                    'label' => 'Aturan SP',
                                    'icon'  => '<i data-lucide="file"></i>',
                                ],
                                [
                                    'route' => 'edu.student-violation',
                                    'label' => 'Pelanggaran',
                                    'icon'  => '<i data-lucide="alert-triangle"></i>',
                                ],
                                [
                                    'route' => 'edu.record-student-violation',
                                    'label' => 'Catatan Pelanggaran',
                                    'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round-pen preview-icon"><path d="M2 21a8 8 0 0 1 10.821-7.487"/><path d="M21.378 16.626a1 1 0 0 0-3.004-3.004l-4.01 4.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/><circle cx="10" cy="8" r="5"/></svg>',
                                ],
                                [
                                    'route' => 'edu.student-sp-letter',
                                    'label' => 'Surat Peringatan',
                                    'icon'  => '<i data-lucide="file-text"></i>',
                                ],
                                [
                                    'route' => 'edu.student-counseling-minute',
                                    'label' => 'Berita Acara',
                                    'icon'  => '<i data-lucide="file-text"></i>',
                                ],
                            ],
                        ],
                        [
                            'type'  => 'group',
                            'label' => 'Prestasi',
                            'icon'  => '<i data-lucide="award"></i>',
                            'items' => [
                                [
                                    'route' => 'edu.achievement-severity',
                                    'label' => 'Level',
                                    'icon'  => '<i data-lucide="layers"></i>',
                                ],
                                [
                                    'route' => 'edu.achievement-category',
                                    'label' => 'Kategori',
                                    'icon'  => '<i data-lucide="list-checks"></i>',
                                ],
                                [
                                    'route' => 'edu.student-achievement',
                                    'label' => 'Prestasi',
                                    'icon'  => '<i data-lucide="award"></i>',
                                ],
                                [
                                    'route' => 'edu.record-student-achievement',
                                    'label' => 'Catatan Prestasi',
                                    'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round-pen preview-icon"><path d="M2 21a8 8 0 0 1 10.821-7.487"/><path d="M21.378 16.626a1 1 0 0 0-3.004-3.004l-4.01 4.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/><circle cx="10" cy="8" r="5"/></svg>',
                                ],
                            ],
                        ]
                    ],
                ],
                
                [
                    'type'  => 'group',
                    'label' => 'SPMB',
                    'icon'  => '<i data-lucide="clipboard-list"></i>',
                    'items' => [
                        [
                            'route' => 'ppdb.applicant',
                            'label' => 'Data Pendaftar',
                            'icon'  => '<i data-lucide="users"></i>',
                        ],

                        [
                            'route' => 'ppdb.registration-schedule',
                            'label' => 'Jadwal Pendaftaran',
                            'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-range preview-icon"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M16 2v3"/><path d="M3 9h18"/><path d="M8 2v3"/><path d="M17 13h-6"/><path d="M13 17H7"/><path d="M7 13h.01"/><path d="M17 17h.01"/></svg>',
                        ],
                        [
                            'route' => 'ppdb.registration-document',
                            'label' => 'Dokumen Pendaftaran',
                            'icon'  => '<i data-lucide="file-check"></i>',
                        ],
                        [
                            'route' => 'ppdb.setting',
                            'label' => 'Pengaturan SPMB',
                            'icon'  => '<i data-lucide="settings"></i>',
                        ],
                    ],
                ],
                [
                    'type'  => 'group',
                    'label' => 'Berita & Konten',
                    'icon'  => '<i data-lucide="book"></i>',
                    'items' => [
                        [
                            'route' => 'portal.news',
                            'label' => 'Berita',
                            'icon'  => '<i data-lucide="file-text"></i>', // Diubah dari scroll-text
                        ],
                        [
                            'route' => 'portal.menu',
                            'label' => 'Menu',
                            'icon'  => '<i data-lucide="layers"></i>', // Diubah dari layers-3
                        ],
                        [
                            'route' => 'portal.tag',
                            'label' => 'Tag',
                            'icon'  => '<i data-lucide="tag"></i>',
                        ],
                        
                    ],
                ],
            ],
        ],

        // ==========================================
        // 2. MASTER DATA
        // ==========================================
        [
            'section' => 'System',
            'items' => [
                [
                    'route' => 'sys.users',
                    'label' => 'Pengguna',
                    'icon'  => '<i data-lucide="user"></i>',
                ],
                [
                    'route' => 'sys.roles',
                    'label' => 'Roles & Permissions',
                    'icon'  => '<i data-lucide="shield"></i>',
                ],
                [
                    'route' => 'portal.display',
                    'label' => 'Pengaturan Umum',
                    'icon'  => '<i data-lucide="settings"></i>',
                ],
            ],
        ],
    ];
}
function menuIsActive(array $menu, ?string $route = null): bool
{
    $route = $route ?? request()->route()?->getName();

    if (!empty($menu['route']) && $menu['route'] === $route) {
        return true;
    }

    foreach ($menu['items'] ?? [] as $child) {
        if (menuIsActive($child, $route)) {
            return true;
        }
    }

    return false;
}
function PortalMenu()
{
    $menus = Menu::where('is_active', true)->whereNull('parent_id')->with(['children' => function ($query) {
        return $query->orderBy('sort_order', 'asc')->where('is_active', true);
    }])->get();
    return $menus;
}

function segments()
{
    $route = request()->route()?->getName();

    foreach (mainMenu() as $section) {

        // Loop item di dalam setiap seksi
        foreach ($section['items'] ?? [] as $menu) {

            // Menu biasa (item langsung dalam seksi)
            if (
                ($menu['type'] ?? null) === 'item' &&
                ($menu['route'] ?? null) === $route
            ) {
                return $menu['label'];
            }

            // Menu group (dropdown)
            if (($menu['type'] ?? null) === 'group') {
                foreach ($menu['items'] ?? [] as $item) {
                    if (($item['route'] ?? null) === $route) {
                        return $item['label'];
                    }
                }
            }
        }
    }

    return 'Beranda';
}

function primaryLembaga()
{
    return SchoolInstitution::find(1);
}

function medsos()
{
    return SocialMedia::where('is_published', true)->get();
}

function getConfig($name, $value = 'value')
{
    try {
        return Configs::where('name', $name)->first()->$value;
    } catch (\Throwable $th) {
        return false;
    }
}

function getHero()
{
     try {
        return Setting::where('key', 'hero_image')->first()->value;
    } catch (\Throwable $th) {
        return false;
    }   
}

function getRegistrationOpenMenu()
{
    return RegistrationSchedule::open()
        ->orderBy('start_date')
        ->first();
}
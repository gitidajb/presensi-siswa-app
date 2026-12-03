<?php

use App\Models\Configs;
use App\Models\Core\AttendanceSchedule;
use App\Models\Edu\SpRule;
use App\Models\Jadwal;
use App\Models\LembagaSekolah;
use App\Models\Portal\PortalMedsos;
use App\Models\Portal\PortalMenus;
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
    return SpRule::where('point', '<=', $point) ->orderBy('point', 'desc')->first();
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
            $lembaga = SchoolInstitution::where('status', 'active')->first();
            return $lembaga;
        } else {
            return SchoolInstitution::where('status', 'active')->find(session('lembaga')->id);
        }
    } else {
        $lembaga = SchoolInstitution::where('status', 'active')->get();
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
            'section' => 'Application',
            'items' => [
                [
                    'type'  => 'item',
                    'route' => 'home',
                    'label' => 'Beranda',
                    'icon'  => '<i data-lucide="home"></i>',
                ],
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
                            'route' => 'std.classes',
                            'label' => 'Kelas',
                            'icon'  => '<i data-lucide="layers"></i>',
                        ],
                        [
                            'route' => 'core.attendance-schedules',
                            'label' => 'Jadwal',
                            'icon'  => '<i data-lucide="clock"></i>', // Diubah dari alarm-clock (opsional, clock lebih stabil)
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
                    'label' => 'Siswa & Kelas',
                    'icon'  => '<i data-lucide="graduation-cap"></i>',
                    'items' => [
                        [
                            'route' => 'std.student',
                            'label' => 'Siswa',
                            'icon'  => '<i data-lucide="users"></i>',
                        ],
                        [
                            'route' => 'std.student.promotion',
                            'label' => 'Kenaikan Kelas',
                            'icon'  => '<i data-lucide="list"></i>', // Diubah dari arrow-up-narrow-wide agar aman
                        ],
                        [
                            'route' => 'std.student.graduation',
                            'label' => 'Kelulusan',
                            'icon'  => '<i data-lucide="award"></i>',
                        ],
                    ],
                ],
                [
                    'type'  => 'group',
                    'label' => 'Absensi',
                    'icon'  => '<i data-lucide="calendar"></i>',
                    'items' => [
                        [
                            'route' => 'std.attendance',
                            'label' => 'Absensi Hari Ini',
                            'icon'  => '<i data-lucide="file-text"></i>', // Diubah dari calendar-clock
                        ],
                        [
                            'route' => 'summary',
                            'label' => 'Ringkasan Bulan Ini',
                            'icon'  => '<i data-lucide="calendar"></i>', // Diubah dari notebook-pen
                        ],
                        [
                            'route' => 'history',
                            'label' => 'History Absensi',
                            'icon'  => '<i data-lucide="history"></i>', // Diubah dari notebook-text
                        ],
                    ],
                ],
                [
                    'type'  => 'group',
                    'label' => 'Kedisiplinan',
                    'icon'  => '<i data-lucide="shield-alert"></i>',
                    'items' => [
                        [
                            'route' => 'edu.violation-severity',
                            'label' => 'Tingkat Pelanggaran',
                            'icon'  => '<i data-lucide="shield-alert"></i>',
                        ],
                        [
                            'route' => 'edu.violation-category',
                            'label' => 'Kategori Pelanggaran',
                            'icon'  => '<i data-lucide="list-checks"></i>',
                        ],
                        [
                            'route' => 'edu.sp-rule',
                            'label' => 'Aturan SP',
                            'icon'  => '<i data-lucide="file"></i>',
                        ],
                        [
                            'route' => 'edu.student-violation',
                            'label' => 'Pelanggaran Siswa',
                            'icon'  => '<i data-lucide="alert-triangle"></i>',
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

                        // ---- Dropdown di dalam dropdown (level ke-2) ----
                        [
                            'type'  => 'group',
                            'label' => 'Prestasi',
                            'icon'  => '<i data-lucide="award"></i>',
                            'items' => [
                                [
                                    'route' => 'edu.achievement-severity',
                                    'label' => 'Tingkat Prestasi',
                                    'icon'  => '<i data-lucide="award"></i>',
                                ],
                                [
                                    'route' => 'edu.achievement-category',
                                    'label' => 'Kategori Prestasi',
                                    'icon'  => '<i data-lucide="list-checks"></i>',
                                ],
                                [
                                    'route' => 'edu.student-achievement',
                                    'label' => 'Prestasi Siswa',
                                    'icon'  => '<i data-lucide="star"></i>',
                                ],
                            ],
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
                    'label' => 'Berita & Konten',
                    'icon'  => '<i data-lucide="book"></i>',
                    'items' => [
                        [
                            'route' => 'berita',
                            'label' => 'Berita',
                            'icon'  => '<i data-lucide="file-text"></i>', // Diubah dari scroll-text
                        ],
                        [
                            'route' => 'menu',
                            'label' => 'Menu',
                            'icon'  => '<i data-lucide="layers"></i>', // Diubah dari layers-3
                        ],
                        [
                            'route' => 'tags',
                            'label' => 'Tag',
                            'icon'  => '<i data-lucide="tag"></i>',
                        ],
                        [
                            'route' => 'tampilan',
                            'label' => 'Tampilan',
                            'icon'  => '<i data-lucide="image"></i>', // Diubah dari wallpaper
                        ],
                    ],
                ],
            ],
        ],

        // ==========================================
        // 2. MASTER DATA
        // ==========================================
        [
            'section' => 'Master Data',
            'items' => [
                [
                    'type'  => 'group',
                    'label' => 'Data Master',
                    'icon'  => '<i data-lucide="database"></i>',
                    'items' => [
                        [
                            'route' => 'institution',
                            'label' => 'Lembaga',
                            'icon'  => '<i data-lucide="landmark"></i>', // PERHATIAN: 'university' tidak ada di Lucide, diganti 'landmark'
                        ],
                    ],
                ],
            ],
        ],

        // ==========================================
        // 3. USERS & ACCESS
        // ==========================================
        [
            'section' => 'Users',
            'items' => [
                [
                    'type'  => 'group',
                    'label' => 'Pengguna',
                    'icon'  => '<i data-lucide="users"></i>', // Diubah dari users-round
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
                    ],
                ],
            ],
        ],

        // ==========================================
        // 4. SETTINGS
        // ==========================================
        [
            'section' => 'Settings',
            'items' => [
                // Tambahkan menu pengaturan di sini jika ada
            ],
        ],
    ];
    // $menu[] = ['route'=>'home', 'lable'=> 'Beranda', 'icon' => '<i data-lucide="hard-drive"></i>'];
    // $menu[] = ['route'=>'', 'lable'=> 'MENU UTAMA', 'icon' => ''];
    // $menu[] = ['route'=>'std.classes', 'lable'=> 'Kelas', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-school"><path d="M14 22v-4a2 2 0 1 0-4 0v4"/><path d="m18 10 4 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8l4-2"/><path d="M18 5v17"/><path d="m4 6 8-4 8 4"/><path d="M6 5v17"/><circle cx="12" cy="9" r="2"/></svg>'];
    // $menu[] = ['route'=>'core.attendance-schedules', 'lable'=> 'Jadwal', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-alarm-clock"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M5 3 2 6"/><path d="m22 6-3-3"/><path d="M6.38 18.7 4 21"/><path d="M17.64 18.67 20 21"/></svg>'];
    // $menu[] = ['route'=>'std.student', 'lable'=> 'Siswa', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-graduation-cap"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>'];
    // $menu[] = ['route'=>'std.student.promotion', 'lable'=> 'Kenaikan Kelas', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-narrow-wide-icon lucide-arrow-up-narrow-wide"><path d="m3 8 4-4 4 4"/><path d="M7 4v16"/><path d="M11 12h4"/><path d="M11 16h7"/><path d="M11 20h10"/></svg>'];
    // $menu[] = ['route'=>'std.student.graduation', 'lable'=> 'Kelulusan', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award"><path d="m15 3-1 6h6l-4 5 1 6-5-3.5-5 3.5 1-6-4-5h6l-1-6Z"/></svg>'];
    // $menu[] = ['route'=>'std.attendance', 'lable'=> 'Absensi Hari ini', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-clock"><path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><path d="M17.5 17.5 16 16.3V14"/><circle cx="16" cy="16" r="6"/></svg>'];
    // $menu[] = ['route'=>'summary', 'lable'=> 'Ringkasan Bulan Ini', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-notebook-pen"><path d="M13.4 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7.4"/><path d="M2 6h4"/><path d="M2 10h4"/><path d="M2 14h4"/><path d="M2 18h4"/><path d="M21.378 5.626a1 1 0 1 0-3.004-3.004l-5.01 5.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/></svg>'];
    // $menu[] = ['route'=>'history', 'lable'=> 'History Absensi', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-notebook-text"><path d="M2 6h4"/><path d="M2 10h4"/><path d="M2 14h4"/><path d="M2 18h4"/><rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9.5 8h5"/><path d="M9.5 12H16"/><path d="M9.5 16H14"/></svg>'];
    // $menu[] = ['route'=>'', 'lable'=> 'GURU & STAFF', 'icon' => ''];
    // $menu[] = ['route'=>'edu.teachers-and-staff', 'lable'=> 'Guru & Staff', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-graduation-cap"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>'];
    // $menu[] = ['route'=>'core.division', 'lable'=> 'Divisi', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-git-branch"><line x1="6" x2="6" y1="3" y2="15"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/></svg>'];
    // $menu[] = ['route'=>'edu.subject', 'lable'=> 'Mata Pelajaran', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-book-open"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>'];
    // $menu[] = ['route'=>'', 'lable'=> 'BERITA', 'icon' => ''];
    // $menu[] = ['route'=>'berita', 'lable'=> 'Berita', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-scroll-text"><path d="M15 12h-5"/><path d="M15 8h-5"/><path d="M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/></svg>'];
    // $menu[] = ['route'=>'menu', 'lable'=> 'Menu', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-layers-3"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m6.08 9.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"/><path d="m6.08 14.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"/></svg>'];
    // $menu[] = ['route'=>'tags', 'lable'=> 'Tag', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-tags-icon lucide-tags"><path d="M13.172 2a2 2 0 0 1 1.414.586l6.71 6.71a2.4 2.4 0 0 1 0 3.408l-4.592 4.592a2.4 2.4 0 0 1-3.408 0l-6.71-6.71A2 2 0 0 1 6 9.172V3a1 1 0 0 1 1-1z"/><path d="M2 7v6.172a2 2 0 0 0 .586 1.414l6.71 6.71a2.4 2.4 0 0 0 3.191.193"/><circle cx="10.5" cy="6.5" r=".5" fill="currentColor"/></svg>'];
    // $menu[] = ['route'=>'tampilan', 'lable'=> 'Tampilan', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-wallpaper"><circle cx="8" cy="9" r="2"/><path d="m9 17 6.1-6.1a2 2 0 0 1 2.81.01L22 15V5a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>'];
    // $menu[] = ['route'=>'', 'lable'=> 'MASTER DATA', 'icon' => ''];
    // $menu[] = ['route'=>'institution', 'lable'=> 'Lembaga', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-university"><circle cx="12" cy="10" r="1"/><path d="M22 20V8h-4l-6-4-6 4H2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2"/><path d="M6 17v.01"/><path d="M6 13v.01"/><path d="M18 17v.01"/><path d="M18 13v.01"/><path d="M14 22v-5a2 2 0 0 0-2-2a2 2 0 0 0-2 2v5"/></svg>'];
    // $menu[] = ['route'=>'sys.roles', 'lable'=> 'Roles', 'icon' => '<i data-lucide="layers"></i>'];
    // $menu[] = ['route'=>'sys.users', 'lable'=> 'Pengguna', 'icon' => '<svg data-v-14c8c335="" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-round lucide-icon customizable"><path d="M18 21a8 8 0 0 0-16 0"></path><circle cx="10" cy="8" r="5"></circle><path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3"></path></svg>'];
    // return $menu;


    $menu[] = ['route' => 'home', 'lable' => 'Beranda', 'icon' => '<i data-lucide="hard-drive"></i>'];
    $menu[] = ['route' => '', 'lable' => 'MENU UTAMA', 'icon' => ''];
    $menu[] = ['route' => 'std.classes', 'lable' => 'Kelas', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-school"><path d="M14 22v-4a2 2 0 1 0-4 0v4"/><path d="m18 10 4 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8l4-2"/><path d="M18 5v17"/><path d="m4 6 8-4 8 4"/><path d="M6 5v17"/><circle cx="12" cy="9" r="2"/></svg>'];
    $menu[] = ['route' => 'core.attendance-schedules', 'lable' => 'Jadwal', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-alarm-clock"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M5 3 2 6"/><path d="m22 6-3-3"/><path d="M6.38 18.7 4 21"/><path d="M17.64 18.67 20 21"/></svg>'];
    $menu[] = ['route' => 'std.student', 'lable' => 'Siswa', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-graduation-cap"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>'];
    $menu[] = ['route' => 'std.student.promotion', 'lable' => 'Kenaikan Kelas', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-narrow-wide-icon lucide-arrow-up-narrow-wide"><path d="m3 8 4-4 4 4"/><path d="M7 4v16"/><path d="M11 12h4"/><path d="M11 16h7"/><path d="M11 20h10"/></svg>'];
    $menu[] = ['route' => 'std.student.graduation', 'lable' => 'Kelulusan', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award"><path d="m15 3-1 6h6l-4 5 1 6-5-3.5-5 3.5 1-6-4-5h6l-1-6Z"/></svg>'];
    $menu[] = ['route' => 'std.student.card', 'lable' => 'Cetak Kartu Siswa', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-printer"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>'];
    $menu[] = ['route' => 'core.card-template.index', 'lable' => 'Desain Kartu', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-palette"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/></svg>'];
    $menu[] = ['route' => 'std.attendance', 'lable' => 'Absensi Hari ini', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-clock"><path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><path d="M17.5 17.5 16 16.3V14"/><circle cx="16" cy="16" r="6"/></svg>'];
    $menu[] = ['route' => 'summary', 'lable' => 'Ringkasan Bulan Ini', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-notebook-pen"><path d="M13.4 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7.4"/><path d="M2 6h4"/><path d="M2 10h4"/><path d="M2 14h4"/><path d="M2 18h4"/><path d="M21.378 5.626a1 1 0 1 0-3.004-3.004l-5.01 5.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/></svg>'];
    $menu[] = ['route' => 'history', 'lable' => 'History Absensi', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-notebook-text"><path d="M2 6h4"/><path d="M2 10h4"/><path d="M2 14h4"/><path d="M2 18h4"/><rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9.5 8h5"/><path d="M9.5 12H16"/><path d="M9.5 16H14"/></svg>'];
    $menu[] = ['route' => '', 'lable' => 'GURU & STAFF', 'icon' => ''];
    $menu[] = ['route' => 'edu.teachers-and-staff', 'lable' => 'Guru & Staff', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-graduation-cap"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>'];
    $menu[] = ['route' => 'core.division', 'lable' => 'Divisi', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-git-branch"><line x1="6" x2="6" y1="3" y2="15"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/></svg>'];
    $menu[] = ['route' => 'edu.subject', 'lable' => 'Mata Pelajaran', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-book-open"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>'];
    $menu[] = ['route' => 'edu.session-time', 'lable' => 'Jam Pelajaran', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>'];
    $menu[] = ['route' => 'edu.schedule', 'lable' => 'Jadwal Pelajaran', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-days"><path d="M7 9h1v1H7z"/><path d="M19 9h1v1h-1z"/><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><path d="M16 2v4M8 2v4M3 13h18"/></svg>'];
    $menu[] = ['route' => 'edu.teacher-journal', 'lable' => 'Jurnal Guru', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-notebook-pen-icon lucide-notebook-pen"><path d="M13.4 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7.4"/><path d="M2 6h4"/><path d="M2 10h4"/><path d="M2 14h4"/><path d="M2 18h4"/><path d="M21.378 5.626a1 1 0 1 0-3.004-3.004l-5.01 5.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/></svg>'];
    $menu[] = ['route' => '', 'lable' => 'BERITA', 'icon' => ''];
    $menu[] = ['route' => 'berita', 'lable' => 'Berita', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-scroll-text"><path d="M15 12h-5"/><path d="M15 8h-5"/><path d="M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/></svg>'];
    $menu[] = ['route' => 'menu', 'lable' => 'Menu', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-layers-3"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m6.08 9.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"/><path d="m6.08 14.5-3.5 1.6a1 1 0 0 0 0 1.81l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9a1 1 0 0 0 0-1.83l-3.5-1.59"/></svg>'];
    $menu[] = ['route' => 'tags', 'lable' => 'Tag', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-tags-icon lucide-tags"><path d="M13.172 2a2 2 0 0 1 1.414.586l6.71 6.71a2.4 2.4 0 0 1 0 3.408l-4.592 4.592a2.4 2.4 0 0 1-3.408 0l-6.71-6.71A2 2 0 0 1 6 9.172V3a1 1 0 0 1 1-1z"/><path d="M2 7v6.172a2 2 0 0 0 .586 1.414l6.71 6.71a2.4 2.4 0 0 0 3.191.193"/><circle cx="10.5" cy="6.5" r=".5" fill="currentColor"/></svg>'];
    $menu[] = ['route' => 'tampilan', 'lable' => 'Tampilan', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-wallpaper"><circle cx="8" cy="9" r="2"/><path d="m9 17 6.1-6.1a2 2 0 0 1 2.81.01L22 15V5a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>'];
    $menu[] = ['route' => '', 'lable' => 'MASTER DATA', 'icon' => ''];
    $menu[] = ['route' => 'institution', 'lable' => 'Lembaga', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-university"><circle cx="12" cy="10" r="1"/><path d="M22 20V8h-4l-6-4-6 4H2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2"/><path d="M6 17v.01"/><path d="M6 13v.01"/><path d="M18 17v.01"/><path d="M18 13v.01"/><path d="M14 22v-5a2 2 0 0 0-2-2a2 2 0 0 0-2 2v5"/></svg>'];
    $menu[] = ['route' => 'sys.roles', 'lable' => 'Roles', 'icon' => '<i data-lucide="layers"></i>'];
    $menu[] = ['route' => 'sys.users', 'lable' => 'Pengguna', 'icon' => '<svg data-v-14c8c335="" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-round lucide-icon customizable"><path d="M18 21a8 8 0 0 0-16 0"></path><circle cx="10" cy="8" r="5"></circle><path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3"></path></svg>'];
    return $menu;
}

function PortalMenu()
{
    $menus = PortalMenus::where('is_active', 1)->whereNull('parent_id')->with(['children' => function ($query) {
        return $query->orderBy('order', 'asc')->where('is_active', 1);
    }])->get();
    return $menus;
}

/**
 * Cek apakah sebuah menu (item biasa / group, boleh nested) aktif pada route saat ini.
 * Group dianggap aktif bila salah satu turunannya (di level mana pun) aktif.
 */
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

/**
 * Cari label menu berdasarkan nama route, menelusuri group secara rekursif.
 */
function menuFindLabel(array $items, ?string $route): ?string
{
    foreach ($items as $menu) {
        if (!empty($menu['route']) && $menu['route'] === $route) {
            return $menu['label'] ?? null;
        }

        if (!empty($menu['items'])) {
            $found = menuFindLabel($menu['items'], $route);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
}

function segments()
{
    $route = request()->route()?->getName();

    foreach (mainMenu() as $section) {
        $label = menuFindLabel($section['items'] ?? [], $route);

        if ($label !== null) {
            return $label;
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
    return PortalMedsos::where('is_publish', 1)->get();
}

function getConfig($name, $value = 'value')
{
    try {
        return Configs::where('name', $name)->first()->$value;
    } catch (\Throwable $th) {
        return false;
    }
}

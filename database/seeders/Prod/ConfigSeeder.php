<?php

namespace Database\Seeders\Prod;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use App\Models\Configs;

class ConfigSeeder extends Seeder
{
    public function run(): void
    {
        // Data config
        $configs = [
            ['name' => 'app_name',                          'value' => 'SMK MUBA'],
            ['name' => 'app_description',                   'value' => 'BERAKHLAK . QURANI . SMART'],
            ['name' => 'app_email',                         'value' => 'ahmadjanuarbudiono@gmail.com'],
            ['name' => 'app_phone',                         'value' => '+62 851 3036 8951'],
            ['name' => 'app_address',                       'value' => 'Jl. Pasarean KH. Abd. Hamid, RT.0/RW.0, Ds. Bangkes, Kec. Kadur, Kab. Pamekasan, Prov. Jawa Timur, 69318'],
            ['name' => 'app_logo',                          'value' => 'img/logo.png'],
            ['name' => 'app_logo_lg',                       'value' => 'img/logo_lg.png'],
            ['name' => 'app_favicon',                       'value' => 'img/favicon.png'],
            ['name' => 'app_loader',                        'value' => 'img/loader.png'],
            ['name' => 'app_prefix',                        'value' => 'dapuradmin'],
            ['name' => 'app_color',                         'value' => '255 255 255'],
            ['name' => 'app_bg_color',                      'value' => '13 148 136'],
            ['name' => 'app_embed_map',                     'value' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31674.89888105955!2d113.52147440626511!3d-7.083923596809237!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd9d73df6c9bdab%3A0xd1ff38b121beb8e5!2sBangkes%2C%20Kec.%20Kadur%2C%20Kabupaten%20Pamekasan%2C%20Jawa%20Timur!5e0!3m2!1sid!2sid!4v1730986697486!5m2!1sid!2sid" width="100%" height="650px" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>'],
            ['name' => 'app_tentang',                       'value' => 'Sekolah kejuruan yang menyediakan pelatihan dan magang bagi peserta didik, dengan tujuan konkret mempersiapkan mereka agar siap menghadapi tantangan di dunia nyata secara profesional.'],
            ['name' => 'app_foto_kepsek',                   'value' => 'img/kepsek.png'],
            ['name' => 'app_kepsek',                        'value' => 'Anonymous Principal, M.Pd.'],
            ['name' => 'app_sambutan_kepsek',               'value' => 'Kami dengan bangga mempersembahkan SMKN 1 Eduzaid sebagai wadah pendidikan yang dirancang penuh dedikasi untuk menciptakan masa depan cerah bagi para siswa. Kemudian, dengan hangat menyambut seluruh masyarakat sekolah untuk mengeksplorasi semua informasi mengenai sekolah di website ini.'],
            ['name' => 'app_visi',                          'value' => 'Menghasilkan Pemimpin yang Berdedikasi untuk Agama, Negara, dan Masyarakat.'],
            ['name' => 'app_misi',                          'value' => 'Kami bertujuan menyelenggarakan pendidikan yang holistik dalam lingkungan yang memaksimalkan potensi setiap siswa. Kami juga berupaya membangun karakter moral yang teguh pada tiap individu, yang tercermin dalam nilai-nilai dan prinsip keagamaan. Kami siap membimbing serta mempersiapkan siswa untuk menjadi pemimpin yang aktif berkontribusi demi kemajuan yang lebih besar dan pelayanan kepada sesama.'],
            ['name' => 'absensi_violation_alpa',            'value' => 4],
            ['name' => 'absensi_violation_late',            'value' => 3],
            ['name' => 'absensi_violation_tolerance',       'value' => 2],
            ['name' => 'absensi_violation_early',           'value' => 1],
            ['name' => 'absensi_achievement_in_ontime',     'value' => 2],
            ['name' => 'absensi_achievement_out_ontime',    'value' => 1],
        ];

        // updateOrCreate untuk setiap config
        foreach ($configs as $config) {
            Configs::updateOrCreate(
                ['key' => $config['name']], // cari berdasarkan name
                ['value' => $config['value'], 'school_institution_id' => 1, 'type' => 'string'] // update value, school_institution_id, dan type jika ditemukan
            );
        }

        // Copy file gambar ke storage/public/img
        $logoSource = public_path('logo/logo.png');
        if (file_exists($logoSource)) {
            Storage::disk('public')->put('img/logo.png', file_get_contents($logoSource));
            Storage::disk('public')->put('img/favicon.png', file_get_contents($logoSource));
            Storage::disk('public')->put('img/loader.png', file_get_contents($logoSource));
            Storage::disk('public')->put('img/logo_lg.png', file_get_contents($logoSource));
        }

        $kepsekSource = public_path('avatar/kepsek.png');
        if (file_exists($kepsekSource)) {
            Storage::disk('public')->put('img/kepsek.png', file_get_contents($kepsekSource));
        }
    }
}

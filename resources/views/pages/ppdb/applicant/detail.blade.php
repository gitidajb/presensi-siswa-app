@extends('layouts.app')

@section('title')
    Detail {{ $title }}
@endsection

@section('content')
@php
    $a = $applicant;
    $sections = [
        'Data Pribadi' => [
            'Nama Lengkap' => 'nama_lengkap', 'Jenis Kelamin' => 'jenis_kelamin_label', 'NIK' => 'nik', 'No. KK' => 'no_kk',
            'Tempat Lahir' => 'tempat_lahir', 'Tanggal Lahir' => 'tanggal_lahir', 'No. Akta' => 'no_akta', 'Agama' => 'agama', 'Kewarganegaraan' => 'kewarganegaraan',
        ],
        'Alamat dan Kontak' => [
            'Alamat' => 'alamat', 'RT' => 'rt', 'RW' => 'rw', 'Dusun' => 'dusun', 'Kelurahan' => 'kelurahan', 'Kecamatan' => 'kecamatan', 'Kode Pos' => 'kode_pos', 'No. HP' => 'no_hp', 'Email' => 'email',
        ],
        'Data Ayah' => [
            'Nama Ayah' => 'ayah_nama', 'NIK Ayah' => 'ayah_nik', 'Tahun Lahir' => 'ayah_tahun_lahir', 'Pendidikan' => 'ayah_pendidikan', 'Pekerjaan' => 'ayah_pekerjaan', 'Penghasilan' => 'ayah_penghasilan',
        ],
        'Data Ibu' => [
            'Nama Ibu' => 'ibu_nama', 'NIK Ibu' => 'ibu_nik', 'Tahun Lahir' => 'ibu_tahun_lahir', 'Pendidikan' => 'ibu_pendidikan', 'Pekerjaan' => 'ibu_pekerjaan', 'Penghasilan' => 'ibu_penghasilan',
        ],
        'Data Wali' => [
            'Nama Wali' => 'wali_nama', 'NIK Wali' => 'wali_nik', 'Tahun Lahir' => 'wali_tahun_lahir', 'Pendidikan' => 'wali_pendidikan', 'Pekerjaan' => 'wali_pekerjaan', 'Penghasilan' => 'wali_penghasilan',
        ],
        'Data Fisik dan Transportasi' => [
            'Tinggi Badan (cm)' => 'tinggi_badan', 'Berat Badan (kg)' => 'berat_badan', 'Lingkar Kepala (cm)' => 'lingkar_kepala', 'Jarak ke Sekolah (km)' => 'jarak_sekolah', 'Waktu Tempuh' => 'waktu_tempuh', 'Jumlah Saudara' => 'jumlah_saudara',
        ],
        'Prestasi' => [
            'Jenis Prestasi' => 'prestasi_jenis', 'Tingkat' => 'prestasi_tingkat', 'Nama Prestasi' => 'prestasi_nama', 'Tahun' => 'prestasi_tahun', 'Penyelenggara' => 'prestasi_penyelenggara',
        ],
        'Program Kesejahteraan' => ['No. KKS' => 'no_kks', 'No. PKH' => 'no_pkh', 'No. KIP' => 'no_kip'],
        'Asal Sekolah' => ['Asal Sekolah' => 'asal_sekolah', 'No. UN' => 'no_un', 'No. Ijazah' => 'no_ijazah', 'No. SKHUN' => 'no_skhun'],
    ];
@endphp
<div class="content">
    <div class="intro-y flex items-center mt-8 mb-5">
        <h2 class="text-lg font-medium mr-auto">Detail Pendaftar</h2>
        <a href="{{ route('ppdb.applicant') }}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left mr-2"></i> Kembali</a>
    </div>
    <div class="grid grid-cols-12 gap-6">
        <div class="col-span-12 box p-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="text-xl font-semibold">{{ $a->nama_lengkap }}</div>
                    <div class="text-slate-500 mt-1">NIK: {{ $a->nik }} · {{ $a->asal_sekolah }}</div>
                </div>
                @php($statusClass = ['verified' => 'text-success', 'rejected' => 'text-danger', 'pending' => 'text-warning'][$a->status] ?? 'text-slate-500')
                <span class="font-medium {{ $statusClass }}">{{ $a->status_label }}</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-5 pt-4 border-t">
                <div><div class="text-slate-500 text-xs">Jurusan Pilihan</div><div class="font-medium">{{ $a->jurusan->nama_jurusan ?? '-' }}</div></div>
                <div><div class="text-slate-500 text-xs">Gelombang Pendaftaran</div><div class="font-medium">{{ $a->registrationSchedule->name ?? '-' }}</div></div>
                <div><div class="text-slate-500 text-xs">Tanggal Pendaftaran</div><div class="font-medium">{{ optional($a->created_at)->format('d-m-Y H:i') }}</div></div>
            </div>
        </div>
        @foreach($sections as $heading => $fields)
            <div class="col-span-12 box p-5">
                <h3 class="font-semibold text-base mb-4">{{ $heading }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-4">
                    @foreach($fields as $label => $field)
                        @php
                            $value = match($field) {
                                'tanggal_lahir' => optional($a->tanggal_lahir)->format('d-m-Y'),
                                'waktu_tempuh' => $a->waktu_jam . ' jam ' . $a->waktu_menit . ' menit',
                                default => $a->{$field},
                            };
                        @endphp
                        <div class="min-w-0">
                            <div class="text-slate-500 text-xs mb-1">{{ $label }}</div>
                            <div class="font-medium break-words">{{ filled($value) ? $value : '-' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
        <div class="col-span-12 box p-5">
            <h3 class="font-semibold text-base mb-4">Status dan Catatan Admin</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><div class="text-slate-500 text-xs mb-1">Status Pendaftaran</div><div class="font-medium">{{ $a->status_label }}</div></div>
                <div><div class="text-slate-500 text-xs mb-1">Catatan Admin</div><div class="font-medium whitespace-pre-line">{{ $a->catatan_admin ?: '-' }}</div></div>
            </div>
        </div>
    </div>
</div>
@endsection

{{-- Dua tombol: Jadwal Presensi | Jadwal Khusus. $active = 'regular' | 'special' --}}
<div class="flex items-center gap-2">
    <a href="{{ route('core.attendance-schedules') }}"
       class="btn {{ ($active ?? 'regular') === 'regular' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fa fa-clock mr-2"></i> Jadwal Presensi
    </a>
    <a href="{{ route('core.special-schedules') }}"
       class="btn {{ ($active ?? 'regular') === 'special' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fa fa-star mr-2"></i> Jadwal Khusus
    </a>
</div>

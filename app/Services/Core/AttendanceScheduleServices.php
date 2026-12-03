<?php
namespace App\Services\Core;

use App\Helpers\ResponderHelper;
use App\Models\Core\AttendanceSchedule;
use App\Models\Core\SpecialScheduleSlot;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AttendanceScheduleServices
{
    use ResponderHelper;

    protected $model;
    public function __construct()
    {
        $this->model = new AttendanceSchedule();
    }

    function index() 
    {
        $data = $this->model->orderBy('id', 'asc');
        if (auth()->user()->role_id != 1) {
            $data = $data->where('id', '!=', 1);
        }
        return $data->get();
        return $this->model->all();    
    }

    function json() 
    {
        $data = $this->model->orderBy('id', 'asc')->get();
        // return $data;
        $result = [];
        Carbon::setLocale('id');
        
        $hari = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6, 'Minggu' => 0]; 
        foreach ($data as $key => $value) {
            $result[$hari[$value->day_of_week]] = [
                'id'            => $value->id,
                'hari'          => $value->day_of_week,
                'jam_mulai'     => $value->start_time,
                'jam_selesai'   => $value->end_time,
                'status'        => $value->status,
                'now'           => Carbon::parse(Carbon::now())->translatedFormat('l, j F Y')
            ];
        }
        return json_encode($result);    
    }

    /**
     * Query dasar: hanya jadwal bertipe ABSENSI (jadwal tipe lain tidak boleh diubah dari modul ini).
     */
    protected function absensiQuery()
    {
        return $this->model->newQuery()->whereHas('scheduleType', function ($query) {
            $query->where('name', 'ABSENSI');
        });
    }

    function edit($id)
    {
        return $this->absensiQuery()->findOrFail($id);
    }

    function update($request, $id)
    {
        try {
            DB::beginTransaction();

            $find = $this->absensiQuery()->findOrFail($id);

            // Payload update (hari tidak ikut diubah)
            $payload = $this->model->rawPayloadUpdate($request, $find);

            $find->update($payload);
            DB::commit();
            return $this->responseSuccess(200, 'Success.', $find);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseFailed($th->getMessage(), 500);
        }
    }

    public function updateAttendanceSchedule($isDefault = false)
    {
        $now = now();
        $baseTime = $now->copy();
        $day = $now->locale('id')->dayName;

        if ($isDefault) {
            $default = [
                'start_time'     => '07:00',
                'end_time'       => '12:00',
                'tolerance_time' => '07:15',
                'min_check_in'   => '06:00',
                'max_check_in'   => '09:00',
                'min_check_out'  => '11:45',
                'max_check_out'  => '14:00',
                'is_active'      => true,
            ];

            $empty = [
                'start_time'     => null,
                'end_time'       => null,
                'tolerance_time' => null,
                'min_check_in'   => null,
                'max_check_in'   => null,
                'min_check_out'  => null,
                'max_check_out'  => null,
                'is_active'      => false,
            ];

            $schedules = [
                'Senin'  => $default,
                'Selasa' => $default,
                'Rabu'   => $default,
                'Kamis'  => $default,
                'Jumat'  => $empty, // Khusus Jumat diset empty
                'Sabtu'  => $default,
                'Minggu' => $default,
            ];

            foreach ($schedules as $dayName => $attributes) {
                $this->model->updateOrCreate(
                    ['day_of_week' => $dayName],
                    $attributes
                );
            }


            $slot = [
                [
                    'min_check_in'  => '06:00:00',
                    'start_time'    => '07:00:00',
                    'end_time'      => '08:00:00',
                    'max_check_out' => '08:30:00',
                ],
                [
                    'min_check_in'  => '07:00:00',
                    'start_time'    => '08:00:00',
                    'end_time'      => '09:00:00',
                    'max_check_out' => '09:30:00',
                ],
                [
                    'min_check_in'  => '08:30:00',
                    'start_time'    => '09:00:00',
                    'end_time'      => '10:00:00',
                    'max_check_out' => '10:30:00',
                ]
            ];
            foreach (SpecialScheduleSlot::all() as $key => $data) {
                $data->update($slot[$data->id - 1]);
            }

            // Ambil data hari ini tanpa filter is_active = 1 agar hari Jumat/Minggu tetap bisa tampil di tabel command
            return $this->model->where('day_of_week', $day)
                ->whereNull('deleted_at')
                ->first();
        }

        // Mode non-default (testing berdasarkan waktu saat ini)
        $schedule = $this->model->where('day_of_week', $day)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->first();

        $data = [
            'min_check_in'   => $baseTime->copy()->addSeconds(20)->format('H:i:s'),
            'start_time'     => $baseTime->copy()->addSeconds(60)->format('H:i:s'),
            'tolerance_time' => $baseTime->copy()->addSeconds(60)->format('H:i:s'),
            'max_check_in'   => $baseTime->copy()->addSeconds(80)->format('H:i:s'),
            'min_check_out'  => $baseTime->copy()->addSeconds(120)->format('H:i:s'),
            'end_time'       => $baseTime->copy()->addSeconds(120)->format('H:i:s'),
            'max_check_out'  => $baseTime->copy()->addSeconds(140)->format('H:i:s'),
        ];

        if ($schedule) {
            $schedule->update($data);
        }

        $slot = [
            [
                'min_check_in'  => $baseTime->copy()->addSeconds(20)->format('H:i:s'),
                'start_time'    => $baseTime->copy()->addSeconds(40)->format('H:i:s'),
                'end_time'      => $baseTime->copy()->addSeconds(60)->format('H:i:s'),
                'max_check_out' => $baseTime->copy()->addSeconds(80)->format('H:i:s'),
            ],
            [
                'min_check_in'  => $baseTime->copy()->addSeconds(40)->format('H:i:s'),
                'start_time'    => $baseTime->copy()->addSeconds(60)->format('H:i:s'),
                'end_time'      => $baseTime->copy()->addSeconds(80)->format('H:i:s'),
                'max_check_out' => $baseTime->copy()->addSeconds(100)->format('H:i:s'),
            ],
            [
                'min_check_in'  => $baseTime->copy()->addSeconds(60)->format('H:i:s'),
                'start_time'    => $baseTime->copy()->addSeconds(80)->format('H:i:s'),
                'end_time'      => $baseTime->copy()->addSeconds(100)->format('H:i:s'),
                'max_check_out' => $baseTime->copy()->addSeconds(120)->format('H:i:s'),
            ]
        ];

        foreach (SpecialScheduleSlot::all() as $key => $data) {
            $data->update($slot[$data->id - 1]);
        }
        
        return $this->model->where('day_of_week', $day)
                ->whereNull('deleted_at')
                ->first();
    }


}
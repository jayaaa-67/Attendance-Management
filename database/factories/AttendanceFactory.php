<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tanggal' => now()->toDateString(),
            'jam_masuk' => '08:00:00',
            'jam_keluar' => null,
            'status' => AttendanceStatus::Hadir,
            'keterangan' => null,
        ];
    }
}

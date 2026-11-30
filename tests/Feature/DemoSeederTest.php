<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_ten_employees_and_attendance_idempotently(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('users', 10);
        $this->assertSame(10, User::query()->where('role', 'karyawan')->count());
        $this->assertGreaterThan(0, Attendance::query()->count());
        $this->assertSame(10, Attendance::query()->distinct()->count('user_id'));

        $attendanceCount = Attendance::query()->count();

        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('users', 10);
        $this->assertSame($attendanceCount, Attendance::query()->count());
    }

    public function test_demo_seeder_does_nothing_outside_local_or_demo(): void
    {
        $this->app['env'] = 'production';

        (new DemoSeeder)->run();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('attendances', 0);
    }
}

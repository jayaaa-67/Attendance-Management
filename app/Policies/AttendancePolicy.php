<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isKaryawan();
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $user->id === $attendance->user_id;
    }
}

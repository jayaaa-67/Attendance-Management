<?php

namespace App\Http\Requests\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AttendanceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'employee_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
        ];
    }

    protected function prepareForValidation(): void
    {
        $today = now()->toDateString();
        $tanggal = $this->validDate($this->query('tanggal'));
        $dari = $this->validDate($this->query('dari'));
        $sampai = $this->validDate($this->query('sampai'));

        if ($tanggal !== null) {
            $dari = null;
            $sampai = null;
        } elseif ($dari !== null || $sampai !== null) {
            if ($dari !== null && $sampai !== null && $dari > $sampai) {
                $tanggal = $today;
                $dari = null;
                $sampai = null;
            } else {
                $dari ??= $sampai;
                $sampai ??= $dari;
            }
        } else {
            $tanggal = $today;
        }

        $employeeId = filter_var($this->query('employee_id'), FILTER_VALIDATE_INT);

        if (
            $employeeId === false
            || $employeeId < 1
            || ! User::withTrashed()
                ->whereKey($employeeId)
                ->where('role', Role::Karyawan->value)
                ->exists()
        ) {
            $employeeId = null;
        }

        $status = $this->query('status');

        if (
            ! is_string($status)
            || ! in_array($status, array_column(AttendanceStatus::cases(), 'value'), true)
        ) {
            $status = null;
        }

        $this->merge([
            'tanggal' => $tanggal,
            'dari' => $dari,
            'sampai' => $sampai,
            'employee_id' => $employeeId,
            'status' => $status,
        ]);
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date->format('Y-m-d') === $value ? $value : null;
    }
}

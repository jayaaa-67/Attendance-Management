<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class ReportRequest extends FormRequest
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
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'employee_id' => ['nullable', 'integer'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $today = now();

        $month = filter_var($this->query('month'), FILTER_VALIDATE_INT);
        $year = filter_var($this->query('year'), FILTER_VALIDATE_INT);

        if ($month === false || $month < 1 || $month > 12) {
            $month = (int) $today->month;
        }

        if ($year === false || $year < 2000 || $year > (int) $today->year) {
            $year = (int) $today->year;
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

        $this->merge([
            'month' => $month,
            'year' => $year,
            'employee_id' => $employeeId,
        ]);
    }
}

<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKaryawan() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $now = now();

        $this->merge([
            'month' => $this->validInteger($this->query('month'), 1, 12, $now->month),
            'year' => $this->validInteger($this->query('year'), 2000, 2100, $now->year),
        ]);
    }

    private function validInteger(mixed $value, int $minimum, int $maximum, int $default): int
    {
        if (! is_scalar($value) || ! preg_match('/^\d+$/', (string) $value)) {
            return $default;
        }

        $integer = (int) $value;

        return $integer >= $minimum && $integer <= $maximum ? $integer : $default;
    }
}

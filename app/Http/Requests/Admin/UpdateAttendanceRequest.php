<?php

namespace App\Http\Requests\Admin;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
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
            'jam_masuk' => [
                'nullable',
                'date_format:H:i',
                'required_if:status,hadir,terlambat',
                'prohibited_if:status,izin,sakit,cuti',
            ],
            'jam_keluar' => [
                'nullable',
                'date_format:H:i',
                'prohibited_if:status,izin,sakit,cuti',
            ],
            'status' => [
                'required',
                Rule::in(array_column(AttendanceStatus::cases(), 'value')),
            ],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jam_masuk.date_format' => 'Format jam masuk harus HH:MM.',
            'jam_masuk.required_if' => 'Jam masuk wajib diisi untuk status hadir atau terlambat.',
            'jam_masuk.prohibited_if' => 'Status izin, sakit, atau cuti tidak boleh memiliki jam masuk.',
            'jam_keluar.date_format' => 'Format jam keluar harus HH:MM.',
            'jam_keluar.prohibited_if' => 'Status izin, sakit, atau cuti tidak boleh memiliki jam keluar.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status absensi tidak valid.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jam_masuk' => 'jam masuk',
            'jam_keluar' => 'jam keluar',
            'status' => 'status',
            'keterangan' => 'keterangan',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $checkIn = $this->input('jam_masuk');
            $checkOut = $this->input('jam_keluar');

            if (
                is_string($checkIn)
                && is_string($checkOut)
                && preg_match('/^\d{2}:\d{2}$/', $checkIn)
                && preg_match('/^\d{2}:\d{2}$/', $checkOut)
                && $checkOut < $checkIn
            ) {
                $validator->errors()->add(
                    'jam_keluar',
                    'Jam keluar tidak boleh lebih awal dari jam masuk.'
                );
            }
        });
    }
}

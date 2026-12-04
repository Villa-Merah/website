<?php

namespace App\Http\Requests;

use App\Models\Cabang;
use App\Models\Pendaftaran;
use App\Support\PenjagaForm;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePendaftaranRequest extends FormRequest
{
    /**
     * Form pendaftaran terbuka untuk semua pengunjung.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'peran' => ['required', Rule::in(Pendaftaran::PERAN)],
            'kelas' => ['required', Rule::in(Pendaftaran::KELAS)],
            'minat' => ['required', Rule::in(Pendaftaran::MINAT)],
            'cabang' => ['required', Rule::in([...Cabang::query()->pluck('kode'), 'online'])],
            'catatan' => ['nullable', 'string', 'max:500'],
            // Penjaga bot: honeypot harus kosong, token waktu harus sah.
            PenjagaForm::HONEYPOT => ['prohibited'],
            PenjagaForm::TOKEN => ['required', function (string $attribute, mixed $value, Closure $fail): void {
                if ($pesan = PenjagaForm::periksa($value)) {
                    $fail($pesan);
                }
            }],
        ];
    }

    /**
     * Rapikan nomor WhatsApp sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'whatsapp' => preg_replace('/[\s\-()]/', '', (string) $this->input('whatsapp')),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama',
            'whatsapp' => 'nomor WhatsApp',
            'email' => 'email',
            'peran' => 'peran',
            'kelas' => 'kelas',
            'minat' => 'minat jurusan',
            'cabang' => 'cabang',
            'catatan' => 'catatan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'in' => 'Pilih :attribute dari daftar.',
            'max' => ':Attribute maksimal :max karakter.',
            'email' => 'Format :attribute belum benar.',
            'whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
            PenjagaForm::HONEYPOT.'.prohibited' => 'Form tidak valid. Muat ulang halaman lalu kirim lagi.',
            PenjagaForm::TOKEN.'.required' => 'Form tidak valid. Muat ulang halaman lalu kirim lagi.',
        ];
    }
}

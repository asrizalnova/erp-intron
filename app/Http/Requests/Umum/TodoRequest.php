<?php

declare(strict_types=1);

namespace App\Http\Requests\Umum;

use Illuminate\Foundation\Http\FormRequest;

class TodoRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses menu dijaga middleware; kepemilikan tugas dicek di
        // controller, karena itu soal baris mana, bukan halaman mana.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul_tugas' => ['required', 'string', 'min:3', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['judul_tugas' => 'judul tugas'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul_tugas.min' => 'Judul tugas terlalu pendek, tulis minimal 3 karakter.',
        ];
    }
}
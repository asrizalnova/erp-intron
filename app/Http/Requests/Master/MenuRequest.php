<?php

namespace App\Http\Requests\Master;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $menuId = $this->route('menu')?->id;

        return [
            'parent_id' => ['nullable', 'integer', Rule::exists('system_menus', 'id')],
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('system_menus', 'slug')->ignore($menuId),
            ],
            'route' => ['nullable', 'string', 'max:150'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['required', 'boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $menu = $this->route('menu');
            $parentId = $this->input('parent_id');

            // Route harus benar-benar terdaftar supaya menu tidak mengarah ke halaman mati.
            if ($this->filled('route') && ! Route::has((string) $this->input('route'))) {
                $validator->errors()->add('route', 'Nama route tidak terdaftar di aplikasi. Cek routes/web.php.');
            }

            if (! $menu || blank($parentId)) {
                return;
            }

            if ((int) $parentId === $menu->id) {
                $validator->errors()->add('parent_id', 'Menu tidak boleh menjadi induk dari dirinya sendiri.');

                return;
            }

            // Cegah induk melingkar (parent diisi salah satu anaknya sendiri).
            $ancestor = Menu::find($parentId);

            while ($ancestor?->parent_id) {
                if ($ancestor->parent_id === $menu->id) {
                    $validator->errors()->add('parent_id', 'Menu tidak boleh menjadi induk dari turunannya sendiri.');

                    return;
                }

                $ancestor = $ancestor->parent;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'parent_id' => 'menu induk',
            'name' => 'nama menu',
            'slug' => 'slug',
            'route' => 'nama route',
            'icon' => 'ikon',
            'sort_order' => 'urutan',
            'is_active' => 'status',
            'description' => 'keterangan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda minus.',
            'slug.unique' => 'Slug menu sudah digunakan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'slug' => strtolower(trim((string) $this->input('slug'))),
            'parent_id' => $this->filled('parent_id') ? (int) $this->input('parent_id') : null,
        ]);
    }
}

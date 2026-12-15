<?php

namespace App\Http\Requests\Master;

use App\Models\Menu;
use App\Support\PermissionAction;
use Illuminate\Foundation\Http\FormRequest;

class RolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Struktur input:
     * permissions => [ menu_id => [ 'view' => true, 'create' => false, ... ] ]
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['present', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['boolean'],
        ];
    }

    /**
     * Matriks yang sudah dibersihkan: hanya menu dan aksi yang valid.
     *
     * @return array<int, array<string, bool>>
     */
    public function matrix(): array
    {
        $validMenuIds = Menu::pluck('id')->all();
        $result = [];

        foreach ((array) $this->input('permissions', []) as $menuId => $actions) {
            $menuId = (int) $menuId;

            if (! in_array($menuId, $validMenuIds, true) || ! is_array($actions)) {
                continue;
            }

            $row = PermissionAction::emptyMatrix();

            foreach ($actions as $action => $allowed) {
                if (PermissionAction::isValid((string) $action)) {
                    $row[$action] = filter_var($allowed, FILTER_VALIDATE_BOOLEAN);
                }
            }

            // Aksi lain tidak masuk akal tanpa hak lihat, jadi hak lihat ikut dinyalakan.
            if (! $row[PermissionAction::VIEW] && in_array(true, $row, true)) {
                $row[PermissionAction::VIEW] = true;
            }

            $result[$menuId] = $row;
        }

        return $result;
    }
}

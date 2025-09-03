<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

class UserStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Mejor por PERMISO (según tu seeder): "Administrar Usuarios - Usuarios - Crear"
        // Superadmin ya lo tiene todo, así que también pasará por aquí.
        return $this->user()?->can('Administrar Usuarios - Usuarios - Crear') ?? false;
    }

    public function rules(): array
    {
        $isSuper = $this->user()->hasRole('Superadministrador');

        $rules = [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],

            'username' => [
                'required',
                'unique:users,username',
                'regex:/^\d{10}$/', // cédula (10 dígitos)
            ],

            'password' => ['required', 'string', 'min:6', 'confirmed'],

            // rol dinámico existente en tabla roles (Spatie)
            'rol'      => ['required', 'string', Rule::exists('roles', 'name')],
        ];

        if ($isSuper) {
            $rules['camara_id'] = ['required', 'integer', 'exists:camaras,id'];
        } else {
            $rules['camara_id'] = ['prohibited']; // No-super no puede forzar cámara por request
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'username.regex'       => 'El usuario debe ser su número de cédula.',
            'username.unique'      => 'Esta cédula ya está registrada como usuario.',
            'username.required'    => 'La cédula es obligatoria.',

            'camara_id.required'   => 'Debe seleccionar la cámara a la que pertenecerá el usuario.',
            'camara_id.prohibited' => 'No puede elegir una cámara; se asignará automáticamente.',
            'rol.exists'           => 'El rol seleccionado no existe.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $actor = $this->user();

            // 1) Rol destino
            $targetRole = Role::where('name', $this->rol)->first();
            if (!$targetRole) {
                return; // ya falló con Rule::exists
            }

            // ❗ Evitar escalamiento: solo Superadmin puede asignar el rol Superadministrador
            if (!$actor->hasRole('Superadministrador') && $this->rol === 'Superadministrador') {
                $v->errors()->add('rol', 'No puede asignar el rol Superadministrador.');
                return;
            }

            // 2) Cámara destino
            $isSuper      = $actor->hasRole('Superadministrador');
            $destCamaraId = $isSuper ? (int) $this->camara_id : (int) ($actor->camara_id ?? 0);

            if (!$isSuper && !$destCamaraId) {
                $v->errors()->add('rol', 'Su usuario no tiene cámara asignada; no puede crear usuarios.');
                return;
            }

            // 3) Jerarquía por niveles: solo puede asignar roles con level estrictamente mayor al suyo
            if (!$isSuper) {
                $actorMinLevel = $this->actorMinLevel($actor);
                if ($targetRole->level <= $actorMinLevel) {
                    $v->errors()->add('rol', 'No puede asignar roles de igual o mayor jerarquía que la suya.');
                    return;
                }
            }

            // 4) Regla: primero debe existir un Administrador en la cámara para crear Operadores
            if ($this->rol === 'Operador') {
                app(PermissionRegistrar::class)->setPermissionsTeamId($destCamaraId);

                $existeAdmin = User::role('Administrador')
                    ->where('camara_id', $destCamaraId)
                    ->exists();

                if (!$existeAdmin) {
                    $v->errors()->add('rol', 'Primero debe existir un Administrador para esta cámara antes de crear Operadores.');
                }
            }
        });
    }

    /**
     * Devuelve el nivel más alto (menor número) entre los roles del actor.
     * Si no encuentra niveles, retorna 100 (bajo privilegio).
     */
    protected function actorMinLevel(User $actor): int
    {
        $names = $actor->getRoleNames()->toArray();
        if (empty($names)) {
            return 100;
        }
        $min = Role::whereIn('name', $names)->min('level');
        return is_null($min) ? 100 : (int) $min;
    }
}

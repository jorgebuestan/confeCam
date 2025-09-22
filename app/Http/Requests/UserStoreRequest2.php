<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

class UserStoreRequest2 extends FormRequest
{
    public function authorize(): bool
    {
        // La policy del controlador también valida, aquí basta con el permiso
        return $this->user()?->can('Administrar Usuarios - Usuarios - Crear') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $actor   = $this->user();
        $isSuper = $actor?->hasRole('Superadministrador') ?? false;
        $rol     = strtolower((string) $this->input('rol'));

        // Si es Superadmin y está creando un Consultor, permite camara_id vacío/-1 => null
        if ($isSuper && $rol === 'consultor') {
            $cid = $this->input('camara_id');
            if ($cid === '' || $cid === null || $cid === '-1' || $cid === -1) {
                $this->merge(['camara_id' => null]);
            }
        }
    }

    public function rules(): array
    {
        $isSuper = $this->user()->hasRole('Superadministrador');
        $rol     = strtolower((string) $this->input('rol'));

        $rules = [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],

            'username' => [
                'required',
                'unique:users,username',
                'regex:/^\d{10}$/', // cédula (10 dígitos)
            ],

            'password' => ['required', 'string', 'min:6', 'confirmed'],

            // rol existente en tabla roles (Spatie)
            'rol'      => ['required', 'string', Rule::exists('roles', 'name')],
        ];

        if ($isSuper) {
            // Superadmin: cámara requerida para todos los roles EXCEPTO Consultor (puede ser null)
            $rules['camara_id'] = ($rol === 'consultor')
                ? ['nullable', 'integer', 'exists:camaras,id']
                : ['required', 'integer', 'exists:camaras,id'];
        } else {
            // No-super: no puede enviar camara_id por request
            $rules['camara_id'] = ['prohibited'];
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
            'camara_id.exists'     => 'La cámara seleccionada no existe.',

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
                return; // ya lo valida Rule::exists
            }

            // Evitar escalamiento: solo Superadmin puede asignar el rol Superadministrador
            if (!$actor->hasRole('Superadministrador') && $this->rol === 'Superadministrador') {
                $v->errors()->add('rol', 'No puede asignar el rol Superadministrador.');
                return;
            }

            // 2) Cámara destino (para no-super debe existir; para super puede ser null solo si es Consultor)
            $isSuper      = $actor->hasRole('Superadministrador');
            $destCamaraId = $isSuper ? ($this->camara_id ? (int) $this->camara_id : null)
                : (int) ($actor->camara_id ?? 0);

            if (!$isSuper && !$destCamaraId) {
                $v->errors()->add('rol', 'Su usuario no tiene cámara asignada; no puede crear usuarios.');
                return;
            }

            // 3) Jerarquía por niveles: no-super no puede asignar roles de igual/mayor jerarquía
            if (!$isSuper) {
                $actorMinLevel = $this->actorMinLevel($actor);
                if ($targetRole->level <= $actorMinLevel) {
                    $v->errors()->add('rol', 'No puede asignar roles de igual o mayor jerarquía que la suya.');
                    return;
                }
            }

            // 4) Regla de negocio: para crear Operadores debe existir un Administrador en esa cámara
            if ($this->rol === 'Operador') {
                // Aquí sí necesitamos una cámara válida
                if (!$destCamaraId) {
                    $v->errors()->add('camara_id', 'Debe seleccionar la cámara para asignar el rol Operador.');
                    return;
                }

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

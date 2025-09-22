<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Si ya usas ->authorize('update', $user) en el controlador, puedes simplificar:
        // return true;
        return $this->user()?->can('Administrar Usuarios - Usuarios - Editar') ?? false;
    }

    /**
     * Normaliza antes de validar:
     * - camara_id "-1" o "" => null
     * - _target_id con el usuario a editar (soporta {user}, {id}, {usuario})
     */
    protected function prepareForValidation(): void
    {
        $camara = $this->input('camara_id');

        $target = $this->route('user')
            ?? ($this->route('id') ? User::find($this->route('id')) : null)
            ?? ($this->route('usuario') ? User::find($this->route('usuario')) : null);

        $this->merge([
            'camara_id'  => ($camara === '' || $camara === '-1') ? null : $camara,
            '_target_id' => $target?->id,
        ]);
    }

    public function rules(): array
    {
        $actor    = $this->user();
        $isSuper  = $actor->hasRole('Superadministrador');
        $targetId = (int) ($this->_target_id ?? 0);
        $target   = $targetId ? User::find($targetId) : null;

        // Rol final a usar para las reglas (si no envían "rol", usamos el actual del target)
        $incomingRole = $this->input('rol');
        $currentRole  = $target?->getRoleNames()->first();
        $roleToUse    = $incomingRole ?: $currentRole;

        $isConsultor  = ($roleToUse === 'Consultor');

        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($targetId),
            ],
            'username' => [
                'required',
                'regex:/^\d{10}$/',
                Rule::unique('users', 'username')->ignore($targetId),
            ],

            // En update la contraseña es opcional
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],

            // El rol puede ser opcional si no cambia
            'rol'      => ['nullable', 'string', Rule::exists('roles', 'name')],

            // Cámara:
            // - Superadmin + Consultor => nullable
            // - Superadmin + otro rol  => nullable (no required aquí; validamos ausencia real en after())
            // - No-super               => prohibido (se mantiene la del usuario editado)
            'camara_id' => $isSuper
                ? ['nullable', 'integer', 'exists:camaras,id']
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'         => 'Este correo ya está registrado.',
            'username.regex'       => 'El usuario debe ser su número de cédula (10 dígitos).',
            'username.unique'      => 'Esta cédula ya está registrada como usuario.',
            'username.required'    => 'La cédula es obligatoria.',
            'camara_id.required'   => 'Debe seleccionar la cámara.',
            'camara_id.prohibited' => 'No puede elegir una cámara; se asignará automáticamente.',
            'rol.exists'           => 'El rol seleccionado no existe.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $targetId = (int) ($this->_target_id ?? 0);
            if (!$targetId) {
                $v->errors()->add('user', 'Usuario a editar no existe.');
                return;
            }

            $actor   = $this->user();
            $isSuper = $actor->hasRole('Superadministrador');
            $target  = User::find($targetId);

            // Rol final efectivo
            $roleToUse = $this->input('rol') ?: $target?->getRoleNames()->first();

            if ($roleToUse) {
                $targetRole = Role::where('name', $roleToUse)->first();
                if ($targetRole) {
                    // Anti-escalamiento
                    if (!$isSuper && $roleToUse === 'Superadministrador') {
                        $v->errors()->add('rol', 'No puede asignar el rol Superadministrador.');
                        return;
                    }

                    // Jerarquía por niveles (si usas campo 'level' en roles)
                    if (!$isSuper) {
                        $actorMinLevel = $this->actorMinLevel($actor);
                        if ((int) ($targetRole->level ?? 100) <= $actorMinLevel) {
                            $v->errors()->add('rol', 'No puede asignar roles de igual o mayor jerarquía que la suya.');
                            return;
                        }
                    }
                }
            }

            // Cámara efectiva para validaciones que la requieren
            $destCamId = $isSuper
                ? ($this->filled('camara_id') ? (int) $this->camara_id : (int) ($target->camara_id ?? 0))
                : (int) ($target->camara_id ?? 0);

            // Si el rol final NO es Consultor, debemos garantizar que haya una cámara efectiva
            if ($roleToUse !== 'Consultor' && !$destCamId) {
                $v->errors()->add('camara_id', 'Debe seleccionar la cámara.');
                return;
            }

            // Regla: para rol "Operador" debe existir al menos un Administrador en esa cámara
            if ($roleToUse === 'Operador') {
                $pr   = app(PermissionRegistrar::class);
                $prev = $pr->getPermissionsTeamId();

                $pr->setPermissionsTeamId($destCamId);

                $existeAdmin = User::role('Administrador')
                    ->where('camara_id', $destCamId)
                    ->exists();

                // restaurar team
                $pr->setPermissionsTeamId($prev);

                if (!$existeAdmin) {
                    $v->errors()->add('rol', 'Primero debe existir un Administrador para esta cámara antes de crear Operadores.');
                }
            }
        });
    }

    protected function actorMinLevel(User $actor): int
    {
        $names = $actor->getRoleNames()->toArray();
        if (empty($names)) return 100;
        $min = Role::whereIn('name', $names)->min('level');
        return is_null($min) ? 100 : (int) $min;
    }
}

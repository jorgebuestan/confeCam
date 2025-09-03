<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Autoriza por PERMISO. La Policy en el controlador validará pertenencia/cámara.
        return $this->user()?->can('Administrar Usuarios - Usuarios - Editar') ?? false;
    }

    public function rules(): array
    {
        // $this->route('user') puede ser ID o un modelo por route model binding
        $routeUser = $this->route('user');
        $userId    = is_object($routeUser) ? (int) $routeUser->id : (int) $routeUser;

        $isSuper = $this->user()->hasRole('Superadministrador');

        $rules = [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'username' => ['required', 'string', 'regex:/^\d{10}$/', Rule::unique('users', 'username')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],

            // cambio de rol es opcional en update
            'rol'      => ['nullable', 'string', Rule::exists('roles', 'name')],
        ];

        if ($isSuper) {
            // Solo superadmin puede mover de cámara
            $rules['camara_id'] = ['required', 'integer', 'exists:camaras,id'];
        } else {
            $rules['camara_id'] = ['prohibited'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'username.regex'         => 'El usuario debe ser su número de cédula (10 dígitos).',
            'email.unique'           => 'Este correo ya está registrado.',
            'username.unique'        => 'Esta cédula ya está registrada como usuario.',
            'camara_id.required'     => 'Debe seleccionar la cámara.',
            'camara_id.exists'       => 'La cámara seleccionada no existe.',
            'camara_id.prohibited'   => 'No puede cambiar la cámara en esta operación.',
            'rol.exists'             => 'El rol seleccionado no existe.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $actor = $this->user();
            $routeUser = $this->route('user');
            /** @var \App\Models\User $target */
            $target = is_object($routeUser) ? $routeUser : User::find($routeUser);

            if (!$target) {
                $v->errors()->add('user', 'Usuario a editar no existe.');
                return;
            }

            // Si no viene "rol", no hay nada que validar de escalamiento/jerarquía
            if (!$this->filled('rol')) {
                return;
            }

            $newRole = Role::where('name', $this->rol)->first();
            if (!$newRole) {
                return; // ya lo controló la regla exists
            }

            // ❗Evita escalamiento: solo Superadmin puede asignar rol Superadministrador
            if (!$actor->hasRole('Superadministrador') && $this->rol === 'Superadministrador') {
                $v->errors()->add('rol', 'No puede asignar el rol Superadministrador.');
                return;
            }

            // Jerarquía: no puedes asignar un rol de igual/mayor autoridad que tu mínimo nivel
            if (!$actor->hasRole('Superadministrador')) {
                $actorMinLevel = $this->actorMinLevel($actor);
                if (!is_null($newRole->level) && $newRole->level <= $actorMinLevel) {
                    $v->errors()->add('rol', 'No puede asignar roles de igual o mayor jerarquía que la suya.');
                    return;
                }
            }

            // Cámara destino para validar regla de Operador:
            // - Si super cambia de cámara en el mismo update, úsala;
            // - Si no, la cámara actual del usuario editado
            $destCamaraId = $actor->hasRole('Superadministrador')
                ? (int) ($this->input('camara_id') ?? $target->camara_id)
                : (int) ($target->camara_id ?? 0);

            // Regla: debe existir un Administrador en la cámara al convertir a Operador
            if ($this->rol === 'Operador') {
                app(PermissionRegistrar::class)->setPermissionsTeamId($destCamaraId);

                $existeAdmin = User::role('Administrador')
                    ->where('camara_id', $destCamaraId)
                    ->exists();

                if (!$existeAdmin) {
                    $v->errors()->add('rol', 'Primero debe existir un Administrador para esta cámara antes de asignar Operadores.');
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

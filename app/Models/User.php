<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles; // Importa correctamente el trait
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\PermissionRegistrar;
use App\Models\Concerns\ScopesByCamara;


class User extends Authenticatable implements AuthorizableContract
{
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles;
    use Authorizable;
    use ScopesByCamara;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'estado',
        'camara_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function camara(): BelongsTo
    {
        // segundo param = FK en users  (camara_id)
        // tercer param = PK en camaras (por defecto 'id', así que puedes omitirlo)
        return $this->belongsTo(Camara::class, 'camara_id','id');
    }

    public function getDisplayRolesAttribute()
    {
        $pr = app(PermissionRegistrar::class);
        $prev = $pr->getPermissionsTeamId();

        $pr->setPermissionsTeamId($this->camara_id);
        $names = $this->getRoleNames()->values(); // Collection
        $pr->setPermissionsTeamId($prev);

        return $names;
    }
}

<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\User::class => \App\Policies\UserPolicy::class,
        \App\Models\Camara::class => \App\Policies\CamaraPolicy::class,
        \App\Models\DocumentoCamara::class => \App\Policies\DocumentoCamaraPolicy::class,
        \App\Models\Establecimiento::class => \App\Policies\EstablecimientoPolicy::class,
        \App\Models\CamaraObligacion::class => \App\Policies\CamaraObligacionPolicy::class,
        \App\Models\ArchivoObligacionCamara::class => \App\Policies\ArchivoObligacionCamaraPolicy::class,
        \App\Models\Socio::class => \App\Policies\SocioPolicy::class,
        // \App\Models\DocumentoSocio::class => \App\Policies\DocumentoSocioPolicy::class, // lo usaremos en los métodos de subir/ver/eliminar
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}

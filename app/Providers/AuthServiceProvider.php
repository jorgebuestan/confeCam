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
        \App\Models\SolicitudSocio::class => \App\Policies\SolicitudSocioPolicy::class,
        \App\Models\EstablecimientoSocio::class => \App\Policies\EstablecimientoSocioPolicy::class,
        \App\Models\SocioObligacion::class => \App\Policies\SocioObligacionPolicy::class,
        \App\Models\ArchivoObligacionSocio::class => \App\Policies\ArchivoObligacionSocioPolicy::class,
        \App\Models\Entidad::class => \App\Policies\EntidadPolicy::class,
        \App\Models\Obligacion::class => \App\Policies\ObligacionPolicy::class,
        \App\Models\ReporteSociosCamara::class => \App\Policies\ReporteSociosCamaraPolicy::class,
        \Spatie\Permission\Models\Role::class => \App\Policies\RolePolicy::class,
        \App\Models\SocioAdherente::class => \App\Policies\SocioAdherentePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}

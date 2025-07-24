@extends('layouts.app')

@section('pagename', 'Dashboard')

@section('content')
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">

                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Bienvenido al Sistema</h4>
                    </div>

                    <div class="card-body">
                        <p>Has iniciado sesión correctamente en la plataforma de gestión de la <strong>Cámara de
                                Comercio</strong>.</p>

                        <p>Desde el menú lateral izquierdo puedes acceder a los diferentes módulos del sistema:</p>
                        <ul>
                            <li>📋 <strong>Usuarios:</strong> gestión de cuentas y roles.</li>
                            <li>🏢 <strong>Establecimientos:</strong> administración de empresas registradas.</li>
                            <li>📷 <strong>Cámaras:</strong> asignación y mantenimiento.</li>
                            <li>📊 <strong>Reportes:</strong> estadísticas por cámara, socio y obligaciones.</li>
                        </ul>

                        <p>Utiliza las funciones según tu nivel de permisos asignado. Si tienes dudas, contacta con un
                            administrador del sistema.</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

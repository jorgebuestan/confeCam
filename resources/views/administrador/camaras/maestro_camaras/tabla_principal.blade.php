<div class="container">
    <div class="row">
        <div class="col-lg-11 text-end">
            &nbsp;
        </div>
        <div class="col-lg-1">
            <a href="{{ route('dashboard') }}" id="videoLink">
                <button type="button" class="mb-1 mt-1 me-1 btn btn-primary">Regresar</button>
            </a>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12 text-end">
            &nbsp;
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <section class="card" id="w3">
                <header class="card-header">
                    <h2 class="card-title">Gestión de Cámaras</h2>
                </header>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-md-12">
                                    <button class="btn btn-primary mb-3" data-bs-toggle="modal"
                                        data-bs-target="#ModalCamara">Agregar Nuevo Registro</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="row">
                                <div class="col-md-12">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            Estado
                        </div>
                        <div class="col-md-2">
                            <div class="row">
                                <select id="estado_camara" name="estado_camara" class="form-control populate">
                                    <option value=1>Todos</option>
                                    <option value=2>Afiliados</option>
                                    <option value=3>Desafiliados</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-1">
                            &nbsp;
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            &nbsp;
                        </div>
                    </div>
                    <div class="row">
                        <div class="col">
                            <section class="card">
                                <header class="card-header">
                                    <h2 class="card-title">Listado de Cámaras Registradas</h2>
                                </header>
                                <div class="card-body overflow-x-auto max-w-full">
                                    <table class="table table-bordered table-striped mb-0" id="dataTable">
                                        <thead>
                                            <tr>
                                                <th>FECHA DE INSCRIPCIÓN/AFILIACIÓN</th>
                                                <th>RUC</th>
                                                <th>RAZÓN SOCIAL</th>
                                                <th>REPRESENTANTE LEGAL</th>
                                                <th>CÉDULA REP. LEGAL</th>
                                                <!-- <th>Estado</th> -->
                                                <th>FECHA DESAFILIACIÓN</th>
                                                <th>MOTIVO DESAFILIACIÓN</th>
                                                <th>ACCIONES</th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

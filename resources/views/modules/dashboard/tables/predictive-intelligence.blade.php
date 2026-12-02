@hasanyrole('Admin|Almacen')
    <div class="card border-start border-primary border-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="card-title mb-0 text-heading">Inteligencia Predictiva</h5>
                        <span class="badge bg-label-primary rounded-pill">Nuevo</span>
                    </div>
                    <p class="card-subtitle text-muted mb-0 small">
                        Pronóstico de demanda y optimización del inventario Clase A mediante el modelo Prophet
                    </p>
                </div>
            </div>

            <div class="row align-items-center g-4 py-2">
                <div class="col-md-3 col-6 border-end">
                    <h3 class="fw-bold mb-0 text-heading">12</h3>
                    <span class="text-muted small">Productos Clase A</span>
                </div>
                <div class="col-md-3 col-6 border-end">
                    <h3 class="fw-bold mb-0 {{ $alertasRopActivas > 0 ? 'text-warning' : 'text-success' }}">
                        {{ $alertasRopActivas }}
                    </h3>
                    <span class="text-muted small">Alertas ROP activas</span>
                </div>
                <div class="col-md-3 col-6 border-end">
                    <h3 class="fw-bold mb-0 text-primary">{{ $totalStockSeguridad }}</h3>
                    <span class="text-muted small">Unidades en Stock de Seguridad (SS)</span>
                </div>
                <div class="col-md-3 col-12 text-md-end text-start">
                    <a href="{{ route('inventario.pronosticos') }}" class="btn btn-primary rounded-pill px-4">
                        Ver análisis predictivo &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
@endhasanyrole

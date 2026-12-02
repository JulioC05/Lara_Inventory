@extends('layouts.main')

@section('titulo', $titulo ?? 'Inteligencia Predictiva')

@section('content')
    <div class="content-wrapper">
        <div class="container-xxl flex-grow-1 container-p-y">

            {{-- Mensajes de estado --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="icon-base bx bx-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            {{-- BARRAS DE METADATA DE EJECUCIÓN DEL MODELO --}}
            <div class="card mb-4 border-0 shadow-xs bg-label-primary">
                <div class="card-body py-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center flex-wrap gap-3 text-heading">
                            <span class="d-flex align-items-center">
                                <i class="icon-base bx bx-time-five text-primary me-1"></i>
                                <strong>Última ejecución:</strong>
                                {{ \Carbon\Carbon::parse($ultimaEjecucion)->timezone('America/Lima')->format('d/m/Y H:i') }}
                            </span>
                            <span class="text-muted">|</span>
                            <span class="d-flex align-items-center">
                                <i class="icon-base bx bx-line-chart text-info me-1"></i>
                                <strong>Horizonte:</strong> 7 días proyectados
                            </span>
                            <span class="text-muted">|</span>
                            <span class="d-flex align-items-center">
                                <i class="icon-base bx bx-package text-success me-1"></i>
                                <strong>Evaluados:</strong> 12 SKUs Clase A
                            </span>
                            <span class="text-muted">|</span>
                            <span class="badge bg-success rounded-pill d-flex align-items-center gap-1">
                                <span class="badge-dot bg-white"></span> Prophet en línea
                            </span>
                        </div>
                        <form action="{{ route('prophet.sincronizar') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm rounded-pill">
                                <i class="icon-base bx bx-refresh icon-xs me-1"></i> Recalcular con Prophet
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Fila de Cards Resumen de KPIs Predictivos (3 Zonas de Alerta) --}}
            <div class="row g-4 mb-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="card card-border-shadow-danger h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-2 pb-1">
                                <div class="avatar me-2">
                                    <span class="avatar-initial rounded bg-label-danger">
                                        <i class="icon-base bx bx-error-alt fs-4"></i>
                                    </span>
                                </div>
                                <h4 class="ms-1 mb-0 text-danger">{{ $alertasCriticas }}</h4>
                            </div>
                            <p class="mb-1 text-heading fw-medium">Alertas Críticas (Stock ≤ SS)</p>
                            <small class="text-muted">Riesgo inminente de quiebre</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card card-border-shadow-warning h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-2 pb-1">
                                <div class="avatar me-2">
                                    <span class="avatar-initial rounded bg-label-warning">
                                        <i class="icon-base bx bx-cart-add fs-4"></i>
                                    </span>
                                </div>
                                <h4 class="ms-1 mb-0 text-warning">{{ $alertasReabastecer }}</h4>
                            </div>
                            <p class="mb-1 text-heading fw-medium">Alertas Reposición (SS < Stock ≤ ROP)</p>
                                    <small class="text-muted">Generar orden de reposición</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card card-border-shadow-info h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-2 pb-1">
                                <div class="avatar me-2">
                                    <span class="avatar-initial rounded bg-label-info">
                                        <i class="icon-base bx bx-shield-quarter fs-4"></i>
                                    </span>
                                </div>
                                <h4 class="ms-1 mb-0 text-info">{{ $totalStockSeguridad }} u.</h4>
                            </div>
                            <p class="mb-1 text-heading fw-medium">Stock Seguridad Global</p>
                            <small class="text-muted">Colchón estocástico (SS)</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card card-border-shadow-success h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-2 pb-1">
                                <div class="avatar me-2">
                                    <span class="avatar-initial rounded bg-label-success">
                                        <i class="icon-base bx bx-target-lock fs-4"></i>
                                    </span>
                                </div>
                                <h4 class="ms-1 mb-0 text-success">{{ number_format($mapePromedio, 2) }}%</h4>
                            </div>
                            <p class="mb-1 text-heading fw-medium">Precisión Modelo (MAPE)</p>
                            <small class="text-muted">Promedio de error 12 SKUs</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card Principal con Tabla de Productos --}}
            <div class="card">
                <div class="card-datatable text-nowrap">
                    <div class="dt-container dt-bootstrap5">
                        <div class="row card-header flex-column flex-md-row pb-0">
                            <div
                                class="d-md-flex justify-content-between align-items-center dt-layout-start col-md-auto me-auto mt-0">
                                <h5 class="card-title mb-0 text-md-start text-center">Productos Clase A — Inteligencia
                                    Predictiva</h5>
                                <small class="text-muted ms-md-2">Modelo Prophet con evaluación continua</small>
                            </div>
                        </div>
                    </div>

                    <table class="dt-responsive table table-bordered dataTable dtr-column" style="width: 100%;">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Producto / SKU</th>
                                <th>Stock Actual</th>
                                <th>Stock Seguridad</th>
                                <th>ROP</th>
                                <th>Demanda Diaria</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($productos as $p)
                                @php
                                    $rop = $p->pronostico->punto_reorden_rop ?? 0;
                                    $ss = $p->pronostico->stock_seguridad_ss ?? 0;
                                    $dhat = $p->pronostico->demand_forecast_d ?? 0;
                                    $stock = $p->stock;

                                    if ($stock <= $ss) {
                                        $badgeClass = 'bg-label-danger';
                                        $estadoTexto = 'Crítico';
                                    } elseif ($stock <= $rop) {
                                        $badgeClass = 'bg-label-warning';
                                        $estadoTexto = 'Reposición';
                                    } else {
                                        $badgeClass = 'bg-label-success';
                                        $estadoTexto = 'Óptimo';
                                    }
                                @endphp
                                <tr>
                                    <td></td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <strong class="text-heading">{{ $p->nombre }}</strong>
                                            <small class="text-muted">{{ $p->codigo_barras }}</small>
                                        </div>
                                    </td>
                                    <td><span class="fw-bold">{{ $stock }}</span> u.</td>
                                    <td><span class="badge bg-label-secondary me-1">{{ $ss }} u.</span></td>
                                    <td><span class="badge bg-label-info me-1">{{ $rop }} u.</span></td>
                                    <td><span class="fw-semibold text-primary">{{ $dhat }} u./día</span></td>
                                    <td>
                                        <span class="badge {{ $badgeClass }} me-1">
                                            {{ $estadoTexto }}
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" data-bs-toggle="modal"
                                            data-bs-target="#modalAnalisis{{ $p->id }}" class="btn btn-info btn-sm">
                                            <i class="bx bx-show fs-4 me-1"></i> Ver Análisis
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- MODAL DIAGNÓSTICO EN 4 SECTORES --}}
            @foreach ($productos as $p)
                @php
                    $rop = $p->pronostico->punto_reorden_rop ?? 0;
                    $ss = $p->pronostico->stock_seguridad_ss ?? 0;
                    $stock = $p->stock;
                    $dhat = $p->pronostico->demand_forecast_d ?? 0;
                    $leadTime = $p->pronostico->lead_time_dias ?? 2;
                    $sigma = $p->pronostico->sigma_d ?? 0;
                    $mape = $p->pronostico->mape_evaluacion ?? 0;
                    $deficit = max(0, $rop - $stock);

                    // Posición visual coherente con las 3 zonas (0-50% Óptimo, 50-80% Reposición, 80-100% Crítico)
                    if ($stock > $rop) {
                        $ratioOptimo = min(1, ($stock - $rop) / max($rop, 1));
                        $posIndicadorPct = round(45 - $ratioOptimo * 38);
                    } elseif ($stock > $ss) {
                        $ratioRepo = ($rop - $stock) / max($rop - $ss, 1);
                        $posIndicadorPct = round(52 + $ratioRepo * 25);
                    } else {
                        $ratioCrit = $ss > 0 ? ($ss - $stock) / $ss : 1;
                        $posIndicadorPct = round(82 + $ratioCrit * 14);
                    }
                @endphp

                <div class="modal fade" id="modalAnalisis{{ $p->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-label-secondary">
                                <div>
                                    <h5 class="modal-title fw-bold text-heading">{{ $p->nombre }}</h5>
                                    <small class="text-muted">SKU: {{ $p->codigo_barras }} • Clasificación ABC:
                                        <strong>Clase A</strong></small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>

                            <div class="modal-body p-4">

                                {{-- SECTOR A: PROYECCIÓN DE DEMANDA --}}
                                <div class="card border-0 bg-label-secondary mb-4">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="fw-bold text-heading mb-0">A. Proyección de demanda —
                                                {{ $p->nombre }}</h6>
                                            <span class="badge bg-primary">Pronóstico Prophet</span>
                                        </div>
                                        <p class="text-muted small mb-2">
                                            Demanda estimada enfocada en el horizonte de transporte del proveedor (L =
                                            {{ $leadTime }} días). Incluye el intervalo de confianza del 95%.
                                        </p>
                                        <div class="d-flex align-items-center gap-3 mt-3 p-3 bg-white rounded border">
                                            <i class="icon-base bx bx-line-chart fs-1 text-primary"></i>
                                            <div>
                                                <small class="text-muted d-block">Tasa de consumo diaria proyectada durante
                                                    el Lead Time:</small>
                                                <h5 class="fw-bold text-primary mb-0">{{ $dhat }} unidades / día
                                                </h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- SECTOR B: INDICADORES CALCULADOS --}}
                                <div class="mb-4">
                                    <h6 class="fw-bold text-heading mb-3">B. Indicadores calculados</h6>
                                    <div class="table-responsive">
                                        <table class="table table-bordered align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Indicador</th>
                                                    <th class="text-end">Resultado</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>1. Demanda diaria prevista en Lead Time ( d&#770; )</td>
                                                    <td class="text-end fw-bold text-primary">{{ $dhat }} un./día
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>2. Lead Time del proveedor (L)</td>
                                                    <td class="text-end fw-bold">{{ $leadTime }} días</td>
                                                </tr>
                                                <tr>
                                                    <td>3. Desviación del error (&sigma;_d)</td>
                                                    <td class="text-end fw-bold">{{ $sigma }} un.</td>
                                                </tr>
                                                <tr>
                                                    <td>4. Stock de seguridad (SS)</td>
                                                    <td class="text-end fw-bold text-secondary">{{ $ss }} un.
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>5. Punto de reorden (ROP)</td>
                                                    <td class="text-end fw-bold text-info">{{ $rop }} un.</td>
                                                </tr>
                                                <tr>
                                                    <td>6. Stock actual en almacén</td>
                                                    <td class="text-end fw-bold">{{ $stock }} un.</td>
                                                </tr>
                                                <tr class="{{ $deficit > 0 ? 'table-danger' : 'table-success' }}">
                                                    <td>7. Diferencia entre stock actual y ROP (Déficit / Superávit)</td>
                                                    <td
                                                        class="text-end fw-bold {{ $deficit > 0 ? 'text-danger' : 'text-success' }}">
                                                        {{ $stock - $rop }} un.
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                {{-- SECTOR C: COMPORTAMIENTO DEL INVENTARIO (3 Zonas Alineadas + Marcador) --}}
                                <div class="mb-4">
                                    <h6 class="fw-bold text-heading mb-1">C. Comportamiento del inventario</h6>
                                    <p class="text-muted small mb-3">Visualización continua del nivel de inventario sobre
                                        las 3 zonas de control.</p>

                                    <div class="p-3 border rounded-3 bg-white">
                                        <div class="d-flex justify-content-between small text-muted mb-2">
                                            <span>Stock actual: <strong>{{ $stock }} u.</strong></span>
                                            <span>SS: <strong>{{ $ss }} u.</strong> • <span
                                                    class="text-danger fw-bold">ROP: {{ $rop }} u.</span></span>
                                        </div>

                                        {{-- Barra continua dividida en 3 zonas coherentes con el sistema --}}
                                        <div class="position-relative my-3" style="height: 24px;">
                                            <div class="progress w-100 rounded-pill overflow-hidden"
                                                style="height: 100%;">
                                                <div class="progress-bar bg-success" role="progressbar"
                                                    style="width: 50%;" title="Zona Óptima (Stock > ROP)">Óptimo</div>
                                                <div class="progress-bar bg-warning text-dark fw-semibold"
                                                    role="progressbar" style="width: 30%;"
                                                    title="Zona Reposición (SS < Stock ≤ ROP)">Reposición</div>
                                                <div class="progress-bar bg-danger" role="progressbar"
                                                    style="width: 20%;" title="Zona Crítica (Stock ≤ SS)">Crítico</div>
                                            </div>
                                            {{-- Marcador visual de posición del stock actual --}}
                                            <div class="position-absolute top-0 translate-middle-x"
                                                style="left: {{ $posIndicadorPct }}%; height: 28px; margin-top: -2px;"
                                                title="Nivel actual: {{ $stock }} u.">
                                                <div
                                                    style="width: 4px; height: 100%; background-color: #1e293b; border-radius: 2px; box-shadow: 0 0 0 2px #fff;">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-2 small">
                                            @if ($stock <= $ss)
                                                <span class="text-danger fw-bold">
                                                    <i class="bx bx-error-circle me-1"></i> {{ $stock }} unidades
                                                    disponibles. Inventario en zona crítica por debajo del Stock de
                                                    Seguridad.
                                                </span>
                                            @elseif($stock <= $rop)
                                                <span class="text-warning text-dark fw-bold">
                                                    <i class="bx bx-info-circle me-1"></i> {{ $stock }} unidades
                                                    disponibles. Inventario en zona de reposición por debajo del punto de
                                                    reorden.
                                                </span>
                                            @else
                                                <span class="text-success fw-bold">
                                                    <i class="bx bx-check-circle me-1"></i> {{ $stock }} unidades
                                                    disponibles. Inventario por encima del punto de reorden.
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- SECTOR D: RECOMENDACIÓN DEL SISTEMA --}}
                                <div>
                                    <h6 class="fw-bold text-heading mb-2">D. Recomendación del sistema</h6>

                                    @if ($stock <= $ss)
                                        <div class="card border-danger border">
                                            <div class="card-body p-3">
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <span class="badge bg-danger rounded-circle p-1"><i
                                                            class="bx bx-x text-white"></i></span>
                                                    <strong class="text-danger fs-6">Recomendación de reabastecimiento
                                                        crítico</strong>
                                                </div>
                                                <span class="badge bg-label-danger mb-2">Reposición urgente
                                                    requerida</span>
                                                <p class="card-text small text-muted mb-2">
                                                    El inventario actual de <strong>{{ $stock }} unidades</strong>
                                                    está por debajo del Stock de Seguridad (SS = {{ $ss }} u.).
                                                </p>
                                                <hr class="my-2">
                                                <small class="d-block text-heading"><strong>Próxima acción:</strong>
                                                    Generar orden de compra inmediata al proveedor para evitar el quiebre
                                                    inminente de ventas.</small>
                                            </div>
                                        </div>
                                    @elseif($stock <= $rop)
                                        <div class="card border-warning border">
                                            <div class="card-body p-3">
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <span class="badge bg-warning rounded-circle p-1"><i
                                                            class="bx bx-exclamation text-white"></i></span>
                                                    <strong class="text-warning text-dark fs-6">Recomendación de
                                                        reabastecimiento</strong>
                                                </div>
                                                <span class="badge bg-label-warning mb-2">Se sugiere iniciar
                                                    reposición</span>
                                                <p class="card-text small text-muted mb-2">
                                                    El inventario actual de <strong>{{ $stock }} unidades</strong>
                                                    es menor o igual al Punto de Reorden (ROP = {{ $rop }} u.).
                                                </p>
                                                <hr class="my-2">
                                                <small class="d-block text-heading"><strong>Próxima acción:</strong> Emitir
                                                    orden de compra estándar respetando el tiempo de viaje del proveedor (L
                                                    = {{ $leadTime }} días).</small>
                                            </div>
                                        </div>
                                    @else
                                        <div class="card border-success border">
                                            <div class="card-body p-3">
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <span class="badge bg-success rounded-circle p-1"><i
                                                            class="bx bx-check text-white"></i></span>
                                                    <strong class="text-success fs-6">Recomendación de
                                                        abastecimiento</strong>
                                                </div>
                                                <span class="badge bg-label-success mb-2">No requiere reposición
                                                    inmediata</span>
                                                <p class="card-text small text-muted mb-2">
                                                    El inventario actual de <strong>{{ $stock }} unidades</strong>
                                                    supera el punto de reorden calculado de <strong>{{ $rop }}
                                                        unidades</strong>.
                                                </p>
                                                <hr class="my-2">
                                                <small class="d-block text-heading"><strong>Próxima acción:</strong>
                                                    Continuar monitoreando el inventario y recalcular los indicadores cuando
                                                    corresponda.</small>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
    </div>
@endsection

@extends('layouts.main')

@section('titulo', $titulo)
@section('content')
    <div class="content-wrapper">
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="card">
                {{-- Cabecera con título, buscador servidor y botón Nueva venta --}}
                <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <h5 class="card-title mb-0">Ventas</h5>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <form action="{{ route('ventas.index') }}" method="GET" class="d-flex gap-2">
                            <input type="text" name="buscar" value="{{ request('buscar') }}"
                                class="form-control form-control-sm" placeholder="Buscar comprobante o cliente...">
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="bx bx-search"></i>
                            </button>
                            @if (request('buscar'))
                                <a href="{{ route('ventas.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                            @endif
                        </form>

                        <a href="{{ route('ventas.create') }}" class="btn btn-primary btn-sm">
                            <span class="d-flex align-items-center gap-1">
                                <i class="bx bx-plus"></i>
                                <span>Nueva venta</span>
                            </span>
                        </a>
                    </div>
                </div>

                {{-- Tabla responsiva limpia sin conflicto de DataTables --}}
                <div class="table-responsive text-nowrap">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Comprobante</th>
                                <th>Cliente</th>
                                <th>Usuario</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <th width="100">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ventas as $venta)
                                <tr>
                                    <td><strong>{{ $venta->numero_comprobante }}</strong></td>
                                    <td>{{ ucfirst($venta->tipo_comprobante) }}</td>
                                    <td>
                                        @if ($venta->cliente)
                                            @if ($venta->cliente->tipo_persona === 'juridica')
                                                {{ $venta->cliente->razon_social }}
                                            @else
                                                {{ $venta->cliente->nombre_completo ?? $venta->cliente->nombre . ' ' . $venta->cliente->apellido }}
                                            @endif
                                        @else
                                            Cliente Varios
                                        @endif
                                    </td>
                                    <td>{{ $venta->usuario->name ?? 'Sistema' }}</td>
                                    <td class="fw-semibold">S/ {{ number_format($venta->total, 2) }}</td>
                                    <td>
                                        @if ($venta->estado === 'completada')
                                            <span class="badge bg-label-success">Completada</span>
                                        @else
                                            <span class="badge bg-label-danger">Anulada</span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($venta->fecha_venta)->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <a href="{{ route('ventas.show', $venta) }}" class="btn btn-sm btn-info">
                                            <i class="bx bx-show me-1"></i> Ver
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        No se encontraron registros de ventas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pie con conteo y paginación nativa de Laravel (Bootstrap 5) --}}
                <div class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                    <div class="text-muted small">
                        Mostrando <strong>{{ $ventas->firstItem() ?? 0 }}</strong> a
                        <strong>{{ $ventas->lastItem() ?? 0 }}</strong> de
                        <strong>{{ number_format($ventas->total()) }}</strong> ventas
                    </div>
                    <div>
                        {{ $ventas->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

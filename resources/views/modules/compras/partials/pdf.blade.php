<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Orden de Compra - {{ $compra->numero_comprobante ?? 'OC-' . $compra->id }}</title>
    <style>
        @page {
            margin: 24px 28px;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #2b2627;
            font-size: 11.5px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .invoice-box {
            max-width: 780px;
            margin: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
            padding: 0;
        }

        .brand-bar {
            border-left: 4px solid #6b1d2f;
            padding-left: 12px;
        }

        .title {
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 22px;
            font-weight: bold;
            color: #6b1d2f;
            letter-spacing: 0.8px;
            margin: 0;
        }

        .subtitle-brand {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.4px;
            color: #9e7320;
            margin-top: 2px;
        }

        .company-meta {
            font-size: 10.5px;
            color: #555;
            margin-top: 6px;
            line-height: 1.45;
        }

        .comprobante-box {
            border: 2px solid #6b1d2f;
            text-align: center;
            border-radius: 4px;
            overflow: hidden;
        }

        .comprobante-ruc {
            background-color: #faf6f2;
            padding: 6px 8px;
            font-size: 11px;
            font-weight: bold;
            color: #2b2627;
            border-bottom: 1px solid #d9c5b2;
        }

        .comprobante-tipo {
            background-color: #6b1d2f;
            color: #ffffff;
            padding: 7px 8px;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.6px;
        }

        .comprobante-num {
            background-color: #ffffff;
            padding: 8px;
            font-size: 13.5px;
            font-weight: bold;
            color: #6b1d2f;
        }

        .divider-gold {
            height: 2px;
            background-color: #b48327;
            margin: 14px 0;
        }

        .info-tab {
            background-color: #faf8f6;
            border: 1px solid #e5dcd3;
            border-radius: 4px;
            padding: 10px 12px;
            margin-bottom: 16px;
        }

        .info-tab td {
            padding: 3px 4px;
            vertical-align: top;
            font-size: 11px;
        }

        .label {
            font-weight: bold;
            color: #6b1d2f;
            text-transform: uppercase;
            font-size: 10px;
        }

        .details-table {
            margin-top: 8px;
        }

        .details-table th {
            background-color: #6b1d2f;
            color: #ffffff;
            padding: 8px 8px;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 2px solid #b48327;
        }

        .details-table td {
            padding: 8px 8px;
            border-bottom: 1px solid #ece6e0;
            font-size: 11px;
        }

        .details-table tr:nth-child(even) td {
            background-color: #fcfbfa;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .bottom-section {
            margin-top: 16px;
        }

        .obs-box {
            width: 54%;
            float: left;
            font-size: 10.5px;
            color: #555;
            background-color: #faf8f6;
            border-left: 3px solid #b48327;
            padding: 8px 10px;
        }

        .totals-table {
            width: 40%;
            float: right;
            border: 1px solid #e5dcd3;
            border-radius: 4px;
        }

        .totals-table td {
            padding: 6px 10px;
            font-size: 11px;
            border-bottom: 1px solid #f0eae4;
        }

        .totals-table tr.total-row td {
            background-color: #6b1d2f;
            color: #ffffff;
            font-weight: bold;
            font-size: 13px;
            border-bottom: none;
        }

        .badge {
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
        }

        .bg-success {
            background-color: #e6f4ea;
            color: #1e7e34;
            border: 1px solid #b7dfbf;
        }

        .bg-warning {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }

        .bg-danger {
            background-color: #fce8e6;
            color: #c5221f;
            border: 1px solid #f5c2c0;
        }

        .signatures-table {
            margin-top: 48px;
        }

        .signatures-table td {
            width: 50%;
            text-align: center;
            padding: 0 30px;
            font-size: 10px;
            color: #555;
        }

        .sign-line {
            border-top: 1px solid #8c7b75;
            padding-top: 5px;
            margin-top: 25px;
        }

        .footer-legal {
            margin-top: 28px;
            padding-top: 10px;
            border-top: 1px dashed #d5cbc1;
            text-align: center;
            color: #777;
            font-size: 9.5px;
        }
    </style>
</head>

<body>
    <div class="invoice-box">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand-bar">
                        <div class="title">LICORERÍA ECONÓMICA</div>
                        <div class="subtitle-brand">Gestión de Almacén y Abastecimiento</div>
                        <div class="company-meta">
                            Jirón Los Sauces 197, Villa María del Triunfo — Lima, Perú<br>
                            Control de Reposición e Inventario Clase A
                        </div>
                    </div>
                </td>
                <td style="width: 240px;">
                    <div class="comprobante-box">
                        <div class="comprobante-ruc">R.U.C. 10094109049</div>
                        <div class="comprobante-tipo">ORDEN DE COMPRA / INGRESO</div>
                        <div class="comprobante-num">{{ $compra->numero_comprobante ?? 'OC-00' . $compra->id }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="divider-gold"></div>

        <div class="info-tab">
            <table>
                <tr>
                    <td style="width: 56%;">
                        <span class="label">Proveedor:</span> {{ $compra->proveedor->razon_social }}<br>
                        <span class="label">R.U.C. Proveedor:</span> {{ $compra->proveedor->ruc }}<br>
                        <span class="label">Dirección:</span> {{ $compra->proveedor->direccion ?? '-' }}<br>
                        <span class="label">Ejecutivo / Contacto:</span> {{ $compra->proveedor->contacto_nombre ?? '-' }}
                    </td>
                    <td class="text-right" style="width: 44%;">
                        <span class="label">Fecha Pedido:</span>
                        {{ \Carbon\Carbon::parse($compra->fecha_pedido)->format('d/m/Y H:i') }}<br>
                        <span class="label">Fecha Recepción:</span>
                        {{ $compra->fecha_entrega ? \Carbon\Carbon::parse($compra->fecha_entrega)->format('d/m/Y') : 'En tránsito' }}<br>
                        <span class="label">Condición Pago:</span> {{ $compra->metodoPago->nombre }}<br>
                        <span class="label">Estado:</span>
                        @if ($compra->estado === 'recibida')
                            <span class="badge bg-success">RECIBIDA</span>
                        @elseif($compra->estado === 'pendiente')
                            <span class="badge bg-warning">PENDIENTE</span>
                        @else
                            <span class="badge bg-danger">ANULADA</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <table class="details-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 38px;">Ítem</th>
                    <th>Producto / Bebida Solicitada</th>
                    <th class="text-center" style="width: 55px;">Cant.</th>
                    <th class="text-right" style="width: 85px;">Costo Unit.</th>
                    <th class="text-right" style="width: 68px;">I.G.V.</th>
                    <th class="text-right" style="width: 68px;">I.S.C.</th>
                    <th class="text-right" style="width: 90px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($compra->detalles as $index => $detalle)
                    <tr>
                        <td class="text-center">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td><strong>{{ $detalle->producto->nombre }}</strong></td>
                        <td class="text-center">{{ $detalle->cantidad }}</td>
                        <td class="text-right">S/ {{ number_format($detalle->precio_unitario_compra, 2) }}</td>
                        <td class="text-right">S/ {{ number_format($detalle->igv, 2) }}</td>
                        <td class="text-right">S/ {{ number_format($detalle->isc, 2) }}</td>
                        <td class="text-right">S/ {{ number_format($detalle->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="bottom-section">
            <div class="obs-box">
                <strong style="color: #6b1d2f;">Observaciones de Recepción:</strong><br>
                {{ $compra->observaciones ?: 'Verificar integridad de cajas, botellas, precintos de seguridad y fechas de vencimiento al ingreso a almacén.' }}
            </div>

            <table class="totals-table">
                <tr>
                    <td>Valor Compra:</td>
                    <td class="text-right">S/ {{ number_format($compra->subtotal, 2) }}</td>
                </tr>
                <tr>
                    <td>I.G.V. (18%):</td>
                    <td class="text-right">S/ {{ number_format($compra->igv, 2) }}</td>
                </tr>
                <tr>
                    <td>I.S.C. Licores:</td>
                    <td class="text-right">S/ {{ number_format($compra->isc, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>TOTAL ORDEN:</td>
                    <td class="text-right">S/ {{ number_format($compra->total, 2) }}</td>
                </tr>
            </table>
            <div style="clear: both;"></div>
        </div>

        <table class="signatures-table">
            <tr>
                <td>
                    <div class="sign-line">
                        <strong>Responsable de Compras / Almacén</strong><br>
                        {{ $compra->usuario->name }}
                    </div>
                </td>
                <td>
                    <div class="sign-line">
                        <strong>V°B° Gerencia / Conformidad Ingreso</strong><br>
                        Licorería Económica
                    </div>
                </td>
            </tr>
        </table>

        <div class="footer-legal">
            Documento interno de control de abastecimiento y trazabilidad de inventarios &mdash; <strong>Licorería Económica</strong>.
        </div>
    </div>
</body>

</html>
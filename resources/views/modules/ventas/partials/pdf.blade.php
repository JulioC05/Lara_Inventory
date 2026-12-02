<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>{{ strtoupper($venta->tipo_comprobante) }} - {{ $venta->numero_comprobante }}</title>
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

        /* Encabezado Comercial */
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
            letter-spacing: 1.5px;
            color: #9e7320;
            margin-top: 2px;
        }

        .company-meta {
            font-size: 10.5px;
            color: #555;
            margin-top: 6px;
            line-height: 1.45;
        }

        /* Recuadro SUNAT */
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
            font-size: 12.5px;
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

        /* Bloque de Datos del Cliente */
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

        /* Tabla de Detalles */
        .details-table {
            margin-top: 8px;
        }

        .details-table th {
            background-color: #6b1d2f;
            color: #ffffff;
            padding: 8px 9px;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #b48327;
        }

        .details-table td {
            padding: 8px 9px;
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

        /* Totales */
        .bottom-section {
            margin-top: 16px;
        }

        .notes-box {
            width: 54%;
            float: left;
            font-size: 10px;
            color: #666;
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

        .totals-table tr.pago-extra td {
            background-color: #faf8f6;
            font-size: 10.5px;
            color: #555;
        }

        /* Badges de Estado */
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

        .bg-danger {
            background-color: #fce8e6;
            color: #c5221f;
            border: 1px solid #f5c2c0;
        }

        .footer-legal {
            margin-top: 38px;
            padding-top: 10px;
            border-top: 1px dashed #d5cbc1;
            text-align: center;
            color: #777;
            font-size: 9.5px;
            line-height: 1.5;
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
                        <div class="subtitle-brand">Vinos &bull; Piscos &bull; Cervezas &bull; Destilados</div>
                        <div class="company-meta">
                            Jirón Los Sauces 197, Villa María del Triunfo — Lima, Perú<br>
                            Atención al cliente &bull; Venta al por mayor y menor
                        </div>
                    </div>
                </td>
                <td style="width: 235px;">
                    <div class="comprobante-box">
                        <div class="comprobante-ruc">R.U.C. 10094109049</div>
                        <div class="comprobante-tipo">
                            {{ strtoupper($venta->tipo_comprobante) }} ELECTRÓNICA
                        </div>
                        <div class="comprobante-num">{{ $venta->numero_comprobante ?? 'N/A' }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="divider-gold"></div>

        <div class="info-tab">
            <table>
                <tr>
                    <td style="width: 58%;">
                        <span class="label">Cliente:</span>
                        @if ($venta->cliente)
                            @if ($venta->cliente->tipo_persona === 'juridica')
                                {{ $venta->cliente->razon_social }}
                            @else
                                {{ $venta->cliente->nombre_completo }}
                            @endif
                        @else
                            Cliente Varios
                        @endif
                        <br>
                        <span class="label">{{ $venta->cliente->tipo_documento ?? 'DOC.' }}:</span>
                        {{ $venta->cliente->numero_documento ?? '-' }}
                        <br>
                        <span class="label">Contacto:</span>
                        {{ $venta->cliente->telefono ?? ($venta->cliente->email ?? '-') }}
                    </td>
                    <td class="text-right" style="width: 42%;">
                        <span class="label">Fecha Emisión:</span>
                        {{ \Carbon\Carbon::parse($venta->fecha_venta)->format('d/m/Y H:i') }}<br>
                        <span class="label">Forma de Pago:</span>
                        {{ $venta->metodoPago->nombre }}<br>
                        <span class="label">Estado:</span>
                        <span class="badge {{ $venta->estado === 'completada' ? 'bg-success' : 'bg-danger' }}">
                            {{ strtoupper($venta->estado) }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        <table class="details-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 42px;">Ítem</th>
                    <th>Descripción del Producto / Bebida</th>
                    <th class="text-center" style="width: 65px;">Cant.</th>
                    <th class="text-right" style="width: 95px;">P. Unit.</th>
                    <th class="text-right" style="width: 100px;">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($venta->detalles as $index => $detalle)
                    <tr>
                        <td class="text-center">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td><strong>{{ $detalle->producto->nombre }}</strong></td>
                        <td class="text-center">{{ $detalle->cantidad }}</td>
                        <td class="text-right">S/ {{ number_format($detalle->precio_unitario, 2) }}</td>
                        <td class="text-right">S/ {{ number_format($detalle->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="bottom-section">
            <div class="notes-box">
                <strong style="color: #6b1d2f;">Condiciones de Venta:</strong><br>
                &bull; Verifique su mercadería y vuelto antes de retirarse del local.<br>
                &bull; No se aceptan devoluciones de bebidas abiertas o con precinto alterado.<br>
                &bull; <strong>TOMAR BEBIDAS ALCOHÓLICAS EN EXCESO ES DAÑINO (Ley N° 28681).</strong>
            </div>

            <table class="totals-table">
                <tr>
                    <td>Op. Gravada:</td>
                    <td class="text-right">S/ {{ number_format($venta->subtotal, 2) }}</td>
                </tr>
                <tr>
                    <td>I.G.V. (18%):</td>
                    <td class="text-right">S/ {{ number_format($venta->igv, 2) }}</td>
                </tr>
                @if ($venta->descuento > 0)
                    <tr>
                        <td>Descuento:</td>
                        <td class="text-right" style="color: #c5221f;">- S/ {{ number_format($venta->descuento, 2) }}</td>
                    </tr>
                @endif
                <tr class="total-row">
                    <td>TOTAL A PAGAR:</td>
                    <td class="text-right">S/ {{ number_format($venta->total, 2) }}</td>
                </tr>
                @if ($venta->monto_recibido > 0)
                    <tr class="pago-extra">
                        <td>Efectivo Recibido:</td>
                        <td class="text-right">S/ {{ number_format($venta->monto_recibido, 2) }}</td>
                    </tr>
                    <tr class="pago-extra">
                        <td>Vuelto Entregado:</td>
                        <td class="text-right">S/ {{ number_format($venta->vuelto, 2) }}</td>
                    </tr>
                @endif
            </table>
            <div style="clear: both;"></div>
        </div>

        <div class="footer-legal">
            Representación impresa de la {{ strtolower($venta->tipo_comprobante) }} electrónica emitida por <strong>Licorería Económica</strong>.<br>
            Prohibida la venta de bebidas alcohólicas a menores de 18 años. ¡Gracias por su preferencia!
        </div>
    </div>
</body>

</html>
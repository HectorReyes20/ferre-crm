@php
    $companyName = $invoice->user?->companyDisplayName() ?? 'Ferre-CRM';
    $companyRuc = $invoice->user?->company_ruc;
    $issuerName = $invoice->user?->name ?? 'Usuario Emisor';
    $issuerEmail = $invoice->user?->email ?? null;

    $clientName = $invoice->client?->name ?? 'Cliente no registrado';
    $clientTaxId = $invoice->client?->tax_id;
    $clientEmail = $invoice->client?->email;
    $clientAddress = $invoice->client?->address;

    $taxRatePercent = (int) round((float) config('app.tax_rate', 0.18) * 100);
    $subtotal = (float) $invoice->subtotal;
    $taxTotal = (float) $invoice->tax_total;
    $total = (float) $invoice->total;
    $amountPaid = (float) $invoice->amount_paid;
    $pendingBalance = (float) $invoice->pendingBalance();
    $isPaid = $invoice->payment_status === 'paid' || $pendingBalance <= 0.0;

    $amountInWords = null;
    if (class_exists(\NumberFormatter::class)) {
        try {
            $formatter = new \NumberFormatter('es', \NumberFormatter::SPELLOUT);
            $totalCents = (int) round($total * 100);
            $integerPart = intdiv($totalCents, 100);
            $centsPart = str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT);
            $spelled = $formatter->format($integerPart);

            if (is_string($spelled) && $spelled !== '') {
                $amountInWords = 'SON: '.mb_strtoupper($spelled, 'UTF-8').' CON '.$centsPart.'/100 SOLES';
            }
        } catch (\Throwable) {
            $amountInWords = null;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura {{ $invoice->number }} - {{ $companyName }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 15mm 22mm 15mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #18181B;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .bold { font-weight: bold; }

        /* Pie de página fijo dentro del margen inferior reservado de @page */
        .pdf-footer {
            position: fixed;
            bottom: -14mm;
            left: 0;
            right: 0;
            border-top: 1px solid #D4D4D8;
            padding-top: 6px;
            font-size: 7.5pt;
            color: #52525B;
        }

        .page-number:after {
            content: counter(page);
        }

        /* A. Encabezado comercial */
        .brand-bar {
            height: 3px;
            background-color: #4F46E5;
            margin-bottom: 16px;
        }

        .header-table {
            margin-bottom: 20px;
        }

        .company-name {
            font-size: 16pt;
            font-weight: bold;
            color: #18181B;
            line-height: 1.2;
            margin: 0 0 6px 0;
        }

        .company-meta {
            font-size: 8.5pt;
            color: #52525B;
            line-height: 1.5;
        }

        .company-meta strong {
            color: #18181B;
        }

        .doc-box {
            border: 1px solid #D4D4D8;
            border-top: 3px solid #4F46E5;
            background-color: #FAFAFA;
        }

        .doc-box-header {
            background-color: #F4F4F5;
            border-bottom: 1px solid #D4D4D8;
            padding: 8px 12px;
            text-align: center;
        }

        .doc-type {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: #4F46E5;
            margin-bottom: 2px;
        }

        .doc-number {
            font-size: 14pt;
            font-weight: bold;
            color: #18181B;
            letter-spacing: 0.4px;
        }

        .doc-box-body {
            padding: 8px 12px;
            font-size: 8.5pt;
            color: #52525B;
        }

        .doc-meta-row td {
            padding: 2px 0;
            vertical-align: top;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            border: 1px solid #D4D4D8;
        }

        .status-paid {
            color: #166534;
            border-color: #166534;
            background-color: #F0FDF4;
        }

        .status-pending {
            color: #92400E;
            border-color: #92400E;
            background-color: #FFFBEB;
        }

        /* B. Información del cliente */
        .section-card {
            border: 1px solid #D4D4D8;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }

        .section-card-header {
            background-color: #F4F4F5;
            border-bottom: 1px solid #D4D4D8;
            padding: 6px 12px;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.9px;
            text-transform: uppercase;
            color: #52525B;
        }

        .section-card-body {
            padding: 10px 12px;
        }

        .client-name {
            font-size: 11pt;
            font-weight: bold;
            color: #18181B;
            margin-bottom: 4px;
        }

        .client-meta-table td {
            padding: 2px 0;
            font-size: 8.5pt;
            color: #52525B;
            vertical-align: top;
        }

        .client-meta-label {
            width: 135px;
            white-space: nowrap;
            font-weight: bold;
            color: #18181B;
            padding-right: 8px;
        }

        /* C. Tabla de productos */
        .items-table {
            margin-bottom: 20px;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table thead th {
            background-color: #F4F4F5;
            border-top: 1.5px solid #18181B;
            border-bottom: 1.5px solid #4F46E5;
            padding: 8px 10px;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #18181B;
        }

        .items-table tbody tr {
            page-break-inside: avoid;
        }

        .items-table tbody tr.row-alt {
            background-color: #FAFAFA;
        }

        .items-table tbody td {
            padding: 8px 10px;
            border-bottom: 1px solid #D4D4D8;
            font-size: 9pt;
            vertical-align: top;
            color: #18181B;
        }

        .items-table tbody td.num {
            color: #52525B;
            white-space: nowrap;
        }

        .items-table tbody td.amount {
            font-weight: bold;
            color: #18181B;
            white-space: nowrap;
        }

        /* D. Resumen económico e Importe en letras */
        .summary-wrapper {
            page-break-inside: avoid;
            margin-top: 4px;
        }

        .words-box {
            border: 1px solid #D4D4D8;
            background-color: #F4F4F5;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        .words-label {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #52525B;
            margin-bottom: 3px;
        }

        .words-text {
            font-size: 8.5pt;
            font-weight: bold;
            color: #18181B;
            line-height: 1.35;
        }

        .payment-note {
            border-left: 3px solid #D4D4D8;
            padding: 6px 10px;
            font-size: 8pt;
            color: #52525B;
            line-height: 1.4;
        }

        .payment-note-paid {
            border-left-color: #166534;
        }

        .payment-note-pending {
            border-left-color: #92400E;
        }

        .payment-note strong {
            color: #18181B;
        }

        .totals-table {
            border: 1px solid #D4D4D8;
        }

        .totals-table td {
            padding: 7px 12px;
            font-size: 9pt;
            border-bottom: 1px solid #E4E4E7;
        }

        .totals-label {
            color: #52525B;
            text-align: left;
        }

        .totals-value {
            color: #18181B;
            font-weight: bold;
            text-align: right;
            white-space: nowrap;
        }

        .totals-grand td {
            background-color: #F4F4F5;
            border-top: 1.5px solid #18181B;
            border-bottom: 1.5px solid #4F46E5;
            padding: 10px 12px;
            font-size: 11pt;
            font-weight: bold;
        }

        .totals-grand .totals-label {
            color: #18181B;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            font-size: 9.5pt;
        }

        .totals-grand .totals-value {
            color: #4F46E5;
            font-size: 11.5pt;
        }

        .totals-paid td {
            color: #166534;
        }

        .totals-paid .totals-value {
            color: #166534;
        }

        .totals-pending td {
            background-color: #FFFBEB;
            border-top: 1px solid #D4D4D8;
            border-bottom: none;
            color: #92400E;
            font-weight: bold;
        }

        .totals-pending .totals-value {
            color: #92400E;
            font-size: 10pt;
        }

        .totals-settled td {
            background-color: #F0FDF4;
            border-top: 1px solid #D4D4D8;
            border-bottom: none;
            color: #166534;
            font-weight: bold;
            font-size: 8.5pt;
        }
    </style>
</head>
<body>
    <!-- F. Pie de página fijo en el margen inferior de todas las páginas -->
    <div class="pdf-footer">
        <table>
            <tr>
                <td class="text-left">
                    Documento generado por Ferre-CRM &middot; Moneda: Soles Peruanos (PEN - S/)
                </td>
                <td class="text-right nowrap">
                    Página <span class="page-number"></span>
                </td>
            </tr>
        </table>
    </div>

    <div class="brand-bar"></div>

    <!-- A. Encabezado comercial -->
    <table class="header-table">
        <tr>
            <td style="width: 56%; vertical-align: top; padding-right: 16px;">
                <div class="company-name">{{ $companyName }}</div>
                <div class="company-meta">
                    @if (filled($companyRuc))
                        <div><strong>RUC:</strong> {{ $companyRuc }}</div>
                    @endif
                    <div><strong>Emitido por:</strong> {{ $issuerName }}</div>
                    @if (filled($issuerEmail))
                        <div><strong>Correo:</strong> {{ $issuerEmail }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 44%; vertical-align: top;">
                <table class="doc-box">
                    <tr>
                        <td class="doc-box-header">
                            <div class="doc-type">Factura</div>
                            <div class="doc-number">{{ $invoice->number }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="doc-box-body">
                            <table class="doc-meta-row">
                                <tr>
                                    <td class="bold" style="color: #18181B;">Fecha de emisión:</td>
                                    <td class="text-right nowrap">{{ $invoice->issue_date->format('d/m/Y') }}</td>
                                </tr>
                                <tr>
                                    <td class="bold" style="color: #18181B; padding-top: 4px;">Condición:</td>
                                    <td class="text-right nowrap" style="padding-top: 4px;">
                                        @if ($isPaid)
                                            <span class="status-pill status-paid">Pagado</span>
                                        @else
                                            <span class="status-pill status-pending">Fiado (Por cobrar)</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- B. Información del cliente -->
    <table class="section-card">
        <tr>
            <td class="section-card-header">Datos del Cliente</td>
        </tr>
        <tr>
            <td class="section-card-body">
                <div class="client-name">{{ $clientName }}</div>
                @if (filled($clientTaxId) || filled($clientEmail) || filled($clientAddress))
                    <table class="client-meta-table">
                        @if (filled($clientTaxId))
                            <tr>
                                <td class="client-meta-label">RUC / DNI:</td>
                                <td>{{ $clientTaxId }}</td>
                            </tr>
                        @endif
                        @if (filled($clientEmail))
                            <tr>
                                <td class="client-meta-label">Correo electrónico:</td>
                                <td>{{ $clientEmail }}</td>
                            </tr>
                        @endif
                        @if (filled($clientAddress))
                            <tr>
                                <td class="client-meta-label">Dirección:</td>
                                <td>{{ $clientAddress }}</td>
                            </tr>
                        @endif
                    </table>
                @endif
            </td>
        </tr>
    </table>

    <!-- C. Tabla de productos -->
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 50%;">Producto / Descripción</th>
                <th class="text-right nowrap" style="width: 14%;">Cantidad</th>
                <th class="text-right nowrap" style="width: 18%;">Precio Unit.</th>
                <th class="text-right nowrap" style="width: 18%;">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td>{{ $item->description }}</td>
                    <td class="text-right num">{{ number_format((float) $item->quantity, 2, '.', ',') }}</td>
                    <td class="text-right num">S/&nbsp;{{ number_format((float) $item->unit_price, 2, '.', ',') }}</td>
                    <td class="text-right amount">S/&nbsp;{{ number_format((float) $item->line_total, 2, '.', ',') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- D. Resumen económico + E. Importe en letras -->
    <table class="summary-wrapper">
        <tr>
            <td style="width: 48%; vertical-align: top; padding-right: 16px;">
                @if (filled($amountInWords))
                    <div class="words-box">
                        <div class="words-label">Importe en letras</div>
                        <div class="words-text">{{ $amountInWords }}</div>
                    </div>
                @endif

                @if ($isPaid)
                    <div class="payment-note payment-note-paid">
                        <strong>Estado del comprobante: PAGADO</strong><br>
                        El importe total ha sido cancelado en su totalidad en Soles Peruanos (S/).
                    </div>
                @else
                    <div class="payment-note payment-note-pending">
                        <strong>Estado del comprobante: FIADO (POR COBRAR)</strong><br>
                        Saldo pendiente sujeto a cancelación mediante abonos parciales o pago total.
                    </div>
                @endif
            </td>
            <td style="width: 52%; vertical-align: top;">
                <table class="totals-table">
                    <tr>
                        <td class="totals-label">Subtotal</td>
                        <td class="totals-value">S/&nbsp;{{ number_format($subtotal, 2, '.', ',') }}</td>
                    </tr>
                    <tr>
                        <td class="totals-label">IGV ({{ $taxRatePercent }}%)</td>
                        <td class="totals-value">S/&nbsp;{{ number_format($taxTotal, 2, '.', ',') }}</td>
                    </tr>
                    <tr class="totals-grand">
                        <td class="totals-label">Total Factura</td>
                        <td class="totals-value">S/&nbsp;{{ number_format($total, 2, '.', ',') }}</td>
                    </tr>
                    <tr class="totals-paid">
                        <td class="totals-label">Monto abonado</td>
                        <td class="totals-value">S/&nbsp;{{ number_format($amountPaid, 2, '.', ',') }}</td>
                    </tr>
                    @if ($pendingBalance > 0)
                        <tr class="totals-pending">
                            <td class="totals-label">Saldo pendiente (Fiado)</td>
                            <td class="totals-value">S/&nbsp;{{ number_format($pendingBalance, 2, '.', ',') }}</td>
                        </tr>
                    @else
                        <tr class="totals-settled">
                            <td class="totals-label">Saldo pendiente</td>
                            <td class="totals-value">S/&nbsp;0.00 (Cancelado)</td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

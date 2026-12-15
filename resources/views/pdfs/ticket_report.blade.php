<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de Reporte</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            margin: 0;
            padding: 0;
            color: #000;
            width: 100%;
        }
        .container {
            width: 100%;
            padding: 5px;
            box-sizing: border-box;
        }
        h2, h3, h4, p {
            margin: 0;
            padding: 0;
            text-align: center;
        }
        h2 { font-size: 16px; margin-bottom: 5px; }
        .divider {
            border-top: 1px dashed #000;
            margin: 5px 0;
            width: 100%;
        }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .item-row {
            width: 100%;
            margin-bottom: 2px;
        }
        .item-name {
            font-weight: bold;
            display: block;
        }
        .item-details {
            display: table;
            width: 100%;
        }
        .qty { display: table-cell; width: 15%; text-align: left; }
        .price { display: table-cell; width: 40%; text-align: center; }
        .total { display: table-cell; width: 45%; text-align: right; }
        
        .ticket-header { margin-bottom: 10px; }
        .sale-block {
            margin-bottom: 15px;
            page-break-inside: avoid;
        }
        .total-row {
            display: table;
            width: 100%;
            font-weight: bold;
            margin-top: 2px;
        }
        .total-label { display: table-cell; text-align: left; }
        .total-value { display: table-cell; text-align: right; }
        
        .grand-total {
            font-size: 14px;
            margin-top: 10px;
            border-top: 2px solid #000;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="ticket-header">
            <h2>ARCOX</h2>
            <p><strong>REPORTE DETALLADO (TICKET)</strong></p>
            <div class="divider"></div>
            <p class="text-left"><strong>TIPO:</strong> {{ $reportType == '0' ? 'VENTA POR DÍA' : 'VENTAS POR FECHAS' }}</p>
            <p class="text-left"><strong>FECHA:</strong> {{ $reportType == '0' ? $today : "$formatFrom AL $formatTo" }}</p>
            @if($seller_name)
            <p class="text-left"><strong>VENDEDOR:</strong> {{ $seller_name }}</p>
            @endif
            @if(request()->query('user_id') && !$seller_name)
            <p class="text-left"><strong>VENDEDOR ID:</strong> {{ request()->query('user_id') }}</p>
            @endif
            <p class="text-left"><strong>GENERADO:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</p>
        </div>

        <div class="divider"></div>
        <h3 style="margin-top: 5px; margin-bottom: 5px;">DESGLOSE DE VENTAS</h3>
        <div class="divider"></div>

        @php
            $globalTotal = 0;
            $globalItems = 0;
        @endphp

        @if(count($sales) > 0)
            @foreach($sales as $sale)
                @php
                    $blockStyle = $sale->status == 'cancelled' ? 'background-color: #f8d7da; padding: 5px; border-radius: 3px;' : ($sale->status == 'pending' ? 'background-color: #e2e3e5; padding: 5px; border-radius: 3px;' : '');
                @endphp
                <div class="sale-block" style="{{ $blockStyle }}">
                    <p class="text-left"><strong>FOLIO:</strong> #{{ $sale->id }}</p>
                    <p class="text-left"><strong>CLIENTE:</strong> {{ $sale->client ? $sale->client->name : 'Anónimo' }}</p>
                    <p class="text-left"><strong>VENDEDOR:</strong> {{ $sale->seller ? $sale->seller->name : 'N/A' }}</p>
                    <p class="text-left"><strong>FECHA:</strong> {{ \Carbon\Carbon::parse($sale->created_at)->format('d/m/Y H:i') }}</p>
                    <p class="text-left"><strong>ESTADO:</strong> 
                        @if($sale->status == 'paid')
                            PAGADO
                        @elseif($sale->status == 'pending')
                            PENDIENTE
                        @elseif($sale->status == 'cancelled')
                            CANCELADO
                        @else
                            {{ strtoupper($sale->status) }}
                        @endif
                    </p>
                    
                    <div style="margin-top: 4px; border-bottom: 1px dotted #ccc; margin-bottom: 4px;"></div>
                    
                    @foreach($sale->details as $detail)
                        @php
                            $itemHighlight = $detail->discount > 0 ? 'background-color: cornflowerblue; color: #ffffff; padding: 3px; border-radius: 2px;' : '';
                        @endphp
                        <div class="item-row" style="{{ $itemHighlight }}">
                            <span class="item-name">{{ $detail->product->name ?? 'Producto Desconocido' }}</span>
                            <div class="item-details">
                                <span class="qty">{{ $detail->quantity }}x</span>
                                <span class="price">${{ number_format($detail->price, 2) }}</span>
                                <span class="total">${{ number_format($detail->price * $detail->quantity, 2) }}</span>
                            </div>
                            @if($detail->discount > 0)
                            <div class="item-details" style="font-size: 0.9em; color: #ffffff;">
                                <span class="qty"></span>
                                <span class="price">Desc. Aplic:</span>
                                <span class="total">-${{ number_format($detail->discount, 2) }}</span>
                            </div>
                            @endif
                        </div>
                    @endforeach

                    <div style="margin-top: 4px; border-top: 1px dotted #ccc; padding-top: 2px;"></div>
                    
                    <div class="total-row">
                        <span class="total-label">Subtotal:</span>
                        <span class="total-value">${{ number_format($sale->total_before_discounts, 2) }}</span>
                    </div>
                    
                    @php
                        $totalDiscount = $sale->discount_for_gift_products + $sale->discount_for_purchase_quantity + $sale->discount_for_products;
                    @endphp
                    
                    @if($totalDiscount > 0)
                    <div class="total-row" style="font-weight: normal; font-size: 0.9em;">
                        <span class="total-label">Descuentos:</span>
                        <span class="total-value">-${{ number_format($totalDiscount, 2) }}</span>
                    </div>
                    @endif

                    <div class="total-row" style="font-size: 13px;">
                        <span class="total-label">TOTAL VENTA:</span>
                        <span class="total-value">${{ number_format($sale->total, 2) }}</span>
                    </div>

                    @php
                        if($sale->status == 'paid') {
                            $globalTotal += $sale->total;
                            $globalItems += $sale->items;
                        }
                    @endphp
                </div>
                <div class="divider"></div>
            @endforeach
        @else
            <p style="margin: 20px 0;">No se encontraron ventas para este reporte.</p>
        @endif

        @php
            $globalExpenses = isset($bills) ? $bills->sum('total_expenses') : 0;
        @endphp
        <div class="grand-total">
            <div class="total-row">
                <span class="total-label" style="font-size: 12px;">ARTÍCULOS TOTALES:</span>
                <span class="total-value" style="font-size: 12px;">{{ $globalItems }}</span>
            </div>
            <div class="total-row">
                <span class="total-label">GRAN TOTAL (PAGADAS):</span>
                <span class="total-value">${{ number_format($globalTotal, 2) }}</span>
            </div>
            @if(isset($bills))
            <div class="total-row">
                <span class="total-label" style="font-size: 12px;">GASTOS TOTALES:</span>
                <span class="total-value" style="font-size: 12px;">-${{ number_format($globalExpenses, 2) }}</span>
            </div>
            <div class="total-row">
                <span class="total-label">NETO (VENTAS - GASTOS):</span>
                <span class="total-value">${{ number_format($globalTotal - $globalExpenses, 2) }}</span>
            </div>
            @endif
        </div>

    </div>
</body>
</html>

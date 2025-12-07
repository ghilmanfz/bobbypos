<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $sale->invoice_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.4;
            color: #000;
            background: #fff;
        }
        
        .receipt {
            width: 80mm;
            max-width: 300px;
            margin: 0 auto;
            padding: 10px;
            background: white;
        }
        
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .store-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .store-info {
            font-size: 10px;
            margin-bottom: 2px;
        }
        
        .invoice-info {
            margin-bottom: 10px;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        
        .items {
            margin-bottom: 10px;
        }
        
        .item {
            margin-bottom: 5px;
        }
        
        .item-name {
            font-weight: bold;
        }
        
        .item-details {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }
        
        .totals {
            border-top: 1px dashed #000;
            padding-top: 10px;
            margin-bottom: 10px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        
        .grand-total {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 5px 0;
            margin: 5px 0;
        }
        
        .payment {
            margin-bottom: 10px;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
        }
        
        .footer {
            text-align: center;
            font-size: 10px;
            margin-top: 10px;
        }
        
        @media print {
            body {
                margin: 0;
            }
            .receipt {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 5px;
            }
            .no-print {
                display: none;
            }
        }
        
        .print-btn {
            text-align: center;
            margin: 20px 0;
        }
        
        .btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Header Toko -->
        <div class="header">
            <div class="store-name">{{ $sale->outlet->name ?? 'POS SYSTEM' }}</div>
            @if($sale->outlet->address)
            <div class="store-info">{{ $sale->outlet->address }}</div>
            @endif
            @if($sale->outlet->phone)
            <div class="store-info">Telp: {{ $sale->outlet->phone }}</div>
            @endif
        </div>

        <!-- Info Invoice -->
        <div class="invoice-info">
            <div class="info-row">
                <span>No. Invoice:</span>
                <span>{{ $sale->invoice_number }}</span>
            </div>
            <div class="info-row">
                <span>Tanggal:</span>
                <span>{{ $sale->sale_date->format('d/m/Y H:i') }}</span>
            </div>
            <div class="info-row">
                <span>Kasir:</span>
                <span>{{ $sale->user->name }}</span>
            </div>
            @if($sale->customer)
            <div class="info-row">
                <span>Customer:</span>
                <span>{{ $sale->customer->name }}</span>
            </div>
            @endif
        </div>

        <!-- Items -->
        <div class="items">
            @foreach($sale->saleItems as $item)
            <div class="item">
                <div class="item-name">{{ $item->product->name }}</div>
                <div class="item-details">
                    <span>{{ number_format($item->quantity, 0, ',', '.') }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                    <span>Rp {{ number_format($item->quantity * $item->unit_price, 0, ',', '.') }}</span>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Totals -->
        <div class="totals">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</span>
            </div>
            @if(($sale->customer_discount_amount ?? 0) > 0)
            <div class="total-row">
                <span>Diskon Member ({{ number_format($sale->customer_discount_percentage ?? 0, 1) }}%):</span>
                <span>- Rp {{ number_format($sale->customer_discount_amount, 0, ',', '.') }}</span>
            </div>
            @endif
            @if(($sale->manual_discount_amount ?? 0) > 0)
            <div class="total-row">
                <span>Diskon Tambahan ({{ number_format($sale->manual_discount_percentage ?? 0, 1) }}%):</span>
                <span>- Rp {{ number_format($sale->manual_discount_amount, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($sale->discount_amount > 0)
            <div class="total-row" style="font-weight: bold;">
                <span>Total Diskon:</span>
                <span>- Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($sale->tax_amount > 0)
            <div class="total-row">
                <span>Pajak (11%):</span>
                <span>Rp {{ number_format($sale->tax_amount, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="total-row grand-total">
                <span>TOTAL:</span>
                <span>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Payment -->
        <div class="payment">
            @foreach($sale->payments as $payment)
            <div class="total-row">
                <span>{{ ucfirst($payment->payment_method) }}:</span>
                <span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
            </div>
            @endforeach
            @php
                $totalPaid = $sale->payments->sum('amount');
                $change = $totalPaid - $sale->total_amount;
            @endphp
            @if($change > 0)
            <div class="total-row">
                <span>Kembalian:</span>
                <span>Rp {{ number_format($change, 0, ',', '.') }}</span>
            </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="footer">
            <div>Terima kasih atas kunjungan Anda!</div>
            <div>{{ now()->format('d/m/Y H:i:s') }}</div>
            @if($sale->settlement_status === 'settled')
            <div style="margin-top: 5px;">*** SETTLED ***</div>
            @endif
        </div>
    </div>

    <!-- Print Button -->
    <div class="print-btn no-print">
        <button class="btn" onclick="window.print()">Print Receipt</button>
        <button class="btn" onclick="window.close()" style="background: #6c757d; margin-left: 10px;">Close</button>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            // Optional: Auto print
            // window.print();
        }
    </script>
</body>
</html>
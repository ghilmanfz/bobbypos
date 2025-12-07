<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Barcode - {{ $product->name }}</title>
    <style>
        @page {
            size: 80mm 40mm;
            margin: 0;
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 40mm;
        }
        
        .barcode-container {
            text-align: center;
            width: 100%;
        }
        
        .product-name {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .barcode-wrapper {
            margin: 5px 0;
        }
        
        .barcode-wrapper svg {
            max-width: 70mm;
            height: auto;
        }
        
        .product-info {
            font-size: 10px;
            margin-top: 3px;
        }
        
        .sku {
            font-weight: bold;
        }
        
        .price {
            font-size: 11px;
            font-weight: bold;
            margin-top: 2px;
        }
        
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="barcode-container">
        <div class="product-name">{{ $product->name }}</div>
        <div class="barcode-wrapper">
            {!! $barcode !!}
        </div>
        <div class="product-info">
            <div class="sku">SKU: {{ $product->sku }}</div>
            <div class="price">Rp {{ number_format($product->retail_price, 0, ',', '.') }}</div>
        </div>
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>

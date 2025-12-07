<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'POS System') }} - Dashboard</title>
    
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
        }
        .btn-success {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            border: none;
            border-radius: 10px;
        }
        .btn-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-cash-register me-2"></i>
                Berkah Selalu Cell
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>
                    Welcome, {{ Auth::user()->name }}!
                </span>
                <a class="nav-link" href="{{ route('logout') }}" 
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <h2 class="text-center mb-5">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Dashboard 
                </h2>
            </div>
        </div>

        <div class="row g-4">
            <!-- POS Interface -->
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3">
                            <i class="fas fa-cash-register fa-3x text-success"></i>
                        </div>
                        <h5 class="card-title">Point of Sale</h5>
                        <p class="card-text flex-grow-1">
                            Akses interface kasir untuk melakukan transaksi penjualan, scan barcode, dan proses pembayaran.
                        </p>
                        <a href="{{ route('pos.index') }}" class="btn btn-success btn-lg">
                            <i class="fas fa-shopping-cart me-2"></i>
                            Buka POS
                        </a>
                    </div>
                </div>
            </div>

            <!-- Admin Panel -->
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3">
                            <i class="fas fa-cogs fa-3x text-primary"></i>
                        </div>
                        <h5 class="card-title">Admin Panel</h5>
                        <p class="card-text flex-grow-1">
                            Kelola produk, kategori, pelanggan, laporan penjualan, dan pengaturan sistem.
                        </p>
                        <a href="/admin" class="btn btn-primary btn-lg" target="_blank">
                            <i class="fas fa-tools me-2"></i>
                            Admin Panel
                        </a>
                    </div>
                </div>
            </div>

            <!-- Reports -->
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3">
                            <i class="fas fa-chart-bar fa-3x text-info"></i>
                        </div>
                        <h5 class="card-title">Laporan</h5>
                        <p class="card-text flex-grow-1">
                            Lihat laporan penjualan harian, bulanan, produk terlaris, dan analisis bisnis.
                        </p>
                        <a href="/admin" class="btn btn-info btn-lg" target="_blank">
                            <i class="fas fa-chart-line me-2"></i>
                            Lihat Laporan
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="row mt-5">
            <div class="col-12">
                <h4 class="text-center mb-4">Quick Stats</h4>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-box fa-2x text-primary mb-2"></i>
                        <h5>{{ \App\Models\Product::count() }}</h5>
                        <small class="text-muted">Total Produk</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-users fa-2x text-success mb-2"></i>
                        <h5>{{ \App\Models\Customer::count() }}</h5>
                        <small class="text-muted">Total Pelanggan</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-receipt fa-2x text-warning mb-2"></i>
                        <h5>{{ \App\Models\Sale::count() }}</h5>
                        <small class="text-muted">Total Transaksi</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-dollar-sign fa-2x text-danger mb-2"></i>
                        <h5>Rp {{ number_format(\App\Models\Sale::sum('total_amount'), 0, ',', '.') }}</h5>
                        <small class="text-muted">Total Penjualan</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
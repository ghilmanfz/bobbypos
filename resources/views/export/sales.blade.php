<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Sales Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Export Sales Report</h4>
                    </div>
                    <div class="card-body">
                        <form id="exportForm">
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <label for="type" class="form-label">Report Type</label>
                                    <select class="form-select" id="type" name="type">
                                        <option value="all">All Data (Semua)</option>
                                        <option value="daily">Daily (Hari Ini)</option>
                                        <option value="monthly">Monthly (Bulan Ini)</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="outlet_id" class="form-label">Outlet</label>
                                    <select class="form-select" id="outlet_id" name="outlet_id">
                                        <option value="">All Outlets</option>
                                        @if(isset($outlets))
                                            @foreach($outlets as $outlet)
                                                <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                            @endforeach
                                        @endif
                                        <option value="1">Main Outlet</option>
                                        <option value="2">Branch Outlet</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="user_id" class="form-label">Kasir</label>
                                    <select class="form-select" id="user_id" name="user_id">
                                        <option value="">All Kasir</option>
                                        @if(isset($users))
                                            @foreach($users as $user)
                                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                                            @endforeach
                                        @endif
                                        <option value="1">Admin User</option>
                                        <option value="2">Kasir 1</option>
                                        <option value="3">Kasir 2</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="settlement_status" class="form-label">Status Settlement</label>
                                    <select class="form-select" id="settlement_status" name="settlement_status">
                                        <option value="">All Status</option>
                                        <option value="settled">Settled</option>
                                        <option value="pending">Pending</option>
                                        <option value="unsettled">Unsettled</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="date_range" class="form-label">Custom Date Range</label>
                                    <input type="text" class="form-control" id="date_range" name="date_range" placeholder="Pilih tanggal..." readonly>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12">
                                    <h6>Export Format:</h6>
                                    <div class="btn-group w-100" role="group">
                                        <button type="button" class="btn btn-success" onclick="exportExcel()">
                                            📊 Export Excel (.xlsx) - Sesuai Filter
                                        </button>
                                        <button type="button" class="btn btn-secondary" onclick="exportCSV()">
                                            📄 Export CSV (.csv) - Sesuai Filter
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        
                            <div class="mt-4">
                            <h6>Filter Information:</h6>
                            <ul class="list-unstyled">
                                <li><strong>All Data:</strong> Export semua data transaksi</li>
                                <li><strong>Daily:</strong> Export data hari ini saja</li>
                                <li><strong>Monthly:</strong> Export data bulan ini</li>
                                <li><strong>Outlet:</strong> Filter berdasarkan outlet tertentu atau semua outlet</li>
                                <li><strong>Kasir:</strong> Filter berdasarkan kasir/user tertentu atau semua kasir</li>
                                <li><strong>Settlement:</strong> Filter berdasarkan status settlement (settled/pending/unsettled)</li>
                                <li><strong>Custom Date:</strong> Filter berdasarkan range tanggal yang dipilih</li>
                                <li><strong>⚠️ PENTING:</strong> Export akan mengunduh HANYA data yang sesuai dengan filter yang Anda pilih!</li>
                            </ul>
                        </div>                        <div class="alert alert-info mt-3">
                            <strong>Excel Format Features:</strong>
                            <ul class="mb-0">
                                <li>✅ Professional table styling dengan border</li>
                                <li>✅ Summary section dengan total penjualan</li>
                                <li>✅ Currency formatting (Rp format)</li>
                                <li>✅ Auto-sized columns</li>
                                <li>✅ Filter information included</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <script>
        // Initialize date range picker
        flatpickr("#date_range", {
            mode: "range",
            dateFormat: "Y-m-d",
            placeholder: "Pilih range tanggal..."
        });
        
        function getFormData() {
            const form = document.getElementById('exportForm');
            const type = document.getElementById('type').value;
            const outlet_id = document.getElementById('outlet_id').value;
            const user_id = document.getElementById('user_id').value;
            const settlement_status = document.getElementById('settlement_status').value;
            const date_range = document.getElementById('date_range').value;
            
            const params = new URLSearchParams();
            params.append('type', type);
            
            if (outlet_id) params.append('outlet_id', outlet_id);
            if (user_id) params.append('user_id', user_id);
            if (settlement_status) params.append('settlement_status', settlement_status);
            
            // Handle custom date range
            if (date_range && date_range.includes(' to ')) {
                const [start_date, end_date] = date_range.split(' to ');
                params.append('start_date', start_date);
                params.append('end_date', end_date);
                params.set('type', 'custom'); // Override type to custom when date range is selected
            }
            
            return params.toString();
        }
        
        function exportExcel() {
            const params = getFormData();
            const url = '/sales/export-excel?' + params;
            window.open(url, '_blank');
        }
        
        function exportCSV() {
            const params = getFormData();
            const url = '/sales/export?' + params;
            window.open(url, '_blank');
        }
    </script>
</body>
</html>
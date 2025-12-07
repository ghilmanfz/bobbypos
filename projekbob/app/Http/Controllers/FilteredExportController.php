<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sale;
use App\Exports\SalesExport;
use Carbon\Carbon;

class FilteredExportController extends Controller
{
    public function exportFiltered(Request $request)
    {
        // Parse filters from request
        $outlet_id = $request->get('outlet_id');
        $user_id = $request->get('user_id');
        $settlement_status = $request->get('settlement_status');
        $start_date = $request->get('start_date');
        $end_date = $request->get('end_date');
        $status = $request->get('status');
        $format = $request->get('format', 'csv');
        
        // Build query with filters
        $query = Sale::with(['customer', 'outlet', 'user', 'saleItems.product', 'payments'])
                    ->where('status', 'completed'); // Only completed sales
        
        // Apply filters
        if ($outlet_id) {
            $query->where('outlet_id', $outlet_id);
        }
        
        if ($user_id) {
            $query->where('user_id', $user_id);
        }
        
        if ($settlement_status) {
            // Convert settlement_status to is_settled boolean
            if ($settlement_status === 'settled') {
                $query->where('is_settled', true);
            } elseif ($settlement_status === 'unsettled') {
                $query->where('is_settled', false);
            } elseif ($settlement_status === 'pending') {
                $query->where('is_settled', false);
            }
        }
        
        if ($status && $status !== 'completed') {
            $query->where('status', $status);
        }
        
        if ($start_date && $end_date) {
            $query->whereDate('sale_date', '>=', $start_date)
                  ->whereDate('sale_date', '<=', $end_date);
        } else {
            // Default to last 30 days if no date filter
            $query->whereDate('sale_date', '>=', Carbon::now()->subDays(30));
        }
        
        $sales = $query->orderBy('sale_date', 'desc')->get();
        
        // Generate export data
        $data = [];
        $data[] = ['SALES REPORT - ADMIN FILTERED'];
        $data[] = ['Exported: ' . now()->format('d/m/Y H:i:s')];
        $data[] = ['Total Records: ' . $sales->count()];
        
        // Filter info
        if ($outlet_id) {
            $outlet = \App\Models\Outlet::find($outlet_id);
            $data[] = ['Outlet Filter: ' . ($outlet ? $outlet->name : 'Unknown')];
        }
        if ($user_id) {
            $user = \App\Models\User::find($user_id);
            $data[] = ['Kasir Filter: ' . ($user ? $user->name : 'Unknown')];
        }
        if ($settlement_status) {
            $data[] = ['Settlement Status: ' . ucfirst($settlement_status)];
        }
        if ($start_date && $end_date) {
            $data[] = ['Date Range: ' . Carbon::parse($start_date)->format('d/m/Y') . ' to ' . Carbon::parse($end_date)->format('d/m/Y')];
        }
        
        $data[] = []; // Empty row
        
        // Headers
        $data[] = [
            'No. Invoice', 'Tanggal & Waktu', 'Customer', 'Outlet', 'Kasir', 
            'Subtotal (Rp)', 'Diskon (Rp)', 'Pajak (Rp)', 'Total (Rp)', 'Status Settlement', 'Metode Pembayaran'
        ];
        
        // Data rows
        foreach ($sales as $sale) {
            $paymentMethods = $sale->payments->map(function($payment) {
                return sprintf('%s (Rp %s)', 
                    ucfirst($payment->payment_method),
                    number_format($payment->amount, 0, ',', '.')
                );
            })->implode('; ');
            
            $data[] = [
                $sale->invoice_number,
                $sale->sale_date->format('d/m/Y H:i'),
                $sale->customer ? $sale->customer->name : 'Walk-in Customer',
                $sale->outlet ? $sale->outlet->name : '-',
                $sale->user ? $sale->user->name : '-',
                number_format($sale->subtotal, 0, ',', '.'),
                number_format($sale->discount_amount, 0, ',', '.'),
                number_format($sale->tax_amount, 0, ',', '.'),
                number_format($sale->total_amount, 0, ',', '.'),
                $sale->is_settled ? 'Settled' : 'Pending',
                $paymentMethods ?: '-',
            ];
        }
        
        // Generate file
        return $this->downloadData($data, $format);
    }
    
    private function downloadData($data, $format = 'csv')
    {
        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF"); // BOM for UTF-8
        
        foreach ($data as $row) {
            fputcsv($output, $row, ',', '"');
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        $filename = 'sales_admin_filtered_' . now()->format('Y_m_d_H_i_s') . '.' . $format;
        
        return response($csv)
            ->header('Content-Type', 'text/csv; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
}
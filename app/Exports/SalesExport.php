<?php

namespace App\Exports;

use App\Models\Sale;
use Carbon\Carbon;

class SalesExport
{
    protected $startDate;
    protected $endDate;
    protected $outlet_id;
    protected $user_id;
    protected $settlement_status;

    public function __construct($startDate = null, $endDate = null, $outlet_id = null, $user_id = null, $settlement_status = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->outlet_id = $outlet_id;
        $this->user_id = $user_id;
        $this->settlement_status = $settlement_status;
    }

    public function export()
    {
        // Get sales data
        $sales = $this->query()->get();
        
        // Calculate summary
        $totalSales = $sales->sum('total_amount');
        $totalSubtotal = $sales->sum('subtotal');
        $totalDiscount = $sales->sum('discount_amount');
        $totalCustomerDiscount = $sales->sum('customer_discount_amount');
        $totalManualDiscount = $sales->sum('manual_discount_amount');
        $totalTax = $sales->sum('tax_amount');
        $totalTransactions = $sales->count();
        $avgTransaction = $totalTransactions > 0 ? $totalSales / $totalTransactions : 0;
        
        // Prepare data for export
        $data = [];
        
        // Add report header
        $data[] = ['SALES REPORT'];
        
        if ($this->startDate && $this->endDate) {
            $data[] = ['Period: ' . Carbon::parse($this->startDate)->format('d/m/Y') . ' to ' . Carbon::parse($this->endDate)->format('d/m/Y')];
        } else {
            $data[] = ['Period: All Data (Semua Transaksi)'];
        }
        
        if ($this->outlet_id) {
            $outlet = \App\Models\Outlet::find($this->outlet_id);
            $data[] = ['Outlet: ' . ($outlet ? $outlet->name : 'Unknown')];
        } else {
            $data[] = ['Outlet: All Outlets'];
        }
        
        if ($this->user_id) {
            $user = \App\Models\User::find($this->user_id);
            $data[] = ['Kasir: ' . ($user ? $user->name : 'Unknown')];
        } else {
            $data[] = ['Kasir: All Kasir'];
        }
        
        // Settlement status filter info
        if ($this->settlement_status) {
            $statusText = match($this->settlement_status) {
                'settled' => 'Settled',
                'pending' => 'Pending',
                'unsettled' => 'Unsettled',
                default => 'All Status'
            };
            $data[] = ['Settlement Status: ' . $statusText];
        } else {
            $data[] = ['Settlement Status: All Status'];
        }
        
        $data[] = ['Generated: ' . Carbon::now()->format('d/m/Y H:i:s')];
        $data[] = []; // Empty row
        
        // Add summary
        $data[] = ['SUMMARY'];
        $data[] = ['Total Subtotal', 'Rp ' . number_format($totalSubtotal, 0, ',', '.')];
        $data[] = ['Total Member Discount', 'Rp ' . number_format($totalCustomerDiscount, 0, ',', '.')];
        $data[] = ['Total Manual Discount', 'Rp ' . number_format($totalManualDiscount, 0, ',', '.')];
        $data[] = ['Total All Discounts', 'Rp ' . number_format($totalDiscount, 0, ',', '.')];
        $data[] = ['Total Tax', 'Rp ' . number_format($totalTax, 0, ',', '.')];
        $data[] = ['Total Sales', 'Rp ' . number_format($totalSales, 0, ',', '.')];
        $data[] = ['Total Transactions', number_format($totalTransactions, 0, ',', '.')];
        $data[] = ['Average per Transaction', 'Rp ' . number_format($avgTransaction, 0, ',', '.')];
        $data[] = []; // Empty row
        
        // Add table headings
        $data[] = $this->headings();
        
        // Add sales data
        foreach ($sales as $sale) {
            $data[] = $this->map($sale);
        }
        
        return $data;
    }

    public function query()
    {
        $query = Sale::with(['customer', 'outlet', 'user', 'saleItems.product', 'payments'])
            ->where('status', 'completed');

        // Apply date filter only if dates are provided
        if ($this->startDate && $this->endDate) {
            $query->whereDate('sale_date', '>=', $this->startDate)
                  ->whereDate('sale_date', '<=', $this->endDate);
        }

        if ($this->outlet_id) {
            $query->where('outlet_id', $this->outlet_id);
        }
        
        if ($this->user_id) {
            $query->where('user_id', $this->user_id);
        }
        
        if ($this->settlement_status) {
            // Convert settlement_status to is_settled boolean
            if ($this->settlement_status === 'settled') {
                $query->where('is_settled', true);
            } elseif ($this->settlement_status === 'unsettled') {
                $query->where('is_settled', false);
            } elseif ($this->settlement_status === 'pending') {
                $query->where('is_settled', false);
            }
        }

        return $query->orderBy('sale_date', 'desc');
    }

    public function headings(): array
    {
        return [
            'No. Invoice',
            'Tanggal & Waktu',
            'Nama Customer',
            'Outlet',
            'Kasir',
            'Subtotal (Rp)',
            'Diskon Member (Rp)',
            'Diskon Member (%)',
            'Diskon Manual (Rp)',
            'Diskon Manual (%)',
            'Total Diskon (Rp)',
            'Pajak (Rp)',
            'Total (Rp)',
            'Metode Pembayaran',
            'Status',
            'Detail Produk',
            'Catatan'
        ];
    }

    public function map($sale): array
    {
        // Format items dengan lebih rapi
        $items = $sale->saleItems->map(function($item) {
            return sprintf('%s (Qty: %s × Rp %s)', 
                $item->product->name, 
                number_format($item->quantity, 0, ',', '.'),
                number_format($item->unit_price, 0, ',', '.')
            );
        })->implode('; ');

        // Format payment methods
        $paymentMethods = $sale->payments->map(function($payment) {
            return sprintf('%s (Rp %s)', 
                ucfirst($payment->payment_method),
                number_format($payment->amount, 0, ',', '.')
            );
        })->implode('; ');

        return [
            $sale->invoice_number,
            $sale->sale_date->format('d/m/Y H:i'),
            $sale->customer ? $sale->customer->name : 'Walk-in Customer',
            $sale->outlet->name,
            $sale->user->name,
            'Rp ' . number_format($sale->subtotal, 0, ',', '.'),
            'Rp ' . number_format($sale->customer_discount_amount ?? 0, 0, ',', '.'),
            number_format($sale->customer_discount_percentage ?? 0, 1) . '%',
            'Rp ' . number_format($sale->manual_discount_amount ?? 0, 0, ',', '.'),
            number_format($sale->manual_discount_percentage ?? 0, 1) . '%',
            'Rp ' . number_format($sale->discount_amount, 0, ',', '.'),
            'Rp ' . number_format($sale->tax_amount, 0, ',', '.'),
            'Rp ' . number_format($sale->total_amount, 0, ',', '.'),
            $paymentMethods ?: '-',
            ucfirst($sale->status),
            $items,
            $sale->notes ?? '-'
        ];
    }
}
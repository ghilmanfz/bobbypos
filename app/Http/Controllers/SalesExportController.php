<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Exports\SalesExport;
use Carbon\Carbon;

class SalesExportController extends Controller
{
    public function export(Request $request)
    {
        $type = $request->get('type', 'daily');
        $startDate = null;
        $endDate = null;
        $outletId = $request->get('outlet_id');
        $userId = $request->get('user_id');
        $settlementStatus = $request->get('settlement_status');
        
        switch ($type) {
            case 'all':
                // All data - no date restriction
                $startDate = null;
                $endDate = null;
                $filename = 'sales_all_data_' . Carbon::now()->format('Y_m_d');
                break;
                
            case 'daily':
                $startDate = Carbon::today()->format('Y-m-d');
                $endDate = Carbon::today()->format('Y-m-d');
                $filename = 'sales_daily_' . Carbon::today()->format('Y_m_d');
                break;
                
            case 'monthly':
                $startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
                $endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
                $filename = 'sales_monthly_' . Carbon::now()->format('Y_m');
                break;
                
            case 'custom':
                $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
                $endDate = $request->get('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
                $filename = 'sales_custom_' . Carbon::parse($startDate)->format('Y_m_d') . '_to_' . Carbon::parse($endDate)->format('Y_m_d');
                break;
                
            default:
                $startDate = Carbon::today()->format('Y-m-d');
                $endDate = Carbon::today()->format('Y-m-d');
                $filename = 'sales_' . Carbon::today()->format('Y_m_d');
        }
        
        // Get export data with filtering applied including user_id and settlement_status
        $exporter = new SalesExport($startDate, $endDate, $outletId, $userId, $settlementStatus);
        $data = $exporter->export();
        
        // Create CSV content with proper formatting
        $output = fopen('php://temp', 'r+');
        
        // Add BOM for proper UTF-8 support in Excel
        fwrite($output, "\xEF\xBB\xBF");
        
        foreach ($data as $row) {
            fputcsv($output, $row, ',', '"');
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return response($csv)
            ->header('Content-Type', 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '.csv"')
            ->header('Cache-Control', 'must-revalidate, post-check=0, pre-check=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Exports\SalesExport;
use Carbon\Carbon;
use PHPExcel;
use PHPExcel_IOFactory;
use PHPExcel_Style_Alignment;
use PHPExcel_Style_Border;
use PHPExcel_Style_Fill;

class ExcelExportController extends Controller
{
    public function exportSales(Request $request)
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
        
        // Get export data with filtering applied including settlement status
        $exporter = new SalesExport($startDate, $endDate, $outletId, $userId, $settlementStatus);
        $data = $exporter->export();
        
        // Create Excel file using PHPExcel
        $excel = $this->createExcelFile($data, $filename, $startDate, $endDate, $outletId, $userId, $settlementStatus);
        
        // Save to temp file and return
        $tempFile = tempnam(sys_get_temp_dir(), 'excel_export_');
        $writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
        $writer->save($tempFile);
        
        return response()->download($tempFile, $filename . '.xlsx')->deleteFileAfterSend(true);
    }
    
    private function createExcelFile($data, $title, $startDate, $endDate, $outletId, $userId = null, $settlementStatus = null)
    {
        $excel = new PHPExcel();
        $sheet = $excel->getActiveSheet();
        $sheet->setTitle('Sales Report');
        
        $row = 1;
        $currentSection = 'header';
        
        foreach ($data as $rowData) {
            if (empty($rowData) || (count($rowData) == 1 && empty($rowData[0]))) {
                $row++;
                continue;
            }
            
            if ($rowData[0] == 'SALES REPORT') {
                // Title row
                $sheet->setCellValue('A' . $row, $rowData[0]);
                $sheet->mergeCells('A' . $row . ':M' . $row);
                $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(16);
                $sheet->getStyle('A' . $row)->getFill()
                    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('4472C4');
                $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('FFFFFF');
                $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
                $currentSection = 'header';
            } elseif ($rowData[0] == 'SUMMARY') {
                // Summary section header
                $sheet->setCellValue('A' . $row, $rowData[0]);
                $sheet->mergeCells('A' . $row . ':M' . $row);
                $sheet->getStyle('A' . $row)->getFont()->setBold(true);
                $sheet->getStyle('A' . $row)->getFill()
                    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E7E6E6');
                $currentSection = 'summary';
            } elseif ($rowData[0] == 'No. Invoice') {
                // Data headers
                foreach ($rowData as $col => $header) {
                    $colLetter = chr(65 + $col); // A, B, C, etc.
                    $sheet->setCellValue($colLetter . $row, $header);
                }
                
                // Style headers
                $sheet->getStyle('A' . $row . ':M' . $row)->getFont()->setBold(true);
                $sheet->getStyle('A' . $row . ':M' . $row)->getFill()
                    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F2F2F2');
                    
                // Add borders
                $sheet->getStyle('A' . $row . ':M' . $row)->getBorders()->getAllBorders()
                    ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);
                    
                $currentSection = 'data';
            } elseif ($currentSection == 'summary' && count($rowData) >= 2) {
                // Summary data
                $sheet->setCellValue('A' . $row, $rowData[0]);
                $sheet->setCellValue('B' . $row, $rowData[1]);
                $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
                
                // Right align currency values
                if (strpos($rowData[1], 'Rp') !== false) {
                    $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
                }
            } elseif ($currentSection == 'data') {
                // Data rows
                foreach ($rowData as $col => $value) {
                    $colLetter = chr(65 + $col);
                    $sheet->setCellValue($colLetter . $row, $value);
                    
                    // Right align currency columns (F, G, H, I)
                    if (in_array($col, [5, 6, 7, 8]) && strpos($value, 'Rp') !== false) {
                        $sheet->getStyle($colLetter . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
                    }
                }
                
                // Add borders to data rows
                $sheet->getStyle('A' . $row . ':M' . $row)->getBorders()->getAllBorders()
                    ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);
            } else {
                // Header info rows
                $sheet->setCellValue('A' . $row, $rowData[0]);
                $sheet->mergeCells('A' . $row . ':M' . $row);
            }
            
            $row++;
        }
        
        // Auto-size columns
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        return $excel;
    }
}
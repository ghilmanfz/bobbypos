<?php

namespace App\Filament\Widgets;

use Filament\Widgets\LineChartWidget;
use App\Models\Sale;
use Carbon\Carbon;

class SalesChartWidget extends LineChartWidget
{
    protected static ?string $heading = 'Sales Chart (Last 30 Days)';
    
    protected static ?int $sort = 1;
    
    protected function getData(): array
    {
        $data = $this->getSalesData();
        
        return [
            'datasets' => [
                [
                    'label' => 'Daily Sales',
                    'data' => $data['amounts'],
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'borderColor' => 'rgb(59, 130, 246)',
                    'fill' => true,
                ],
                [
                    'label' => 'Number of Transactions',
                    'data' => $data['counts'],
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'borderColor' => 'rgb(16, 185, 129)',
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $data['labels'],
        ];
    }
    
    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'interaction' => [
                'intersect' => false,
                'mode' => 'index',
            ],
            'scales' => [
                'y' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'left',
                    'title' => [
                        'display' => true,
                        'text' => 'Sales Amount (IDR)',
                    ],
                ],
                'y1' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'right',
                    'title' => [
                        'display' => true,
                        'text' => 'Number of Transactions',
                    ],
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                ],
            ],
        ];
    }
    
    private function getSalesData(): array
    {
        $salesData = Sale::selectRaw('DATE(sale_date) as date, SUM(total_amount) as total_amount, COUNT(*) as count')
            ->where('sale_date', '>=', Carbon::now()->subDays(30))
            ->where('status', 'completed')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        
        // Create array for last 30 days
        $labels = [];
        $amounts = [];
        $counts = [];
        
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $labels[] = Carbon::now()->subDays($i)->format('M j');
            
            $dayData = $salesData->firstWhere('date', $date);
            $amounts[] = $dayData ? (float) $dayData->total_amount : 0;
            $counts[] = $dayData ? (int) $dayData->count : 0;
        }
        
        return [
            'labels' => $labels,
            'amounts' => $amounts,
            'counts' => $counts,
        ];
    }
}

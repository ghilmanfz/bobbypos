<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use Carbon\Carbon;

class TodaySalesWidget extends BaseWidget
{
    protected static ?int $sort = 0;
    
    protected function getCards(): array
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();
        
        // Today's sales
        $todaySales = Sale::whereDate('sale_date', $today)
            ->where('status', 'completed')
            ->sum('total_amount');
            
        $yesterdaySales = Sale::whereDate('sale_date', $yesterday)
            ->where('status', 'completed')
            ->sum('total_amount');
            
        $salesChange = $yesterdaySales > 0 
            ? (($todaySales - $yesterdaySales) / $yesterdaySales) * 100 
            : 0;
        
        // Today's transactions
        $todayTransactions = Sale::whereDate('sale_date', $today)
            ->where('status', 'completed')
            ->count();
            
        $yesterdayTransactions = Sale::whereDate('sale_date', $yesterday)
            ->where('status', 'completed')
            ->count();
            
        $transactionChange = $yesterdayTransactions > 0 
            ? (($todayTransactions - $yesterdayTransactions) / $yesterdayTransactions) * 100 
            : 0;
        
        // Low stock products
        $lowStockCount = Product::whereColumn('current_stock', '<=', 'min_stock')
            ->where('is_active', true)
            ->count();
        
        // Total customers
        $totalCustomers = Customer::where('is_active', true)->count();
        
        return [
            Card::make('Today\'s Sales', 'Rp ' . number_format($todaySales, 0, ',', '.'))
                ->description($salesChange >= 0 ? '+' . number_format($salesChange, 1) . '% from yesterday' : number_format($salesChange, 1) . '% from yesterday')
                ->color($salesChange >= 0 ? 'success' : 'danger'),
                
            Card::make('Today\'s Transactions', $todayTransactions)
                ->description($transactionChange >= 0 ? '+' . number_format($transactionChange, 1) . '% from yesterday' : number_format($transactionChange, 1) . '% from yesterday')
                ->color($transactionChange >= 0 ? 'success' : 'danger'),
                
            Card::make('Low Stock Products', $lowStockCount)
                ->description('Products below minimum stock')
                ->color($lowStockCount > 0 ? 'warning' : 'success'),
                
            Card::make('Total Customers', $totalCustomers)
                ->description('Active customers')
                ->color('info'),
        ];
    }
}

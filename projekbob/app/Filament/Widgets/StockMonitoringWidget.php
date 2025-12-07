<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\Outlet;

class StockMonitoringWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    
    protected function getCards(): array
    {
        return [
            Card::make('Total Produk', Product::count())
                ->description('Produk aktif')
                ->color('primary'),
                
            Card::make('Stok Menipis', Product::where('current_stock', '<=', 'min_stock')->count())
                ->description('Perlu restok')
                ->color('warning'),
                
            Card::make('Transfer Pending', StockTransfer::where('status', 'pending')->count())
                ->description('Menunggu persetujuan')
                ->color('danger'),
                
            Card::make('Total Outlet', Outlet::where('is_active', true)->count())
                ->description('Outlet aktif')
                ->color('success'),
        ];
    }
    
    public static function canView(): bool
    {
        return true; // Will be handled by resource permissions
    }
}

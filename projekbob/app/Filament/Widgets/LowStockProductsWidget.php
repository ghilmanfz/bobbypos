<?php

namespace App\Filament\Widgets;

use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class LowStockProductsWidget extends BaseWidget
{
    protected static ?int $sort = 2;
    
    protected int | string | array $columnSpan = 'full';

    protected function getTableQuery(): Builder
    {
        return Product::query()
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->where('track_stock', true)
            ->where('is_active', true);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\ImageColumn::make('image')
                ->label('Gambar'),
                
            Tables\Columns\TextColumn::make('name')
                ->label('Nama Produk')
                ->searchable(),
                
            Tables\Columns\TextColumn::make('sku')
                ->label('SKU'),
                
            Tables\Columns\TextColumn::make('category.name')
                ->label('Kategori'),
                
            Tables\Columns\TextColumn::make('current_stock')
                ->label('Stok Saat Ini')
                ->color('danger'),
                
            Tables\Columns\TextColumn::make('min_stock')
                ->label('Stok Minimum'),
                
            Tables\Columns\TextColumn::make('unit.name')
                ->label('Unit'),
        ];
    }

    protected function getTableHeading(): string
    {
        return 'Produk dengan Stok Menipis';
    }
    
    public static function canView(): bool
    {
        return true; // Will be handled by resource permissions
    }
}

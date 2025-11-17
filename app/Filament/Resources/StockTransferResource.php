<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockTransferResource\Pages;
use App\Filament\Resources\StockTransferResource\RelationManagers;
use App\Models\StockTransfer;
use App\Models\Outlet;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StockTransferResource extends Resource
{
    protected static ?string $model = StockTransfer::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-right';
    
    protected static ?string $navigationLabel = 'Transfer Stok';
    
    protected static ?string $navigationGroup = 'Manajemen Gudang';
    
    public static function shouldRegisterNavigation(): bool
    {
        // Hanya tampil untuk admin dan gudang
        try {
            return auth()->user() && (
                auth()->user()->roles->contains('name', 'admin') ||
                auth()->user()->roles->contains('name', 'super-admin') ||
                auth()->user()->roles->contains('name', 'gudang')
            );
        } catch (\Exception $e) {
            return false;
        }
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('transfer_number')
                    ->label('Nomor Transfer')
                    ->default(fn () => StockTransfer::generateTransferNumber())
                    ->disabled()
                    ->required(),
                    
                Forms\Components\Select::make('from_outlet_id')
                    ->label('Dari Outlet')
                    ->options(Outlet::all()->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                    
                Forms\Components\Select::make('to_outlet_id')
                    ->label('Ke Outlet')
                    ->options(Outlet::all()->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                    
                Forms\Components\Select::make('product_id')
                    ->label('Produk')
                    ->options(Product::all()->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                    
                Forms\Components\TextInput::make('quantity')
                    ->label('Jumlah')
                    ->numeric()
                    ->required()
                    ->minValue(1),
                    
                Forms\Components\Textarea::make('notes')->columnSpanFull()
                    ->label('Catatan')
                    ->maxLength(65535),
                    
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ])
                    ->default('pending')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('transfer_number')
                    ->label('Nomor Transfer')
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('fromOutlet.name')
                    ->label('Dari Outlet'),
                    
                Tables\Columns\TextColumn::make('toOutlet.name')
                    ->label('Ke Outlet'),
                    
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produk'),
                    
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Jumlah'),
                    
                Tables\Columns\TextColumn::make('status')->badge()
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'primary' => 'completed',
                        'danger' => 'cancelled',
                    ]),
                    
                Tables\Columns\TextColumn::make('requestedBy.name')
                    ->label('Diminta Oleh'),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Dibuat')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ]),
                    
                Tables\Filters\SelectFilter::make('from_outlet_id')
                    ->label('Dari Outlet')
                    ->relationship('fromOutlet', 'name'),
                    
                Tables\Filters\SelectFilter::make('to_outlet_id')
                    ->label('Ke Outlet')
                    ->relationship('toOutlet', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check')
                    ->action(function (StockTransfer $record) {
                        $record->update([
                            'status' => 'approved',
                            'approved_by' => auth()->id(),
                        ]);
                    })
                    ->visible(fn (StockTransfer $record) => $record->status === 'pending')
                    ->color('success'),
                    
                Tables\Actions\Action::make('complete')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->action(function (StockTransfer $record) {
                        $record->update([
                            'status' => 'completed',
                            'transferred_at' => now(),
                        ]);
                    })
                    ->visible(fn (StockTransfer $record) => $record->status === 'approved')
                    ->color('primary'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockTransfers::route('/'),
            'create' => Pages\CreateStockTransfer::route('/create'),
            'edit' => Pages\EditStockTransfer::route('/{record}/edit'),
        ];
    }
    
    public static function canViewAny(): bool
    {
        return true;
    }
    
    public static function canCreate(): bool
    {
        return true;
    }
    
    public static function canEdit($record): bool
    {
        return true;
    }
    
    public static function canDelete($record): bool
    {
        return true;
    }
}

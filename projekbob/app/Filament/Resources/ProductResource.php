<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';
    
    protected static ?string $navigationGroup = 'Inventory';
    
    public static function shouldRegisterNavigation(): bool
    {
        // Tampil untuk semua role yang sudah login
        try {
            return auth()->check();
        } catch (\Exception $e) {
            return false;
        }
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('sku')
                                    ->label('SKU')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('barcode')
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->default(fn () => 'BC' . now()->format('YmdHis') . rand(100, 999))
                                    ->helperText('Auto-generated if left empty'),
                                Forms\Components\Select::make('category_id')
                                    ->relationship('category', 'name')
                                    ->required()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->required(),
                                        Forms\Components\Textarea::make('description'),
                                        Forms\Components\Toggle::make('is_active')
                                            ->default(true),
                                    ]),
                                Forms\Components\Select::make('unit_id')
                                    ->relationship('unit', 'name')
                                    ->required()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->required(),
                                        Forms\Components\TextInput::make('symbol'),
                                        Forms\Components\Toggle::make('is_active')
                                            ->default(true),
                                    ]),
                                Forms\Components\TextInput::make('package_quantity')
                                    ->label('Package Quantity')
                                    ->numeric()
                                    ->default(1)
                                    ->step(0.001)
                                    ->minValue(0.001)
                                    ->helperText('Quantity per package (e.g., Beras 5kg = 5, Minyak 1L = 1, Permen 1pcs = 1)')
                                    ->required(),
                                Forms\Components\FileUpload::make('image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('products')
                                    ->visibility('public')
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp'])
                                    ->maxSize(2048)
                                    ->imageResizeMode('cover')
                                    ->imageCropAspectRatio('1:1')
                                    ->imageResizeTargetWidth('300')
                                    ->imageResizeTargetHeight('300'),
                            ]),
                        Forms\Components\Textarea::make('description')
                            ->maxLength(65535),
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('purchase_price')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),
                                Forms\Components\TextInput::make('wholesale_price')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),
                                Forms\Components\TextInput::make('retail_price')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),
                            ]),
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('current_stock')
                                    ->numeric()
                                    ->default(0),
                                Forms\Components\TextInput::make('min_stock')
                                    ->numeric()
                                    ->default(0),
                                Forms\Components\Toggle::make('track_stock')
                                    ->default(true),
                            ]),
                        Forms\Components\Toggle::make('is_active')
                            ->default(true),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->disk('public')
                    ->height(60)
                    ->width(60)
                    ->getStateUsing(fn ($record) => $record->image_url),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sku')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('barcode')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Barcode copied!')
                    ->tooltip('Click to copy'),
                Tables\Columns\TextColumn::make('category.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('unit.name'),
                Tables\Columns\TextColumn::make('package_quantity')
                    ->label('Package Qty')
                    ->formatStateUsing(fn ($state) => number_format($state, 3))
                    ->sortable(),
                Tables\Columns\TextColumn::make('retail_price')
                    ->money('idr')
                    ->sortable(),
                Tables\Columns\TextColumn::make('current_stock')
                    ->sortable()
                    ->color(fn ($record) => $record->isLowStock() ? 'danger' : 'success'),
                Tables\Columns\BooleanColumn::make('is_active'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name'),
                Tables\Filters\TernaryFilter::make('is_active'),
                Tables\Filters\Filter::make('low_stock')
                    ->query(fn (Builder $query): Builder => $query->whereRaw('current_stock <= min_stock'))
                    ->label('Low Stock'),
            ])
            ->actions([
                Tables\Actions\Action::make('printBarcode')
                    ->label('Print Barcode')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('product.barcode.print', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('downloadBarcode')
                    ->label('Download Barcode')
                    ->icon('heroicon-o-download')
                    ->url(fn ($record) => route('product.barcode.download', $record)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
    
    public static function canViewAny(): bool
    {
        return true; // All authenticated users can view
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

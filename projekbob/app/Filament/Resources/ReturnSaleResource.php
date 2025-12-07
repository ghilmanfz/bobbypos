<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReturnSaleResource\Pages;
use App\Models\ReturnSale;
use App\Models\Sale;
use App\Models\Product;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;

class ReturnSaleResource extends Resource
{
    protected static ?string $model = ReturnSale::class;

    protected static ?string $navigationIcon = 'heroicon-o-reply';
    
    protected static ?string $navigationGroup = 'Sales';
    
    protected static ?int $navigationSort = 3;
    
    protected static ?string $navigationLabel = 'Returns / Retur';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\TextInput::make('return_number')
                            ->label('Return Number')
                            ->disabled()
                            ->default(fn () => ReturnSale::generateReturnNumber()),
                            
                        Forms\Components\Select::make('sale_id')
                            ->label('Original Sale')
                            ->relationship('sale', 'invoice_number')
                            ->searchable()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $sale = Sale::with('saleItems.product')->find($state);
                                    if ($sale) {
                                        $set('outlet_id', $sale->outlet_id);
                                    }
                                }
                            }),
                            
                        Forms\Components\Select::make('outlet_id')
                            ->label('Outlet')
                            ->relationship('outlet', 'name')
                            ->disabled(),
                            
                        Forms\Components\Select::make('user_id')
                            ->label('Processed By')
                            ->relationship('user', 'name')
                            ->default(auth()->id())
                            ->disabled(),
                            
                        Forms\Components\DateTimePicker::make('return_date')
                            ->label('Return Date')
                            ->default(now())
                            ->required(),
                            
                        Forms\Components\Select::make('type')
                            ->label('Return Type')
                            ->options([
                                'exchange' => 'Exchange (Tukar Barang)',
                                'refund' => 'Refund (Pengembalian Uang)',
                            ])
                            ->required()
                            ->reactive(),
                            
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'pending' => 'Pending',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                                'completed' => 'Completed',
                            ])
                            ->default('pending')
                            ->required(),
                    ])
                    ->columns(2),
                    
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Repeater::make('returnItems')
                            ->label('Return Items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Product')
                                    ->relationship('product', 'name')
                                    ->searchable()
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        if ($state) {
                                            $product = Product::find($state);
                                            if ($product) {
                                                $set('unit_price', $product->retail_price);
                                                $quantity = $get('quantity') ?? 1;
                                                $set('total_price', $product->retail_price * $quantity);
                                            }
                                        }
                                    })
                                    ->columnSpan(2),
                                    
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Qty')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->minValue(1)
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $unitPrice = $get('unit_price') ?? 0;
                                        $set('total_price', $unitPrice * ($state ?? 1));
                                    })
                                    ->columnSpan(1),
                                    
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Price')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->columnSpan(1),
                                    
                                Forms\Components\TextInput::make('total_price')
                                    ->label('Total')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->columnSpan(1),
                                    
                                Forms\Components\Select::make('condition')
                                    ->label('Condition')
                                    ->options([
                                        'good' => 'Good (Can Resell)',
                                        'defective' => 'Defective (Cannot Resell)',
                                        'damaged' => 'Damaged (Destroyed)',
                                    ])
                                    ->required()
                                    ->columnSpan(1),
                                    
                                Forms\Components\TextInput::make('reason')
                                    ->label('Reason')
                                    ->maxLength(255)
                                    ->columnSpan(2),
                                    
                                Forms\Components\TextInput::make('notes')
                                    ->label('Notes')
                                    ->columnSpan(1),
                            ])
                            ->columns(9)
                            ->defaultItems(1)
                            ->createItemButtonLabel('Add Product')
                            ->columnSpanFull(),
                    ]),
                    
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\TextInput::make('refund_amount')
                            ->label('Refund Amount')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->visible(fn (callable $get) => $get('type') === 'refund'),
                            
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('return_number')
                    ->label('Return #')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('sale.invoice_number')
                    ->label('Original Sale')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('return_date')
                    ->label('Return Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                    
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Type')
                    ->formatStateUsing(fn (string $state): string => match($state) {
                        'exchange' => 'Exchange',
                        'refund' => 'Refund',
                        default => $state,
                    })
                    ->colors([
                        'primary' => 'exchange',
                        'warning' => 'refund',
                    ]),
                    
                Tables\Columns\TextColumn::make('refund_amount')
                    ->label('Refund')
                    ->money('idr')
                    ->sortable(),
                    
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'secondary' => 'pending',
                        'success' => fn ($state) => in_array($state, ['approved', 'completed']),
                        'danger' => 'rejected',
                    ]),
                    
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Processed By')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'exchange' => 'Exchange',
                        'refund' => 'Refund',
                    ]),
                    
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'completed' => 'Completed',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('return_date', 'desc');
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
            'index' => Pages\ListReturnSales::route('/'),
            'create' => Pages\CreateReturnSale::route('/create'),
            'view' => Pages\ViewReturnSale::route('/{record}'),
            'edit' => Pages\EditReturnSale::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockOpnameResource\Pages;
use App\Models\StockOpname;
use App\Models\Product;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;

class StockOpnameResource extends Resource
{
    protected static ?string $model = StockOpname::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-check';
    
    protected static ?string $navigationGroup = 'Inventory';
    
    protected static ?int $navigationSort = 5;
    
    protected static ?string $navigationLabel = 'Stock Opname';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\TextInput::make('opname_number')
                            ->label('SO Number')
                            ->disabled()
                            ->default(fn () => StockOpname::generateOpnameNumber()),
                            
                        Forms\Components\Select::make('outlet_id')
                            ->label('Outlet')
                            ->relationship('outlet', 'name')
                            ->default(1)
                            ->disabled(),
                            
                        Forms\Components\Select::make('user_id')
                            ->label('Created By')
                            ->relationship('user', 'name')
                            ->default(auth()->id())
                            ->disabled(),
                            
                        Forms\Components\DateTimePicker::make('opname_date')
                            ->label('Opname Date')
                            ->default(now())
                            ->required(),
                            
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draft',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('draft')
                            ->required(),
                    ])
                    ->columns(2),
                    
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Repeater::make('stockOpnameItems')
                            ->label('Items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Product')
                                    ->relationship('product', 'name')
                                    ->searchable()
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if ($state) {
                                            $product = Product::find($state);
                                            if ($product) {
                                                $set('system_stock', $product->current_stock);
                                                $set('physical_stock', 0);
                                                $set('difference', 0 - $product->current_stock);
                                                $set('adjustment_type', 'none');
                                            }
                                        }
                                    })
                                    ->columnSpan(3),
                                    
                                Forms\Components\TextInput::make('system_stock')
                                    ->label('System Stock')
                                    ->numeric()
                                    ->disabled()
                                    ->columnSpan(1),
                                    
                                Forms\Components\TextInput::make('physical_stock')
                                    ->label('Physical Stock')
                                    ->numeric()
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $systemStock = $get('system_stock') ?? 0;
                                        $physicalStock = $state ?? 0;
                                        $difference = $physicalStock - $systemStock;
                                        $set('difference', $difference);
                                        
                                        if ($difference > 0) {
                                            $set('adjustment_type', 'addition');
                                        } elseif ($difference < 0) {
                                            $set('adjustment_type', 'reduction');
                                        } else {
                                            $set('adjustment_type', 'none');
                                        }
                                    })
                                    ->columnSpan(1),
                                    
                                Forms\Components\TextInput::make('difference')
                                    ->label('Difference')
                                    ->numeric()
                                    ->disabled()
                                    ->columnSpan(1),
                                    
                                Forms\Components\Select::make('adjustment_type')
                                    ->label('Type')
                                    ->options([
                                        'none' => 'None',
                                        'addition' => 'Addition',
                                        'reduction' => 'Reduction',
                                    ])
                                    ->disabled()
                                    ->columnSpan(1),
                                    
                                Forms\Components\TextInput::make('notes')
                                    ->label('Notes')
                                    ->columnSpan(1),
                            ])
                            ->columns(8)
                            ->defaultItems(0)
                            ->createItemButtonLabel('Add Product')
                            ->columnSpanFull(),
                    ]),
                    
                Forms\Components\Card::make()
                    ->schema([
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
                Tables\Columns\TextColumn::make('opname_number')
                    ->label('SO Number')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('outlet.name')
                    ->label('Outlet')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By')
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('opname_date')
                    ->label('Opname Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('stockOpnameItems_count')
                    ->label('Items')
                    ->counts('stockOpnameItems')
                    ->sortable(),
                    
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'secondary' => 'draft',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ]),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('opname_date', 'desc');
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
            'index' => Pages\ListStockOpnames::route('/'),
            'create' => Pages\CreateStockOpname::route('/create'),
            'view' => Pages\ViewStockOpname::route('/{record}'),
            'edit' => Pages\EditStockOpname::route('/{record}/edit'),
        ];
    }
}

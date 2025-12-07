<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleResource\Pages;
use App\Filament\Resources\SaleResource\RelationManagers;
use App\Models\Sale;
use App\Models\User;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    
    protected static ?string $navigationGroup = 'Sales';
    
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Invoice Number')
                            ->disabled()
                            ->default(fn () => Sale::generateInvoiceNumber()),
                            
                        Forms\Components\Select::make('customer_id')
                            ->label('Customer')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Non Member / Walk-in Customer')
                            ->nullable(),
                            
                        Forms\Components\Select::make('outlet_id')
                            ->label('Outlet')
                            ->relationship('outlet', 'name')
                            ->default(1)
                            ->disabled(),
                            
                        Forms\Components\Select::make('user_id')
                            ->label('Cashier')
                            ->relationship('user', 'name')
                            ->default(auth()->id())
                            ->disabled(),
                            
                        Forms\Components\DateTimePicker::make('sale_date')
                            ->label('Sale Date')
                            ->default(now())
                            ->required(),
                    ])
                    ->columns(2),
                    
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Repeater::make('saleItems')
                            ->label('Products')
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
                                            $product = \App\Models\Product::find($state);
                                            if ($product) {
                                                $set('unit_price', $product->retail_price);
                                                $quantity = $get('quantity') ?? 1;
                                                $set('quantity', $quantity);
                                                $set('total_price', $product->retail_price * $quantity);
                                            }
                                        }
                                    })
                                    ->columnSpan(3),
                                    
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
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $quantity = $get('quantity') ?? 1;
                                        $set('total_price', ($state ?? 0) * $quantity);
                                    })
                                    ->columnSpan(2),
                                    
                                Forms\Components\TextInput::make('discount_amount')
                                    ->label('Disc')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0)
                                    ->columnSpan(1),
                                    
                                Forms\Components\TextInput::make('total_price')
                                    ->label('Subtotal')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->columnSpan(2),
                            ])
                            ->columns(9)
                            ->defaultItems(1)
                            ->createItemButtonLabel('Add Product')
                            ->columnSpanFull(),
                    ]),
                    
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('Additional Discount')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0),
                            
                        Forms\Components\TextInput::make('tax_amount')
                            ->label('Tax (11%)')
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Total Amount')
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled(),
                    ])
                    ->columns(2),
                    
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
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable()
                    ->default('Walk-in Customer'),
                    
                Tables\Columns\TextColumn::make('outlet.name')
                    ->label('Outlet')
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Cashier')
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->money('idr')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('discount_amount')
                    ->label('Total Discount')
                    ->money('idr')
                    ->sortable()
                    ->color('warning')
                    ->formatStateUsing(fn ($state) => $state > 0 ? '-' . number_format($state, 0, ',', '.') : '0')
                    ->toggleable(),
                    
                Tables\Columns\TextColumn::make('customer_discount_amount')
                    ->label('Member Discount')
                    ->money('idr')
                    ->color('success')
                    ->formatStateUsing(fn ($record) => 
                        $record->customer_discount_amount > 0 
                            ? '-' . number_format($record->customer_discount_amount, 0, ',', '.')
                            : '0'
                    )
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('manual_discount_amount')
                    ->label('Manual Discount')
                    ->money('idr')
                    ->color('primary')
                    ->formatStateUsing(fn ($record) => 
                        $record->manual_discount_amount > 0 
                            ? '-' . number_format($record->manual_discount_amount, 0, ',', '.')
                            : '0'
                    )
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('idr')
                    ->sortable(),
                    
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ]),
                    
                Tables\Columns\BadgeColumn::make('is_settled')
                    ->label('Settlement')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Settled' : 'Not Settled')
                    ->colors([
                        'success' => true,
                        'warning' => false,
                    ]),
                    
                Tables\Columns\TextColumn::make('sale_date')
                    ->label('Sale Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('settled_at')
                    ->label('Settled At')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ]),
                    
                Tables\Filters\SelectFilter::make('outlet')
                    ->relationship('outlet', 'name')
                    ->label('Filter by Outlet'),
                    
                Tables\Filters\SelectFilter::make('user')
                    ->relationship('user', 'name')
                    ->label('Filter by Cashier'),
                    
                Tables\Filters\SelectFilter::make('is_settled')
                    ->options([
                        '1' => 'Settled',
                        '0' => 'Not Settled',
                    ])
                    ->label('Settlement Status'),
                    
                Tables\Filters\Filter::make('sale_date')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('sale_date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('sale_date', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('print_receipt')
                    ->label('Print Receipt')
                    ->url(fn (Sale $record): string => route('pos.receipt', $record))
                    ->openUrlInNewTab(),
                    
                Tables\Actions\Action::make('settle')
                    ->label('Settle')
                    ->color('success')
                    ->visible(fn (Sale $record): bool => !$record->is_settled && $record->status === 'completed')
                    ->requiresConfirmation()
                    ->modalHeading('Settle Sale')
                    ->modalSubheading('Are you sure you want to settle this sale? This action cannot be undone.')
                    ->form([
                        Forms\Components\Textarea::make('settlement_notes')
                            ->label('Settlement Notes')
                            ->placeholder('Optional notes for this settlement')
                            ->rows(3),
                    ])
                    ->action(function (Sale $record, array $data): void {
                        $record->update([
                            'is_settled' => true,
                            'settled_at' => now(),
                            'settled_by' => auth()->id(),
                            'settlement_notes' => $data['settlement_notes'] ?? null,
                        ]);
                    })
                    ->successNotificationTitle('Sale settled successfully'),
                    
                Tables\Actions\Action::make('unsettle')
                    ->label('Unsettle')
                    ->color('danger')
                    ->visible(fn (Sale $record): bool => $record->is_settled)
                    ->requiresConfirmation()
                    ->modalHeading('Unsettle Sale')
                    ->modalSubheading('Are you sure you want to unsettle this sale?')
                    ->action(function (Sale $record): void {
                        $record->update([
                            'is_settled' => false,
                            'settled_at' => null,
                            'settled_by' => null,
                            'settlement_notes' => null,
                        ]);
                    })
                    ->successNotificationTitle('Sale unsettled successfully'),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
                
                Tables\Actions\BulkAction::make('bulk_settle')
                    ->label('Settle Selected')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Settle Multiple Sales')
                    ->modalSubheading('Are you sure you want to settle all selected sales?')
                    ->form([
                        Forms\Components\Textarea::make('settlement_notes')
                            ->label('Settlement Notes')
                            ->placeholder('Optional notes for these settlements')
                            ->rows(3),
                    ])
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data): void {
                        $records->each(function (Sale $record) use ($data) {
                            if (!$record->is_settled && $record->status === 'completed') {
                                $record->update([
                                    'is_settled' => true,
                                    'settled_at' => now(),
                                    'settled_by' => auth()->id(),
                                    'settlement_notes' => $data['settlement_notes'] ?? null,
                                ]);
                            }
                        });
                    })
                    ->successNotificationTitle('Selected sales settled successfully'),
            ])
            ->defaultSort('sale_date', 'desc');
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
            'index' => Pages\ListSales::route('/'),
            'create' => Pages\CreateSale::route('/create'),
            'view' => Pages\ViewSale::route('/{record}'),
            'edit' => Pages\EditSale::route('/{record}/edit'),
        ];
    }
    
    public static function canViewAny(): bool
    {
        try {
            /** @var User $user */
            $user = auth()->user();
            return $user->hasRole('admin') || $user->hasRole('super-admin') || $user->hasRole('kasir');
        } catch (\Exception $e) {
            return true;
        }
    }

    public static function canView($record): bool
    {
        try {
            $user = auth()->user();
            return $user->hasRole('admin') || $user->hasRole('super-admin') || $user->hasRole('kasir');
        } catch (\Exception $e) {
            return true;
        }
    }

    public static function canCreate(): bool
    {
        try {
            $user = auth()->user();
            return $user->hasRole('admin') || $user->hasRole('super-admin');
        } catch (\Exception $e) {
            return true;
        }
    }

    public static function canEdit($record): bool
    {
        try {
            $user = auth()->user();
            return $user->hasRole('admin') || $user->hasRole('super-admin');
        } catch (\Exception $e) {
            return true;
        }
    }

    public static function canDelete($record): bool
    {
        try {
            $user = auth()->user();
            return $user->hasRole('admin') || $user->hasRole('super-admin');
        } catch (\Exception $e) {
            return true;
        }
    }
    
    public static function shouldRegisterNavigation(): bool
    {
        try {
            $user = auth()->user();
            return $user->hasRole('admin') || $user->hasRole('super-admin') || $user->hasRole('kasir');
        } catch (\Exception $e) {
            return true;
        }
    }    
}

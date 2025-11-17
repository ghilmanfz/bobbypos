<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    
    protected static ?string $navigationGroup = 'Customer Management';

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
                                    ->maxLength(255)
                                    ->placeholder('Enter customer name'),
                                
                                Forms\Components\TextInput::make('phone')
                                    ->tel()
                                    ->maxLength(20)
                                    ->placeholder('Enter phone number'),
                                
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->placeholder('Enter email address'),
                                
                                Forms\Components\DatePicker::make('birth_date')
                                    ->label('Birth Date')
                                    ->displayFormat('d/m/Y'),
                            ]),
                        
                        Forms\Components\Textarea::make('address')->columnSpanFull()
                            ->maxLength(500)
                            ->rows(3)
                            ->placeholder('Enter customer address'),
                        
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Select::make('gender')
                                    ->options([
                                        'male' => 'Male',
                                        'female' => 'Female',
                                        'other' => 'Other',
                                    ])
                                    ->placeholder('Select gender'),
                                
                                Forms\Components\Toggle::make('is_member')
                                    ->label('Member Status')
                                    ->default(false)
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if ($state) {
                                            $set('member_discount', 5.00);
                                        } else {
                                            $set('member_discount', 0.00);
                                        }
                                    }),
                                
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Active Status')
                                    ->default(true),
                            ]),
                        
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('loyalty_points')
                                    ->numeric()
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->helperText('Loyalty points are automatically calculated'),
                                
                                Forms\Components\TextInput::make('member_discount')
                                    ->numeric()
                                    ->suffix('%')
                                    ->step(0.01)
                                    ->default(0.00)
                                    ->disabled(fn ($get) => !$get('is_member'))
                                    ->helperText('Discount percentage for members'),
                            ]),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                
                Tables\Columns\TextColumn::make('phone')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Phone copied')
                    ->tooltip('Click to copy'),
                
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Email copied')
                    ->tooltip('Click to copy'),
                
                Tables\Columns\TextColumn::make('is_member')
                    ->label('Member')
                    ->colors([
                        'success' => true,
                        'secondary' => false,
                    ])
                    ->icons([
                        'heroicon-o-star' => true,
                        'heroicon-o-minus' => false,
                    ])
                    ->formatStateUsing(fn ($state) => $state ? 'Member' : 'Regular'),
                
                Tables\Columns\TextColumn::make('loyalty_points')
                    ->label('Points')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(fn ($state) => number_format($state)),
                
                Tables\Columns\TextColumn::make('member_discount')
                    ->label('Discount')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(fn ($state) => $state . '%'),
                
                Tables\Columns\TextColumn::make('is_active')
                    ->label('Status')
                    ->colors([
                        'success' => true,
                        'danger' => false,
                    ])
                    ->formatStateUsing(fn ($state) => $state ? 'Active' : 'Inactive'),
                
                Tables\Columns\TextColumn::make('sales_count')
                    ->label('Total Sales')
                    ->counts('sales')
                    ->sortable()
                    ->alignCenter(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Registered')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_member')
                    ->label('Member Status')
                    ->boolean()
                    ->trueLabel('Members only')
                    ->falseLabel('Non-members only'),
                
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active Status')
                    ->boolean()
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),
                
                Tables\Filters\Filter::make('has_purchases')
                    ->query(fn (Builder $query): Builder => $query->has('sales'))
                    ->label('Has Purchases'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
    
    public static function getRelations(): array
    {
        return [
            CustomerResource\RelationManagers\SalesRelationManager::class,
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'view' => Pages\ViewCustomer::route('/{record}'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }    
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use App\Models\Outlet;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    
    protected static ?string $navigationLabel = 'Manajemen User';
    
    protected static ?string $modelLabel = 'User';
    
    protected static ?string $pluralModelLabel = 'Users';
    
    protected static ?string $navigationGroup = 'User Management';
    
    public static function shouldRegisterNavigation(): bool
    {
        // Hanya admin yang bisa melihat manajemen user
        try {
            return auth()->user() && (
                auth()->user()->roles->contains('name', 'admin') ||
                auth()->user()->roles->contains('name', 'super-admin')
            );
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
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                            
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(User::class, 'email', ignoreRecord: true)
                            ->maxLength(255),
                            
                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->required(fn (string $context): bool => $context === 'create')
                            ->minLength(6)
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state)),
                            
                        Forms\Components\Select::make('role')
                            ->label('Role')
                            ->options([
                                'admin' => 'Admin',
                                'super-admin' => 'Super Admin',
                                'kasir' => 'Kasir',
                                'gudang' => 'Gudang',
                            ])
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function (callable $set, $state) {
                                if (!in_array($state, ['kasir', 'gudang'])) {
                                    $set('outlet_id', null);
                                }
                            })
                            ->dehydrated(false),
                            
                        Forms\Components\Select::make('outlet_id')
                            ->label('Outlet')
                            ->relationship('outlet', 'name')
                            ->options(Outlet::where('is_active', true)->pluck('name', 'id'))
                            ->visible(fn (callable $get) => in_array($get('role'), ['kasir', 'gudang']))
                            ->required(fn (callable $get) => $get('role') === 'kasir')
                            ->helperText('Outlet diperlukan untuk role kasir dan gudang'),
                            
                        Forms\Components\Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Role')
                    ->colors([
                        'success' => ['admin', 'super-admin'],
                        'primary' => 'kasir',
                        'warning' => 'gudang',
                    ])
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'admin' => 'Admin',
                        'super-admin' => 'Super Admin',
                        'kasir' => 'Kasir',
                        'gudang' => 'Gudang',
                        null => 'Tidak ada role',
                        default => ucfirst($state ?? ''),
                    }),
                    
                Tables\Columns\TextColumn::make('outlet.name')
                    ->label('Outlet')
                    ->default('Tidak ada')
                    ->sortable(),
                    
                Tables\Columns\IconColumn::make('is_active')->boolean()
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->options([
                        'admin' => 'Admin',
                        'super-admin' => 'Super Admin',
                        'kasir' => 'Kasir',
                        'gudang' => 'Gudang',
                    ]),
                    
                Tables\Filters\SelectFilter::make('outlet')
                    ->label('Outlet')
                    ->relationship('outlet', 'name'),
                    
                Tables\Filters\Filter::make('is_active')
                    ->label('Status Aktif')
                    ->query(fn (Builder $query): Builder => $query->where('is_active', true)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Edit'),
            ])
            ->bulkActions([
                // Bulk actions disabled for user management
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
    
    public static function canViewAny(): bool
    {
        // Hanya admin yang bisa melihat manajemen user
        try {
            return auth()->user() && (
                auth()->user()->roles->contains('name', 'admin') ||
                auth()->user()->roles->contains('name', 'super-admin')
            );
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public static function canCreate(): bool
    {
        // Hanya admin yang bisa membuat user baru
        try {
            return auth()->user() && (
                auth()->user()->roles->contains('name', 'admin') ||
                auth()->user()->roles->contains('name', 'super-admin')
            );
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public static function canEdit($record): bool
    {
        // Hanya admin yang bisa edit user
        try {
            $user = auth()->user();
            if (!$user) {
                return false;
            }
            
            return $user->roles->contains('name', 'admin') ||
                   $user->roles->contains('name', 'super-admin');
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public static function canDelete($record): bool
    {
        // Hanya admin yang bisa hapus user
        // Tidak bisa hapus diri sendiri
        try {
            $user = auth()->user();
            if (!$user) {
                return false;
            }
            
            // Tidak bisa hapus diri sendiri
            if ($record->id === $user->id) {
                return false;
            }
            
            return $user->roles->contains('name', 'admin') ||
                   $user->roles->contains('name', 'super-admin');
        } catch (\Exception $e) {
            return false;
        }
    }
}

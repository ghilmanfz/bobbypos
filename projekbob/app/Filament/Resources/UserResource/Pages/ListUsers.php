<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;
    
    protected function getTitle(): string
    {
        return 'Manajemen User';
    }

    protected function getActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah User Baru')
                ->icon('heroicon-o-plus'),
        ];
    }
}

<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;
    
    protected function getTitle(): string
    {
        return 'Tambah User Baru';
    }
    
    protected function afterCreate(): void
    {
        $user = $this->record;
        
        // Assign role to user
        if (isset($this->data['role']) && $this->data['role']) {
            $user->assignRole($this->data['role']);
        }
    }
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Remove role from data since it's not a direct field
        unset($data['role']);
        return $data;
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

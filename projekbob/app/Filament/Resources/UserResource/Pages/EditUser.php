<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;
    
    protected function getTitle(): string
    {
        return 'Edit User: ' . $this->record->name;
    }

    protected function getActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Hapus User'),
        ];
    }
    
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Get the user's first role for the form
        $user = User::find($data['id']);
        if ($user && $user->roles->isNotEmpty()) {
            $data['role'] = $user->roles->first()->name;
        }
        
        return $data;
    }
    
    protected function afterSave(): void
    {
        $user = $this->record;
        
        // Update user role
        if (isset($this->data['role']) && $this->data['role']) {
            $user->syncRoles([$this->data['role']]);
        }
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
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

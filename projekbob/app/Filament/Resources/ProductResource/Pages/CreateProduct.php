<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-generate barcode if not provided
        if (empty($data['barcode'])) {
            $data['barcode'] = 'BC' . now()->format('YmdHis') . rand(100, 999);
        }
        
        return $data;
    }
}

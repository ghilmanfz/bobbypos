<?php

namespace App\Filament\Resources\PurchaseResource\Pages;

use App\Filament\Resources\PurchaseResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPurchase extends EditRecord
{
    protected static string $resource = PurchaseResource::class;

    protected function getActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Calculate total from purchase items
        $total = 0;
        if (isset($data['purchaseItems']) && is_array($data['purchaseItems'])) {
            foreach ($data['purchaseItems'] as $item) {
                $total += $item['total_price'] ?? 0;
            }
        }
        
        $data['total_amount'] = $total;
        
        return $data;
    }
}

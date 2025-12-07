<?php

namespace App\Filament\Resources\SaleResource\Pages;

use App\Filament\Resources\SaleResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSale extends EditRecord
{
    protected static string $resource = SaleResource::class;

    protected function getActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Calculate subtotal from sale items
        $subtotal = 0;
        if (isset($data['saleItems']) && is_array($data['saleItems'])) {
            foreach ($data['saleItems'] as $item) {
                $subtotal += ($item['total_price'] ?? 0) - ($item['discount_amount'] ?? 0);
            }
        }
        
        $data['subtotal'] = $subtotal;
        
        // Apply additional discount if any
        $discountAmount = $data['discount_amount'] ?? 0;
        
        // Calculate tax (11% of subtotal after discount)
        $taxableAmount = $subtotal - $discountAmount;
        $data['tax_amount'] = $taxableAmount * 0.11;
        
        // Calculate total
        $data['total_amount'] = $taxableAmount + $data['tax_amount'];
        
        return $data;
    }
}

<?php

namespace App\Filament\Resources\ReturnSaleResource\Pages;

use App\Filament\Resources\ReturnSaleResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReturnSale extends EditRecord
{
    protected static string $resource = ReturnSaleResource::class;

    protected function getActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Calculate refund amount from return items
        $refundAmount = 0;
        if (isset($data['returnItems']) && is_array($data['returnItems'])) {
            foreach ($data['returnItems'] as $item) {
                $refundAmount += $item['total_price'] ?? 0;
            }
        }
        
        // Use calculated amount if type is refund
        if ($data['type'] === 'refund') {
            $data['refund_amount'] = $refundAmount;
        }
        
        return $data;
    }
}

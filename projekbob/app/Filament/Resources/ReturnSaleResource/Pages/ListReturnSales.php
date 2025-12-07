<?php

namespace App\Filament\Resources\ReturnSaleResource\Pages;

use App\Filament\Resources\ReturnSaleResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReturnSales extends ListRecords
{
    protected static string $resource = ReturnSaleResource::class;

    protected function getActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
